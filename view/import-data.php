<?php

declare(strict_types=1);

use App\Guard\AccessGuard;
use App\Session;
use App\SpreadsheetImporter;

require __DIR__ . '/../bootstrap.php';

AccessGuard::requireAdmin('login.php');
Session::start();

$errors = [];
$sheets = [];
$uploadedFileName = '';
$csrfToken = Session::csrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    } else {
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
                        $sheets = SpreadsheetImporter::read($temporaryPath, $extension);
                        $uploadedFileName = basename($originalName);
                    } catch (InvalidArgumentException $exception) {
                        $errors[] = $exception->getMessage();
                    }
                }
            }
        }
    }
}

$base = '../';
$title = 'Import Data';
$active = 'import-data';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> / Import Data</div>
    <h1 class="page-title">Import Data</h1>
    <p class="page-desc">Pilih jenis data untuk ditambahkan dari workbook Excel, atau baca workbook sebagai pratinjau.</p>
</div>

<div class="grid" style="margin-bottom:18px">
    <a href="import-create.php?type=bmd" class="menu-card">
        <span class="menu-icon" aria-hidden="true">▣</span>
        <h3>Tambah Data BMD</h3>
        <p>Validasi dan tambahkan baris BMD ke tabel yang sudah ada.</p>
        <span class="btn btn-primary" style="margin-top:14px">Pilih BMD</span>
    </a>
    <a href="import-create.php?type=dpa" class="menu-card">
        <span class="menu-icon" aria-hidden="true">▤</span>
        <h3>Tambah Master DPA</h3>
        <p>Validasi dan tambahkan DPA dengan status awal draft.</p>
        <span class="btn btn-primary" style="margin-top:14px">Pilih Master DPA</span>
    </a>
    <div class="menu-card" aria-disabled="true">
        <span class="menu-icon" aria-hidden="true">♙</span>
        <h3>Tambah Data User</h3>
        <p>Import User ditunda sampai alur password akun ditentukan.</p>
        <button type="button" class="btn btn-secondary" style="margin-top:14px" disabled>Belum tersedia</button>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error">
        <strong>File belum dapat dibaca:</strong>
        <ul style="margin:8px 0 0;padding-left:20px">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <h2 class="card-title">Pratinjau workbook</h2>
    <p class="hint">Mode ini hanya membaca dan menampilkan lembar sebagai tabel; data tidak disimpan ke database.</p>
    <form method="post" action="import-data.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
        <div class="field">
            <label for="workbook">File Excel (.xls atau .xlsx)</label>
            <input type="file" id="workbook" name="workbook" accept=".xls,.xlsx" required>
            <span class="hint">Maksimal 5 MB, 20 lembar, dan 5.000 baris. File .xls harus berupa Excel XML hasil Export Data. Isi file hanya dipratinjau dan tidak disimpan ke database.</span>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Baca dan Tampilkan</button>
        </div>
    </form>
</div>

<?php if ($sheets !== []): ?>
    <div class="page-head" style="margin-top:24px">
        <h2 class="card-title">Hasil pembacaan: <?= htmlspecialchars($uploadedFileName, ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="page-desc"><?= count($sheets) ?> lembar ditemukan. Setiap baris pertama digunakan sebagai judul kolom.</p>
    </div>

    <?php foreach ($sheets as $sheet): ?>
        <div class="card">
            <h2 class="card-title">
                <?= htmlspecialchars($sheet['name'], ENT_QUOTES, 'UTF-8') ?>
                <span class="badge"><?= count($sheet['rows']) ?> baris data</span>
            </h2>
            <?php if ($sheet['headers'] === []): ?>
                <p class="empty">Lembar ini tidak memiliki baris atau kolom untuk ditampilkan.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                        <tr>
                            <?php foreach ($sheet['headers'] as $header): ?>
                                <th><?= htmlspecialchars($header, ENT_QUOTES, 'UTF-8') ?></th>
                            <?php endforeach; ?>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($sheet['rows'] === []): ?>
                            <tr><td colspan="<?= count($sheet['headers']) ?>" class="empty">Tidak ada baris data setelah judul kolom.</td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($sheet['rows'], 0, 100) as $row): ?>
                                <tr>
                                    <?php foreach ($row as $value): ?>
                                        <td><?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (count($sheet['rows']) > 100): ?>
                    <p class="hint" style="margin-top:12px">
                        Menampilkan 100 dari <?= count($sheet['rows']) ?> baris data.
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
