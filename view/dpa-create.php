<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Guard\AccessGuard;
use App\Session;

require __DIR__ . '/../bootstrap.php';

AccessGuard::requireAdmin('login.php');
Session::start();

$pdo = Database::connection();
$bidangList = $pdo->query('SELECT id, nama FROM bidang ORDER BY nama')->fetchAll();

$errors = [];
$old = Session::pullOld();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'kode' => trim((string) ($_POST['kode'] ?? '')),
        'nama' => trim((string) ($_POST['nama'] ?? '')),
        'tahun' => trim((string) ($_POST['tahun'] ?? date('Y'))),
        'bidang_id' => trim((string) ($_POST['bidang_id'] ?? '')),
        'anggaran' => trim((string) ($_POST['anggaran'] ?? '0')),
    ];

    if ($old['kode'] === '') {
        $errors[] = 'Kode DPA wajib diisi.';
    }
    if ($old['nama'] === '') {
        $errors[] = 'Nama/kegiatan DPA wajib diisi.';
    }
    if (!ctype_digit($old['tahun']) || strlen($old['tahun']) !== 4) {
        $errors[] = 'Tahun harus berupa 4 digit angka.';
    }
    if (!ctype_digit($old['bidang_id'])) {
        $errors[] = 'Bidang wajib dipilih.';
    }
    if (!is_numeric($old['anggaran']) || (float) $old['anggaran'] < 0) {
        $errors[] = 'Anggaran harus berupa angka tidak negatif.';
    }

    if ($errors === []) {
        $duplicateBmd = $pdo->prepare('SELECT COUNT(*) FROM BMD WHERE kode_bmd = ?');
        $duplicateBmd->execute([$old['kode']]);

        if ((int) $duplicateBmd->fetchColumn() > 0) {
            $errors[] = 'Kode DPA sudah digunakan pada Master BMD.';
        }
    }

    if ($errors === []) {
        try {
            $statement = $pdo->prepare(
                'INSERT INTO dpa (kode, nama, tahun, bidang_id, anggaran, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $old['kode'],
                $old['nama'],
                (int) $old['tahun'],
                (int) $old['bidang_id'],
                (float) $old['anggaran'],
                'draft',
                Auth::user()['id'],
            ]);

            Session::setFlash('success', 'Master DPA berhasil disimpan.');
            header('Location: dpa-list.php');
            exit;
        } catch (PDOException $exception) {
            $errors[] = str_contains($exception->getMessage(), 'uq_dpa_kode')
                ? 'Kode DPA sudah digunakan.'
                : 'Gagal menyimpan data: ' . $exception->getMessage();
        }
    }
}

$base = '../';
$title = 'Tambah Master DPA';
$active = 'dpa';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> / Master DPA / Tambah</div>
    <h1 class="page-title">Penambahan Master DPA</h1>
    <p class="page-desc">Sub-proses 1.1: admin menginput data DPA termasuk kode DPA yang tertera.</p>
</div>

<div class="alert alert-info">
    Data yang Anda input akan masuk ke <strong>D1 Master DPA</strong> dengan status awal <span class="badge">draft</span>.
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

<div class="card">
    <h2 class="card-title">Form Master DPA</h2>
    <form method="post" action="dpa-create.php">
        <div class="form-grid">
            <div class="field">
                <label for="kode">Kode DPA <span class="req">*</span></label>
                <input type="text" id="kode" name="kode" required
                       placeholder="Contoh: DPA-2026-001"
                       value="<?= htmlspecialchars((string) ($old['kode'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <span class="hint">Kode yang tertera pada dokumen DPA.</span>
            </div>

            <div class="field">
                <label for="tahun">Tahun <span class="req">*</span></label>
                <input type="number" id="tahun" name="tahun" min="2000" max="2100" required
                       value="<?= htmlspecialchars((string) ($old['tahun'] ?? date('Y')), ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field full">
                <label for="nama">Nama / Kegiatan DPA <span class="req">*</span></label>
                <input type="text" id="nama" name="nama" required
                       placeholder="Contoh: Belanja Pegawai dan Pemeliharaan"
                       value="<?= htmlspecialchars((string) ($old['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="bidang_id">Bidang <span class="req">*</span></label>
                <select id="bidang_id" name="bidang_id" required>
                    <option value="">-- Pilih bidang --</option>
                    <?php foreach ($bidangList as $bidang): ?>
                        <option value="<?= (int) $bidang['id'] ?>"
                            <?= (string) $bidang['id'] === (string) ($old['bidang_id'] ?? '') ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $bidang['nama'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($bidangList === []): ?>
                    <span class="hint">Belum ada data bidang. Tambahkan master bidang terlebih dahulu.</span>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="anggaran">Anggaran (Rp)</label>
                <input type="number" id="anggaran" name="anggaran" min="0" step="0.01"
                       value="<?= htmlspecialchars((string) ($old['anggaran'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan Master DPA</button>
            <a href="dpa-list.php" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
