<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Guard\AccessGuard;
use App\Session;

require __DIR__ . '/../bootstrap.php';

$approvalRoles = ['verifikator_pertama', 'verifikator_kedua', 'acceptor'];
$user = AccessGuard::requireRoles($approvalRoles, 'login.php');
Session::start();

$stageByRole = [
    'verifikator_pertama' => [
        'status' => 'menunggu_verifikasi_pertama',
        'next_status' => 'menunggu_verifikasi_kedua',
    ],
    'verifikator_kedua' => [
        'status' => 'menunggu_verifikasi_kedua',
        'next_status' => 'menunggu_acceptor',
    ],
    'acceptor' => [
        'status' => 'menunggu_acceptor',
        'next_status' => 'disetujui',
    ],
];
$stage = $stageByRole[$user['role']];
$stageLabel = Auth::roleLabel($user['role']);
$requestId = trim((string) ($_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['id'] ?? '')
    : ($_GET['id'] ?? '')));
$errors = [];
$decision = '';
$note = '';
$csrfToken = Session::csrfToken();

if (!ctype_digit($requestId) || (int) $requestId <= 0) {
    Session::setFlash('error', 'Pengajuan yang dipilih tidak valid.');
    header('Location: dashboard-approval.php');
    exit;
}

$pdo = Database::connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $decision = trim((string) ($_POST['keputusan'] ?? ''));
    $note = trim((string) ($_POST['catatan'] ?? ''));

    if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    }
    if (!in_array($decision, ['setuju', 'tolak'], true)) {
        $errors[] = 'Pilih keputusan Setujui atau Tolak.';
    }
    if (mb_strlen($note) > 5000) {
        $errors[] = 'Catatan maksimal 5000 karakter.';
    }
    if ($decision === 'tolak' && $note === '') {
        $errors[] = 'Catatan wajib diisi saat menolak pengajuan.';
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT status FROM pengajuan WHERE id = ? FOR UPDATE');
            $lock->execute([(int) $requestId]);
            $currentStatus = $lock->fetchColumn();

            if ($currentStatus !== $stage['status']) {
                $pdo->rollBack();
                $errors[] = 'Status pengajuan sudah berubah atau bukan antrean tahap Anda.';
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO persetujuan (pengajuan_id, approver_id, tahap, keputusan, catatan)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    (int) $requestId,
                    (int) $user['id'],
                    $user['role'],
                    $decision,
                    $note === '' ? null : $note,
                ]);

                $nextStatus = $decision === 'tolak' ? 'ditolak' : $stage['next_status'];
                $update = $pdo->prepare(
                    'UPDATE pengajuan SET status = ? WHERE id = ? AND status = ?'
                );
                $update->execute([$nextStatus, (int) $requestId, $stage['status']]);

                if ($update->rowCount() !== 1) {
                    $pdo->rollBack();
                    $errors[] = 'Status pengajuan tidak berhasil diperbarui. Muat ulang dan coba kembali.';
                } else {
                    $pdo->commit();
                    Session::rotateCsrfToken();
                    $message = $decision === 'setuju'
                        ? 'Keputusan disimpan. Status pengajuan: ' . $nextStatus . '.'
                        : 'Pengajuan ditolak dan proses persetujuan dihentikan.';
                    Session::setFlash('success', $message);
                    header('Location: dashboard-approval.php');
                    exit;
                }
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal menyimpan keputusan: ' . $exception->getMessage();
        }
    }
}

$requestQuery = $pdo->prepare(
    "SELECT p.id, p.nomor, p.jenis, p.ref_id, p.bidang_id, p.status,
            p.keterangan, p.created_at, b.nama AS bidang, submitter.nama AS pemohon,
            m.kode_bmd, m.nama_barang, d.kode AS kode_dpa, d.nama AS nama_dpa
     FROM pengajuan p
     LEFT JOIN bidang b ON b.id = p.bidang_id
     LEFT JOIN users submitter ON submitter.id = p.submitted_by
     LEFT JOIN BMD m ON p.jenis IN ('bmd', 'pemeliharaan', 'realisasi') AND m.id = p.ref_id
     LEFT JOIN dpa d ON p.jenis = 'dpa' AND d.id = p.ref_id
     WHERE p.id = ?"
);
$requestQuery->execute([(int) $requestId]);
$request = $requestQuery->fetch();

if ($request === false) {
    Session::setFlash('error', 'Pengajuan tidak ditemukan.');
    header('Location: dashboard-approval.php');
    exit;
}

if ($request['status'] !== $stage['status'] && $errors === []) {
    Session::setFlash('error', 'Pengajuan tersebut tidak lagi berada pada antrean Anda.');
    header('Location: dashboard-approval.php');
    exit;
}

$realizations = $pdo->prepare(
    'SELECT kegiatan, sub_kegiatan, tahun, anggaran, realisasi
     FROM bmd_realisasi
     WHERE pengajuan_id = ?
     ORDER BY id'
);
$realizations->execute([(int) $requestId]);
$realizations = $realizations->fetchAll();

$history = $pdo->prepare(
    'SELECT a.tahap, a.keputusan, a.catatan, a.decided_at, u.nama AS approver
     FROM persetujuan a
     JOIN users u ON u.id = a.approver_id
     WHERE a.pengajuan_id = ?
     ORDER BY a.id'
);
$history->execute([(int) $requestId]);
$history = $history->fetchAll();

$object = '-';
if ($request['kode_bmd'] !== null) {
    $object = (string) $request['kode_bmd'] . ' — ' . (string) $request['nama_barang'];
} elseif ($request['kode_dpa'] !== null) {
    $object = (string) $request['kode_dpa'] . ' — ' . (string) $request['nama_dpa'];
}

$base = '../';
$title = 'Tinjau Pengajuan';
$active = 'approval';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="dashboard-approval.php">Antrean Persetujuan</a> / Tinjau</div>
    <h1 class="page-title">Tinjau Pengajuan <?= htmlspecialchars((string) $request['nomor'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="page-desc"><?= htmlspecialchars($stageLabel, ENT_QUOTES, 'UTF-8') ?> — periksa data sebelum mengambil keputusan.</p>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error">
        <strong>Keputusan belum tersimpan:</strong>
        <ul style="margin:8px 0 0;padding-left:20px">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <h2 class="card-title">Ringkasan Pengajuan</h2>
    <table class="table align-middle mb-0">
        <tbody>
        <tr><th>Nomor</th><td><?= htmlspecialchars((string) $request['nomor'], ENT_QUOTES, 'UTF-8') ?></td></tr>
        <tr><th>Jenis</th><td><?= htmlspecialchars(ucfirst((string) $request['jenis']), ENT_QUOTES, 'UTF-8') ?></td></tr>
        <tr><th>Bidang</th><td><?= htmlspecialchars((string) ($request['bidang'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td></tr>
        <tr><th>Pemohon</th><td><?= htmlspecialchars((string) ($request['pemohon'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td></tr>
        <tr><th>BMD / DPA</th><td><?= htmlspecialchars($object, ENT_QUOTES, 'UTF-8') ?></td></tr>
        <tr><th>Uraian</th><td><?= htmlspecialchars((string) ($request['keterangan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td></tr>
        <tr><th>Status</th><td><span class="badge"><?= htmlspecialchars((string) $request['status'], ENT_QUOTES, 'UTF-8') ?></span></td></tr>
        <tr><th>Diajukan</th><td><?= htmlspecialchars((string) $request['created_at'], ENT_QUOTES, 'UTF-8') ?></td></tr>
        </tbody>
    </table>
</div>

<?php if ($realizations !== []): ?>
    <div class="card" style="margin-top:18px">
        <h2 class="card-title">Data Realisasi</h2>
        <div class="table-wrap">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr><th>Kegiatan</th><th>Sub-kegiatan (Kode DPA)</th><th>Tahun</th><th>Anggaran</th><th>Realisasi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($realizations as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $row['kegiatan'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row['sub_kegiatan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['tahun'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="number"><?= number_format((float) $row['anggaran'], 2, ',', '.') ?></td>
                        <td class="number"><?= number_format((float) $row['realisasi'], 2, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if ($history !== []): ?>
    <div class="card" style="margin-top:18px">
        <h2 class="card-title">Riwayat Keputusan</h2>
        <div class="table-wrap">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr><th>Tahap</th><th>Keputusan</th><th>Petugas</th><th>Catatan</th><th>Waktu</th></tr>
                </thead>
                <tbody>
                <?php foreach ($history as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars(Auth::roleLabel((string) $item['tahap']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $item['keputusan'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $item['approver'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($item['catatan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $item['decided_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if ($request['status'] === $stage['status']): ?>
    <div class="card" style="margin-top:18px">
        <h2 class="card-title">Keputusan <?= htmlspecialchars($stageLabel, ENT_QUOTES, 'UTF-8') ?></h2>
        <form method="post" action="approval-review.php">
            <input type="hidden" name="id" value="<?= (int) $request['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="field">
                <label for="catatan">Catatan <span class="hint">(wajib jika menolak)</span></label>
                <textarea id="catatan" name="catatan" rows="4" maxlength="5000"><?= htmlspecialchars($note, ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div class="actions">
                <button type="submit" class="btn btn-primary" name="keputusan" value="setuju">Setujui</button>
                <button type="submit" class="btn btn-secondary" name="keputusan" value="tolak">Tolak</button>
                <a href="dashboard-approval.php" class="btn btn-secondary">Kembali</a>
            </div>
        </form>
    </div>
<?php else: ?>
    <div class="alert alert-info" style="margin-top:18px">
        Pengajuan ini sudah berada pada status <?= htmlspecialchars((string) $request['status'], ENT_QUOTES, 'UTF-8') ?>.
    </div>
    <a href="dashboard-approval.php" class="btn btn-secondary">Kembali ke Antrean</a>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
