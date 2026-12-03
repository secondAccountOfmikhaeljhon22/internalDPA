<?php

declare(strict_types=1);

use App\Database;
use App\Guard\AccessGuard;
use App\Session;

require __DIR__ . '/../bootstrap.php';

$user = AccessGuard::requireBidang('login.php');
Session::start();
$pdo = Database::connection();
$bidangId = (int) $user['bidang_id'];
$errors = [];
$old = Session::pullOld();
$csrfToken = Session::csrfToken();
$bmdList = $pdo->prepare(
    'SELECT id, kode_bmd, nama_barang
     FROM BMD
     WHERE bidang_id = ?
     ORDER BY nama_barang, kode_bmd'
);
$bmdList->execute([$bidangId]);
$bmdList = $bmdList->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bmdId = trim((string) ($_POST['bmd_id'] ?? ''));
    $keterangan = trim((string) ($_POST['keterangan'] ?? ''));
    $old = ['bmd_id' => $bmdId, 'keterangan' => $keterangan];

    if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    }
    if (!ctype_digit($bmdId) || (int) $bmdId <= 0) {
        $errors[] = 'Barang BMD wajib dipilih.';
    }
    if ($keterangan === '') {
        $errors[] = 'Uraian pemeliharaan wajib diisi.';
    }

    if ($errors === []) {
        $check = $pdo->prepare('SELECT id FROM BMD WHERE id = ? AND bidang_id = ?');
        $check->execute([(int) $bmdId, $bidangId]);

        if ($check->fetchColumn() === false) {
            $errors[] = 'Barang tidak ditemukan atau bukan milik bidang Anda.';
        }
    }

    if ($errors === []) {
        $nomor = 'PMH-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(3)));

        try {
            $insert = $pdo->prepare(
                'INSERT INTO pengajuan
                    (nomor, jenis, ref_id, bidang_id, submitted_by, status, keterangan)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $nomor,
                'pemeliharaan',
                (int) $bmdId,
                $bidangId,
                (int) $user['id'],
                'draft',
                $keterangan,
            ]);

            $pengajuanId = (int) $pdo->lastInsertId();
            Session::rotateCsrfToken();
            Session::setFlash('success', 'Pengajuan tersimpan. Lengkapi data realisasi untuk pengajuan ini.');
            header('Location: realisasi-create.php?pengajuan_id=' . $pengajuanId);
            exit;
        } catch (PDOException $exception) {
            $errors[] = str_contains($exception->getMessage(), 'uq_pengajuan_nomor')
                ? 'Nomor pengajuan sudah digunakan. Silakan kirim ulang.'
                : 'Gagal menyimpan pengajuan: ' . $exception->getMessage();
        }
    }
}

$base = '../';
$title = 'Pengajuan Pemeliharaan';
$active = 'pengajuan';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="dashboard-bidang.php">Dashboard Bidang</a> / Pengajuan Pemeliharaan</div>
    <h1 class="page-title">Pengajuan Pemeliharaan BMD</h1>
    <p class="page-desc">3.1 — Ajukan pemeliharaan untuk barang yang terdaftar pada bidang Anda.</p>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error">
        <strong>Periksa kembali input Anda:</strong>
        <ul style="margin:8px 0 0;padding-left:20px">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="alert alert-info">
    Setelah pengajuan disimpan, Anda akan diarahkan ke input realisasi untuk pengajuan tersebut.
</div>

<div class="card">
    <h2 class="card-title">Form Pengajuan</h2>
    <?php if ($bmdList === []): ?>
        <p class="empty">Belum ada barang BMD untuk bidang Anda. Hubungi Admin untuk melengkapi Master BMD.</p>
    <?php else: ?>
        <form method="post" action="pengajuan-create.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-grid">
                <div class="field full">
                    <label for="bmd_id">Barang BMD <span class="req">*</span></label>
                    <select id="bmd_id" name="bmd_id" required>
                        <option value="">-- Pilih barang --</option>
                        <?php foreach ($bmdList as $bmd): ?>
                            <option value="<?= (int) $bmd['id'] ?>"
                                <?= (string) $bmd['id'] === (string) ($old['bmd_id'] ?? '') ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $bmd['kode_bmd'] . ' — ' . (string) $bmd['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field full">
                    <label for="keterangan">Uraian kebutuhan pemeliharaan <span class="req">*</span></label>
                    <textarea id="keterangan" name="keterangan" rows="4" maxlength="5000" required><?= htmlspecialchars((string) ($old['keterangan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
                <a href="dashboard-bidang.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
