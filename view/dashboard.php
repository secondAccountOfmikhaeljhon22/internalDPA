<?php

declare(strict_types=1);

use App\Database;
use App\Guard\AccessGuard;

require __DIR__ . '/../bootstrap.php';

$user = AccessGuard::requireAdmin('login.php');
$pdo = Database::connection();

$dpaCount = (int) $pdo->query('SELECT COUNT(*) FROM dpa')->fetchColumn();
$bmdCount = (int) $pdo->query('SELECT COUNT(*) FROM BMD')->fetchColumn();
$userCount = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE aktif = 1')->fetchColumn();

$statusCounts = array_fill_keys([
    'draft',
    'menunggu_verifikasi_pertama',
    'menunggu_verifikasi_kedua',
    'menunggu_acceptor',
    'disetujui',
    'ditolak',
], 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM pengajuan GROUP BY status')->fetchAll() as $row) {
    $statusCounts[(string) $row['status']] = (int) $row['total'];
}

$approvedSummary = $pdo->query(
    "SELECT COUNT(*) AS total, COALESCE(SUM(r.anggaran), 0) AS anggaran,
            COALESCE(SUM(r.realisasi), 0) AS realisasi
     FROM bmd_realisasi r
     JOIN pengajuan p ON p.id = r.pengajuan_id
     WHERE p.status = 'disetujui'"
)->fetch();

$pendingApprovals = $pdo->query(
    "SELECT p.id, p.nomor, p.jenis, p.status, p.created_at,
            b.nama AS bidang, submitter.nama AS pemohon,
            m.kode_bmd, m.nama_barang
     FROM pengajuan p
     LEFT JOIN bidang b ON b.id = p.bidang_id
     LEFT JOIN users submitter ON submitter.id = p.submitted_by
     LEFT JOIN BMD m ON p.jenis = 'pemeliharaan' AND m.id = p.ref_id
     WHERE p.status IN (
        'menunggu_verifikasi_pertama',
        'menunggu_verifikasi_kedua',
        'menunggu_acceptor'
     )
     ORDER BY p.created_at ASC, p.id ASC
     LIMIT 6"
)->fetchAll();

$statusLabels = [
    'draft' => 'Draft',
    'menunggu_verifikasi_pertama' => 'Verifikator 1',
    'menunggu_verifikasi_kedua' => 'Verifikator 2',
    'menunggu_acceptor' => 'Acceptor',
];

$base = '../';
$title = 'Dashboard';
$active = 'dashboard';

require __DIR__ . '/layout/header.php';

?>
<section class="dashboard-intro">
    <div>
        <p class="eyebrow">RINGKASAN OPERASIONAL</p>
        <h1>Selamat datang, <?= htmlspecialchars((string) $user['nama'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Pantau data aset, anggaran, dan alur persetujuan dalam satu tempat.</p>
    </div>
    <div class="intro-meta">
        <span><?= htmlspecialchars(date('d M Y'), ENT_QUOTES, 'UTF-8') ?></span>
        <a class="btn btn-primary" href="bmd-create.php">Tambah BMD <span aria-hidden="true">+</span></a>
    </div>
</section>

<section class="stats-grid" aria-label="Ringkasan data">
    <a class="stat-card" href="dpa-list.php">
        <span class="stat-icon stat-indigo">DPA</span>
        <span class="stat-label">Master DPA</span>
        <strong class="stat-value"><?= number_format($dpaCount, 0, ',', '.') ?></strong>
        <span class="stat-foot">Seluruh data DPA <span aria-hidden="true">↗</span></span>
    </a>
    <a class="stat-card" href="bmd-list.php">
        <span class="stat-icon stat-blue">BMD</span>
        <span class="stat-label">Barang terdaftar</span>
        <strong class="stat-value"><?= number_format($bmdCount, 0, ',', '.') ?></strong>
        <span class="stat-foot">Master barang milik daerah <span aria-hidden="true">↗</span></span>
    </a>
    <a class="stat-card" href="dashboard.php#antrean">
        <span class="stat-icon stat-amber">!</span>
        <span class="stat-label">Perlu ditindaklanjuti</span>
        <strong class="stat-value"><?= number_format(
            $statusCounts['menunggu_verifikasi_pertama']
                + $statusCounts['menunggu_verifikasi_kedua']
                + $statusCounts['menunggu_acceptor'],
            0,
            ',',
            '.'
        ) ?></strong>
        <span class="stat-foot">Pengajuan menunggu persetujuan <span aria-hidden="true">↓</span></span>
    </a>
    <a class="stat-card" href="realisasi-list.php">
        <span class="stat-icon stat-green">✓</span>
        <span class="stat-label">Realisasi disetujui</span>
        <strong class="stat-value"><?= number_format((int) $approvedSummary['total'], 0, ',', '.') ?></strong>
        <span class="stat-foot">Anggaran Rp <?= number_format((float) $approvedSummary['anggaran'], 0, ',', '.') ?></span>
    </a>
</section>

<section class="dashboard-section-grid">
    <div class="panel" id="antrean">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">TINDAKAN</p>
                <h2>Antrean persetujuan</h2>
            </div>
            <span class="counter-pill"><?= number_format(
                $statusCounts['menunggu_verifikasi_pertama']
                    + $statusCounts['menunggu_verifikasi_kedua']
                    + $statusCounts['menunggu_acceptor'],
                0,
                ',',
                '.'
            ) ?> menunggu</span>
        </div>
        <div class="table-wrap">
            <table class="data-table table table-hover align-middle mb-0">
                <thead>
                <tr><th>Pengajuan</th><th>Pemohon</th><th>Tahap</th><th>Diajukan</th></tr>
                </thead>
                <tbody>
                <?php if ($pendingApprovals === []): ?>
                    <tr><td colspan="4" class="empty-state">Tidak ada pengajuan yang menunggu persetujuan.</td></tr>
                <?php else: ?>
                    <?php foreach ($pendingApprovals as $item): ?>
                        <?php
                        $object = $item['kode_bmd'] !== null
                            ? (string) $item['kode_bmd'] . ' — ' . (string) $item['nama_barang']
                            : ucfirst((string) $item['jenis']);
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars((string) $item['nomor'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span class="table-sub"><?= htmlspecialchars($object, ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td>
                                <?= htmlspecialchars((string) ($item['pemohon'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                                <span class="table-sub"><?= htmlspecialchars((string) ($item['bidang'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td><span class="status-chip status-pending"><?= htmlspecialchars($statusLabels[$item['status']] ?? (string) $item['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars(date('d M Y', strtotime((string) $item['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="dashboard-side">
        <div class="panel">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow">AKSES CEPAT</p>
                    <h2>Kelola data</h2>
                </div>
            </div>
            <div class="quick-link-list">
                <a class="quick-link" href="dpa-create.php">
                    <span class="quick-link-icon stat-indigo">D</span>
                    <span><strong>Tambah Master DPA</strong><small>Masukkan kode kegiatan dan pagu</small></span>
                    <span aria-hidden="true">→</span>
                </a>
                <a class="quick-link" href="bmd-create.php">
                    <span class="quick-link-icon stat-blue">B</span>
                    <span><strong>Tambah barang</strong><small>Daftarkan aset ke bidang pemilik</small></span>
                    <span aria-hidden="true">→</span>
                </a>
                <a class="quick-link" href="user-create.php">
                    <span class="quick-link-icon stat-violet">U</span>
                    <span><strong>Akun pengguna</strong><small><?= number_format($userCount, 0, ',', '.') ?> akun aktif</small></span>
                    <span aria-hidden="true">→</span>
                </a>
                <a class="quick-link" href="realisasi-list.php">
                    <span class="quick-link-icon stat-green">R</span>
                    <span><strong>Lihat realisasi</strong><small>Data yang telah disetujui</small></span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>

        <div class="panel budget-panel">
            <p class="eyebrow">REALISASI DISETUJUI</p>
            <h2>Ringkasan anggaran</h2>
            <div class="budget-row"><span>Pagu disetujui</span><strong>Rp <?= number_format((float) $approvedSummary['anggaran'], 0, ',', '.') ?></strong></div>
            <div class="budget-row"><span>Sudah terealisasi</span><strong>Rp <?= number_format((float) $approvedSummary['realisasi'], 0, ',', '.') ?></strong></div>
            <a class="text-link" href="realisasi-list.php">Buka laporan realisasi <span aria-hidden="true">→</span></a>
        </div>
    </aside>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
