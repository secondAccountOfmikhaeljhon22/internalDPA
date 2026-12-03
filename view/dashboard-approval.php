<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Guard\AccessGuard;

require __DIR__ . '/../bootstrap.php';

$approvalRoles = ['verifikator_pertama', 'verifikator_kedua', 'acceptor'];
$user = AccessGuard::requireRoles($approvalRoles, 'login.php');
$statusByRole = [
    'verifikator_pertama' => 'menunggu_verifikasi_pertama',
    'verifikator_kedua' => 'menunggu_verifikasi_kedua',
    'acceptor' => 'menunggu_acceptor',
];
$pendingStatus = $statusByRole[$user['role']];
$stageLabel = Auth::roleLabel($user['role']);
$pdo = Database::connection();

$pendingCountStatement = $pdo->prepare('SELECT COUNT(*) FROM pengajuan WHERE status = ?');
$pendingCountStatement->execute([$pendingStatus]);
$pendingCount = (int) $pendingCountStatement->fetchColumn();

$decisionCounts = ['setuju' => 0, 'tolak' => 0];
$decisionStatement = $pdo->prepare(
    'SELECT keputusan, COUNT(*) AS total
     FROM persetujuan
     WHERE tahap = ?
     GROUP BY keputusan'
);
$decisionStatement->execute([$user['role']]);
foreach ($decisionStatement->fetchAll() as $row) {
    $decisionCounts[(string) $row['keputusan']] = (int) $row['total'];
}

$queue = $pdo->prepare(
    "SELECT p.id, p.nomor, p.jenis, p.status, p.keterangan, p.created_at,
            b.nama AS bidang, submitter.nama AS pemohon,
            m.kode_bmd, m.nama_barang
     FROM pengajuan p
     LEFT JOIN bidang b ON b.id = p.bidang_id
     LEFT JOIN users submitter ON submitter.id = p.submitted_by
     LEFT JOIN BMD m ON p.jenis = 'pemeliharaan' AND m.id = p.ref_id
     WHERE p.status = ?
     ORDER BY p.created_at ASC, p.id ASC"
);
$queue->execute([$pendingStatus]);
$queue = $queue->fetchAll();

$base = '../';
$title = 'Antrean Persetujuan';
$active = 'approval';

require __DIR__ . '/layout/header.php';

?>
<section class="dashboard-intro">
    <div>
        <p class="eyebrow">PUSAT PERSETUJUAN</p>
        <h1>Selamat datang, <?= htmlspecialchars((string) $user['nama'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Anda bertugas sebagai <?= htmlspecialchars($stageLabel, ENT_QUOTES, 'UTF-8') ?>. Tinjau antrean dan catat keputusan dengan teliti.</p>
    </div>
    <div class="intro-meta">
        <span><?= htmlspecialchars(date('d M Y'), ENT_QUOTES, 'UTF-8') ?></span>
        <span class="role-badge"><?= htmlspecialchars($stageLabel, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
</section>

<section class="stats-grid approval-stats" aria-label="Ringkasan keputusan">
    <div class="stat-card stat-card-primary">
        <span class="stat-icon stat-amber">!</span>
        <span class="stat-label">Menunggu tindakan Anda</span>
        <strong class="stat-value"><?= number_format($pendingCount, 0, ',', '.') ?></strong>
        <span class="stat-foot">Pengajuan pada tahap <?= htmlspecialchars($stageLabel, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon stat-green">✓</span>
        <span class="stat-label">Telah disetujui</span>
        <strong class="stat-value"><?= number_format($decisionCounts['setuju'], 0, ',', '.') ?></strong>
        <span class="stat-foot">Keputusan yang Anda berikan</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon stat-red">×</span>
        <span class="stat-label">Telah ditolak</span>
        <strong class="stat-value"><?= number_format($decisionCounts['tolak'], 0, ',', '.') ?></strong>
        <span class="stat-foot">Pengajuan dihentikan di tahap ini</span>
    </div>
</section>

<section class="panel approval-queue-panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">ANTREAN AKTIF</p>
            <h2>Pengajuan untuk ditinjau</h2>
        </div>
        <span class="counter-pill"><?= number_format($pendingCount, 0, ',', '.') ?> menunggu</span>
    </div>
    <div class="table-wrap">
        <table class="data-table table table-hover align-middle mb-0">
            <thead>
            <tr><th>Nomor pengajuan</th><th>Pemohon / Bidang</th><th>Barang</th><th>Uraian</th><th>Diajukan</th><th></th></tr>
            </thead>
            <tbody>
            <?php if ($queue === []): ?>
                <tr>
                    <td colspan="6">
                        <div class="empty-state-block">
                            <span class="empty-state-mark">✓</span>
                            <strong>Antrean Anda sudah kosong</strong>
                            <span>Pengajuan baru akan muncul di sini setelah diteruskan ke tahap <?= htmlspecialchars($stageLabel, ENT_QUOTES, 'UTF-8') ?>.</span>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($queue as $item): ?>
                    <?php
                    $object = $item['kode_bmd'] !== null
                        ? (string) $item['kode_bmd'] . ' — ' . (string) $item['nama_barang']
                        : ucfirst((string) $item['jenis']);
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars((string) $item['nomor'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span class="table-sub"><?= htmlspecialchars(ucfirst((string) $item['jenis']), ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td>
                            <?= htmlspecialchars((string) ($item['pemohon'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                            <span class="table-sub"><?= htmlspecialchars((string) ($item['bidang'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td><?= htmlspecialchars($object, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="truncate-cell"><?= htmlspecialchars((string) ($item['keterangan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(date('d M Y', strtotime((string) $item['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><a class="btn btn-primary btn-small" href="approval-review.php?id=<?= (int) $item['id'] ?>">Tinjau</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
