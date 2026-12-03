<?php

declare(strict_types=1);

use App\Auth;
use App\DataImportService;
use App\Database;
use App\Guard\AccessGuard;
use App\Session;
use App\SpreadsheetImporter;

require __DIR__ . '/../bootstrap.php';

AccessGuard::requireAdmin('login.php');
Session::start();

$type = isset($_GET['type']) && is_string($_GET['type']) ? $_GET['type'] : '';
if (!in_array($type, ['bmd', 'dpa'], true)) {
    header('Location: import-data.php');
    exit;
}

$labels = [
    'bmd' => 'Master BMD',
    'dpa' => 'Master DPA',
];
$errors = [];
$pendingKey = 'pending_data_imports';
$pendingImports = $_SESSION[$pendingKey] ?? [];
if (!is_array($pendingImports)) {
    $pendingImports = [];
}
$pending = $pendingImports[$type] ?? null;
$csrfToken = Session::csrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedType = $_POST['type'] ?? null;
    $action = $_POST['action'] ?? null;

    if (!is_string($postedType) || $postedType !== $type || !is_string($action)) {
        $errors[] = 'Permintaan import tidak valid.';
    } elseif (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    } elseif ($action === 'preview') {
        $pending = null;
        unset($pendingImports[$type]);
        $_SESSION[$pendingKey] = $pendingImports;
        $upload = $_FILES['workbook'] ?? null;

        if (!is_array($upload)) {
            $errors[] = 'Pilih file Excel yang akan dibaca.';
        } else {
            $uploadError = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
            if (!is_int($uploadError)) {
                $errors[] = 'File upload tidak valid. Silakan pilih ulang file.';
            } elseif ($uploadError !== UPLOAD_ERR_OK) {
                $errors[] = match ($uploadError) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas upload PHP atau 5 MB.',
                    UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Silakan coba kembali.',
                    UPLOAD_ERR_NO_FILE => 'Pilih file Excel yang akan dibaca.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara upload tidak tersedia.',
                    UPLOAD_ERR_CANT_WRITE => 'File upload tidak dapat disimpan sementara.',
                    UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh konfigurasi PHP.',
                    default => 'File gagal diunggah.',
                };
            } else {
                $temporaryPath = $upload['tmp_name'] ?? null;
                $originalName = $upload['name'] ?? null;
                if (!is_string($temporaryPath) || !is_string($originalName)) {
                    $errors[] = 'File upload tidak valid. Silakan pilih ulang file.';
                } elseif (!in_array(strtolower(pathinfo($originalName, PATHINFO_EXTENSION)), ['xls', 'xlsx'], true)) {
                    $errors[] = 'Pilih file dengan ekstensi .xls atau .xlsx.';
                } elseif (!is_uploaded_file($temporaryPath)) {
                    $errors[] = 'File upload tidak valid. Silakan pilih ulang file.';
                } else {
                    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                    try {
                        $workbookSheets = SpreadsheetImporter::read($temporaryPath, $extension);
                        $matchingSheets = [];
                        foreach ($workbookSheets as $sheet) {
                            if (DataImportService::matchesHeaders($type, $sheet['headers'])) {
                                $matchingSheets[] = $sheet;
                            }
                        }

                        if (count($matchingSheets) !== 1) {
                            throw new InvalidArgumentException(
                                count($matchingSheets) === 0
                                    ? 'Tidak ditemukan lembar dengan kolom untuk ' . $labels[$type] . '.'
                                    : 'Workbook memiliki lebih dari satu lembar yang cocok. Pisahkan data menjadi satu lembar per file.'
                            );
                        }

                        $sheet = $matchingSheets[0];
                        $preparedRows = DataImportService::prepare(
                            Database::connection(),
                            $type,
                            $sheet['headers'],
                            $sheet['rows']
                        );
                        $pending = [
                            'token' => bin2hex(random_bytes(24)),
                            'created_at' => time(),
                            'file_name' => basename($originalName),
                            'sheet_name' => $sheet['name'],
                            'rows' => $preparedRows,
                        ];
                        $pendingImports[$type] = $pending;
                        $_SESSION[$pendingKey] = $pendingImports;
                    } catch (InvalidArgumentException $exception) {
                        $errors = array_merge($errors, explode("\n", $exception->getMessage()));
                    } catch (PDOException $exception) {
                        $errors[] = 'Database tidak dapat memvalidasi data: ' . $exception->getMessage();
                    }
                }
            }
        }
    } elseif ($action === 'commit') {
        $pendingToken = $_POST['pending_token'] ?? null;
        $sessionPending = $pendingImports[$type] ?? null;
        if (
            !is_array($sessionPending)
            || !is_string($pendingToken)
            || !is_string($sessionPending['token'] ?? null)
            || !hash_equals($sessionPending['token'], $pendingToken)
            || !is_int($sessionPending['created_at'] ?? null)
            || $sessionPending['created_at'] < time() - 900
        ) {
            unset($pendingImports[$type]);
            $_SESSION[$pendingKey] = $pendingImports;
            $pending = null;
            $errors[] = 'Pratinjau import sudah kedaluwarsa. Unggah file kembali.';
        } else {
            $pending = $sessionPending;
            try {
                $inserted = DataImportService::insert(
                    Database::connection(),
                    $type,
                    $pending['rows'],
                    Auth::user()['id']
                );
                unset($pendingImports[$type]);
                $_SESSION[$pendingKey] = $pendingImports;
                Session::rotateCsrfToken();
                Session::setFlash('success', $inserted . ' baris ' . $labels[$type] . ' berhasil ditambahkan.');
                header('Location: ' . ($type === 'bmd' ? 'bmd-list.php' : 'dpa-list.php'));
                exit;
            } catch (InvalidArgumentException $exception) {
                unset($pendingImports[$type]);
                $_SESSION[$pendingKey] = $pendingImports;
                $pending = null;
                $errors = array_merge($errors, explode("\n", $exception->getMessage()));
            } catch (PDOException $exception) {
                $errors[] = 'Database menolak penyimpanan. Tidak ada baris yang disimpan: ' . $exception->getMessage();
            }
        }
    } else {
        $errors[] = 'Aksi import tidak dikenal.';
    }
} elseif (is_array($pending)) {
    if (!is_int($pending['created_at'] ?? null) || $pending['created_at'] < time() - 900) {
        unset($pendingImports[$type]);
        $_SESSION[$pendingKey] = $pendingImports;
        $pending = null;
    }
}

$base = '../';
$title = 'Tambah ' . $labels[$type];
$active = 'import-data';
$displayColumns = DataImportService::displayColumns($type);

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="import-data.php">Import Data</a> / <?= htmlspecialchars($labels[$type], ENT_QUOTES, 'UTF-8') ?></div>
    <h1 class="page-title">Tambah <?= htmlspecialchars($labels[$type], ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="page-desc">Unggah Excel untuk memeriksa kolom dan relasi sebelum data disimpan ke tabel database.</p>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error">
        <strong>Import belum dapat dilanjutkan:</strong>
        <ul style="margin:8px 0 0;padding-left:20px">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <h2 class="card-title">Pilih workbook <?= htmlspecialchars($labels[$type], ENT_QUOTES, 'UTF-8') ?></h2>
    <?php if ($type === 'bmd'): ?>
        <p class="hint">Kolom wajib: <code>pemda_id</code>, <code>kode_bmd</code>, <code>nama_barang</code>, <code>tahun</code>, dan <code>bidang</code> atau <code>bidang_id</code>. Kode harus unik dari BMD dan DPA.</p>
        <p class="hint"><a href="../samples/import-bmd-demo.xlsx">Unduh workbook contoh BMD</a>. Sesuaikan nama bidang dengan data bidang yang ada.</p>
    <?php else: ?>
        <p class="hint">Kolom wajib: <code>kode</code>, <code>nama</code>, <code>tahun</code>, <code>anggaran</code>, dan <code>bidang</code> atau <code>bidang_id</code>. DPA baru akan berstatus draft.</p>
    <?php endif; ?>
    <p class="hint">Maksimal 5 MB, 20 lembar, dan 5.000 baris. Satu workbook harus memiliki tepat satu lembar yang cocok. Baris berkode duplikat membatalkan seluruh file.</p>
    <form method="post" action="import-create.php?type=<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="type" value="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="preview">
        <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
        <div class="field">
            <label for="workbook">File Excel (.xls atau .xlsx)</label>
            <input type="file" id="workbook" name="workbook" accept=".xls,.xlsx" required>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Periksa Data</button>
            <a href="import-data.php" class="btn btn-secondary">Kembali</a>
        </div>
    </form>
</div>

<?php if (is_array($pending)): ?>
    <div class="card">
        <h2 class="card-title">Pratinjau <?= htmlspecialchars($pending['sheet_name'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="hint">
            File: <?= htmlspecialchars($pending['file_name'], ENT_QUOTES, 'UTF-8') ?> ·
            <?= count($pending['rows']) ?> baris valid. Tidak ada data yang disimpan sebelum tombol konfirmasi ditekan.
        </p>
        <div class="table-wrap">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>No.</th>
                    <?php foreach ($displayColumns as $column): ?>
                        <th><?= htmlspecialchars($column['label'], ENT_QUOTES, 'UTF-8') ?></th>
                    <?php endforeach; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach (array_slice($pending['rows'], 0, 100) as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <?php foreach ($displayColumns as $column): ?>
                            <td><?= htmlspecialchars((string) ($row[$column['key']] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($pending['rows']) > 100): ?>
            <p class="hint" style="margin-top:12px">Menampilkan 100 dari <?= count($pending['rows']) ?> baris.</p>
        <?php endif; ?>
        <form method="post" action="import-create.php?type=<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>" class="actions">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="type" value="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="commit">
            <input type="hidden" name="pending_token" value="<?= htmlspecialchars($pending['token'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-primary">Konfirmasi dan Tambahkan <?= count($pending['rows']) ?> Baris</button>
        </form>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
