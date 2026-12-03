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
$dpaList = $pdo->prepare(
    'SELECT id, kode, nama, tahun
     FROM dpa
     WHERE bidang_id = ?
     ORDER BY kode'
);
$dpaList->execute([$bidangId]);
$dpaList = $dpaList->fetchAll();
$pengajuanId = trim((string) ($_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['pengajuan_id'] ?? '')
    : ($_GET['pengajuan_id'] ?? '')));

if (!ctype_digit($pengajuanId) || (int) $pengajuanId <= 0) {
    Session::setFlash('error', 'Pilih pengajuan pemeliharaan terlebih dahulu sebelum menginput realisasi.');
    header('Location: dashboard-bidang.php');
    exit;
}

$requestQuery = $pdo->prepare(
    "SELECT p.id, p.nomor, p.keterangan, p.ref_id AS bmd_id,
            m.kode_bmd, m.nama_barang
     FROM pengajuan p
     JOIN BMD m ON m.id = p.ref_id AND m.bidang_id = p.bidang_id
     WHERE p.id = ? AND p.jenis = 'pemeliharaan' AND p.bidang_id = ? AND p.status = 'draft'"
);
$requestQuery->execute([(int) $pengajuanId, $bidangId]);
$request = $requestQuery->fetch();

if ($request === false) {
    Session::setFlash('error', 'Pengajuan pemeliharaan tidak ditemukan atau bukan milik bidang Anda.');
    header('Location: dashboard-bidang.php');
    exit;
}

$fields = [
    'kegiatan' => '',
    'dpa_id' => '',
    'tahun' => date('Y'),
    'anggaran' => '0',
    'realisasi' => '0',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $key => $default) {
        $old[$key] = trim((string) ($_POST[$key] ?? $default));
    }

    if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    }
    if ($old['kegiatan'] === '') {
        $errors[] = 'Kegiatan wajib diisi.';
    } elseif (mb_strlen($old['kegiatan']) > 255) {
        $errors[] = 'Kegiatan maksimal 255 karakter.';
    }
    if (!ctype_digit($old['dpa_id']) || (int) $old['dpa_id'] <= 0) {
        $errors[] = 'Sub-kegiatan wajib dipilih dari kode DPA bidang Anda.';
    }

    $tahun = $old['tahun'];
    if (!ctype_digit($tahun) || strlen($tahun) !== 4 || (int) $tahun < 1900 || (int) $tahun > 2100) {
        $errors[] = 'Tahun harus 4 digit angka antara 1900 dan 2100.';
    }

    foreach (['anggaran' => 'Anggaran', 'realisasi' => 'Realisasi'] as $key => $label) {
        if (!is_numeric($old[$key]) || (float) $old[$key] < 0) {
            $errors[] = $label . ' harus berupa angka tidak negatif.';
        }
    }

    $dpaCode = false;
    if ($errors === []) {
        $dpa = $pdo->prepare('SELECT kode FROM dpa WHERE id = ? AND bidang_id = ?');
        $dpa->execute([(int) $old['dpa_id'], $bidangId]);
        $dpaCode = $dpa->fetchColumn();

        if ($dpaCode === false) {
            $errors[] = 'Kode DPA tidak ditemukan atau bukan milik bidang Anda.';
        }
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare(
                "SELECT status FROM pengajuan
                 WHERE id = ? AND jenis = 'pemeliharaan' AND bidang_id = ?
                 FOR UPDATE"
            );
            $lock->execute([(int) $request['id'], $bidangId]);
            $currentStatus = $lock->fetchColumn();

            if ($currentStatus !== 'draft') {
                $pdo->rollBack();
                $errors[] = 'Pengajuan ini sudah dikirim atau tidak lagi dapat diubah.';
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO bmd_realisasi
                        (bmd_id, pengajuan_id, bidang_id, kegiatan, sub_kegiatan, tahun, anggaran, realisasi, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    (int) $request['bmd_id'],
                    (int) $request['id'],
                    $bidangId,
                    $old['kegiatan'],
                    $dpaCode,
                    (int) $old['tahun'],
                    (float) $old['anggaran'],
                    (float) $old['realisasi'],
                    (int) $user['id'],
                ]);

                $submit = $pdo->prepare(
                    "UPDATE pengajuan
                     SET status = 'menunggu_verifikasi_pertama'
                     WHERE id = ? AND status = 'draft'"
                );
                $submit->execute([(int) $request['id']]);

                if ($submit->rowCount() !== 1) {
                    $pdo->rollBack();
                    $errors[] = 'Pengajuan tidak dapat dikirim ke Verifikator 1. Muat ulang halaman dan coba kembali.';
                } else {
                    $pdo->commit();
                    Session::rotateCsrfToken();
                    Session::setFlash('success', 'Realisasi tersimpan dan pengajuan dikirim ke Verifikator 1.');
                    header('Location: dashboard-bidang.php');
                    exit;
                }
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal menyimpan realisasi: ' . $exception->getMessage();
        }
    }
}

foreach ($fields as $key => $default) {
    if (!isset($old[$key])) {
        $old[$key] = $default;
    }
}

$base = '../';
$title = 'Input Realisasi';
$active = 'realisasi';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="dashboard-bidang.php">Dashboard Bidang</a> / Input Realisasi</div>
    <h1 class="page-title">Input Realisasi BMD</h1>
    <p class="page-desc">4.1 — Catat realisasi untuk pengajuan pemeliharaan yang sudah dibuat.</p>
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
    Pengajuan <strong><?= htmlspecialchars((string) $request['nomor'], ENT_QUOTES, 'UTF-8') ?></strong> —
    <?= htmlspecialchars((string) $request['kode_bmd'] . ' — ' . (string) $request['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
    <br>
    <?= htmlspecialchars((string) $request['keterangan'], ENT_QUOTES, 'UTF-8') ?>
</div>

<div class="card">
    <h2 class="card-title">Form Realisasi</h2>
    <?php if ($dpaList === []): ?>
        <p class="empty">Belum ada kode DPA untuk bidang Anda. Hubungi Admin untuk melengkapi Master DPA.</p>
        <div class="actions">
            <a href="dashboard-bidang.php" class="btn btn-secondary">Kembali</a>
        </div>
    <?php else: ?>
    <form method="post" action="realisasi-create.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="pengajuan_id" value="<?= (int) $request['id'] ?>">
        <div class="form-grid">
            <div class="field">
                <label for="kegiatan">Kegiatan <span class="req">*</span></label>
                <input type="text" id="kegiatan" name="kegiatan" maxlength="255" required
                       value="<?= htmlspecialchars((string) $old['kegiatan'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field full">
                <label for="dpa-search">Cari Kode DPA</label>
                <input type="search" id="dpa-search" placeholder="Cari berdasarkan kode atau nama DPA"
                       autocomplete="off">
            </div>

            <div class="field full">
                <label for="dpa_id">Sub-kegiatan (Kode DPA) <span class="req">*</span></label>
                <select id="dpa_id" name="dpa_id" required>
                    <option value="">-- Pilih kode DPA --</option>
                    <?php foreach ($dpaList as $dpa): ?>
                        <option value="<?= (int) $dpa['id'] ?>"
                            <?= (string) $dpa['id'] === (string) $old['dpa_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $dpa['kode'] . ' — ' . (string) $dpa['nama'] . ' (' . (string) $dpa['tahun'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="tahun">Tahun <span class="req">*</span></label>
                <input type="number" id="tahun" name="tahun" min="1900" max="2100" required
                       value="<?= htmlspecialchars((string) $old['tahun'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="anggaran">Anggaran (Rp) <span class="req">*</span></label>
                <input type="number" id="anggaran" name="anggaran" min="0" step="0.01" required
                       value="<?= htmlspecialchars((string) $old['anggaran'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="realisasi">Realisasi (Rp) <span class="req">*</span></label>
                <input type="number" id="realisasi" name="realisasi" min="0" step="0.01" required
                       value="<?= htmlspecialchars((string) $old['realisasi'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan Realisasi</button>
            <a href="dashboard-bidang.php" class="btn btn-secondary">Batal</a>
        </div>
    </form>
    <?php endif; ?>
</div>

<?php if ($dpaList !== []): ?>
    <script>
        (() => {
            const search = document.getElementById('dpa-search');
            const select = document.getElementById('dpa_id');
            const options = Array.from(select.options).slice(1);

            search.addEventListener('input', () => {
                const query = search.value.trim().toLocaleLowerCase();
                options.forEach((option) => {
                    option.hidden = query !== '' && !option.textContent.toLocaleLowerCase().includes(query);
                });

                if (select.selectedOptions.length > 0 && select.selectedOptions[0].hidden) {
                    select.value = '';
                }
            });
        })();
    </script>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
