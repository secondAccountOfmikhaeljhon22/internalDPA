<?php

declare(strict_types=1);

use App\Database;
use App\Guard\AccessGuard;

require __DIR__ . '/../bootstrap.php';

$user = AccessGuard::requireBidang('login.php');
$pdo = Database::connection();
$bidangId = (int) $user['bidang_id'];

$statusCounts = array_fill_keys([
    'draft',
    'menunggu_verifikasi_pertama',
    'menunggu_verifikasi_kedua',
    'menunggu_acceptor',
    'disetujui',
    'ditolak',
], 0);
$countStatement = $pdo->prepare(
    "SELECT status, COUNT(*) AS total
     FROM pengajuan
     WHERE jenis = 'pemeliharaan' AND bidang_id = ?
     GROUP BY status"
);
$countStatement->execute([$bidangId]);
foreach ($countStatement->fetchAll() as $row) {
    $statusCounts[(string) $row['status']] = (int) $row['total'];
}

$approvedSummaryStatement = $pdo->prepare(
    "SELECT COUNT(*) AS total, COALESCE(SUM(r.anggaran), 0) AS anggaran,
            COALESCE(SUM(r.realisasi), 0) AS realisasi
     FROM bmd_realisasi r
     JOIN pengajuan p ON p.id = r.pengajuan_id
     WHERE p.bidang_id = ? AND p.status = 'disetujui'"
);
$approvedSummaryStatement->execute([$bidangId]);
$approvedSummary = $approvedSummaryStatement->fetch();

$requestsStatement = $pdo->prepare(
    "SELECT p.id, p.nomor, p.status, p.created_at, p.keterangan,
            m.kode_bmd, m.nama_barang
     FROM pengajuan p
     JOIN BMD m ON m.id = p.ref_id
     WHERE p.jenis = 'pemeliharaan' AND p.bidang_id = ?
     ORDER BY p.id DESC
     LIMIT 8"
);
$requestsStatement->execute([$bidangId]);
$requests = $requestsStatement->fetchAll();

$approvedStatement = $pdo->prepare(
    "SELECT p.nomor AS nomor_pengajuan, r.kegiatan, r.sub_kegiatan,
            r.tahun, r.anggaran, r.realisasi, m.kode_bmd, m.nama_barang
     FROM bmd_realisasi r
     JOIN pengajuan p ON p.id = r.pengajuan_id
     JOIN BMD m ON m.id = r.bmd_id
     WHERE p.bidang_id = ? AND p.status = 'disetujui'
     ORDER BY p.updated_at DESC, r.id DESC
     LIMIT 5"
);
$approvedStatement->execute([$bidangId]);
$approvedRows = $approvedStatement->fetchAll();

$statusLabels = [
    'draft' => 'Draft',
    'menunggu_verifikasi_pertama' => 'Verifikator 1',
    'menunggu_verifikasi_kedua' => 'Verifikator 2',
    'menunggu_acceptor' => 'Acceptor',
    'disetujui' => 'Disetujui',
    'ditolak' => 'Ditolak',
];
$pendingCount = $statusCounts['menunggu_verifikasi_pertama']
    + $statusCounts['menunggu_verifikasi_kedua']
    + $statusCounts['menunggu_acceptor'];

$base = '../';
$title = 'Dashboard Bidang';
$active = 'dashboard-bidang';

require __DIR__ . '/layout/header.php';

?>
<section class="dashboard-intro">
    <div>
        <p class="eyebrow"><?= htmlspecialchars((string) ($user['bidang_nama'] ?? 'BIDANG'), ENT_QUOTES, 'UTF-8') ?></p>
        <h1>Selamat datang, <?= htmlspecialchars((string) $user['nama'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Pantau pengajuan pemeliharaan dan realisasi anggaran bidang Anda.</p>
    </div>
    <div class="intro-meta">
        <span><?= htmlspecialchars(date('d M Y'), ENT_QUOTES, 'UTF-8') ?></span>
        <a class="btn btn-primary" href="pengajuan-create.php">Buat pengajuan <span aria-hidden="true">+</span></a>
    </div>
</section>

<section class="stats-grid" aria-label="Ringkasan pengajuan bidang">
    <div class="stat-card">
        <span class="stat-icon stat-blue">P</span>
        <span class="stat-label">Total pengajuan</span>
        <strong class="stat-value"><?= number_format(array_sum($statusCounts), 0, ',', '.') ?></strong>
        <span class="stat-foot">Seluruh pengajuan pemeliharaan</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon stat-amber">…</span>
        <span class="stat-label">Dalam proses</span>
        <strong class="stat-value"><?= number_format($pendingCount, 0, ',', '.') ?></strong>
        <span class="stat-foot">Menunggu persetujuan</span>
    </div>
    <a class="stat-card" href="realisasi-list.php">
        <span class="stat-icon stat-green">✓</span>
        <span class="stat-label">Realisasi disetujui</span>
        <strong class="stat-value"><?= number_format((int) $approvedSummary['total'], 0, ',', '.') ?></strong>
        <span class="stat-foot">Lihat seluruh realisasi <span aria-hidden="true">↗</span></span>
    </a>
    <div class="stat-card">
        <span class="stat-icon stat-red">!</span>
        <span class="stat-label">Perlu perbaikan</span>
        <strong class="stat-value"><?= number_format($statusCounts['ditolak'] + $statusCounts['draft'], 0, ',', '.') ?></strong>
        <span class="stat-foot">Draft atau ditolak</span>
    </div>
</section>

<section class="dashboard-section-grid bidang-dashboard-grid">
    <div class="panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">PEMELIHARAAN</p>
                <h2>Pengajuan terbaru</h2>
            </div>
            <a class="text-link" href="pengajuan-create.php">Buat pengajuan <span aria-hidden="true">+</span></a>
        </div>
        <div class="table-wrap">
            <table class="data-table table table-hover align-middle mb-0">
                <thead>
                <tr><th>Nomor / BMD</th><th>Uraian</th><th>Status</th><th>Tanggal</th><th></th></tr>
                </thead>
                <tbody>
                <?php if ($requests === []): ?>
                    <tr><td colspan="5" class="empty-state">Belum ada pengajuan pemeliharaan.</td></tr>
                <?php else: ?>
                    <?php foreach ($requests as $request): ?>
                        <?php $status = (string) $request['status']; ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars((string) $request['nomor'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span class="table-sub"><?= htmlspecialchars((string) $request['kode_bmd'] . ' — ' . (string) $request['nama_barang'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="truncate-cell"><?= htmlspecialchars((string) ($request['keterangan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="status-chip <?= $status === 'disetujui' ? 'status-approved' : ($status === 'ditolak' ? 'status-rejected' : 'status-pending') ?>"><?= htmlspecialchars($statusLabels[$status] ?? $status, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars(date('d M Y', strtotime((string) $request['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($status === 'draft'): ?>
                                    <a class="table-action" href="realisasi-create.php?pengajuan_id=<?= (int) $request['id'] ?>">Isi realisasi <span aria-hidden="true">→</span></a>
                                <?php else: ?>
                                    <span class="muted-text"><?= $status === 'ditolak' ? 'Selesai' : 'Diproses' ?></span>
                                <?php endif; ?>
                            </td>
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
                    <p class="eyebrow">LANGKAH BERIKUTNYA</p>
                    <h2>Alur pengajuan</h2>
                </div>
            </div>
            <ol class="workflow-list">
                <li class="workflow-step">
                    <span class="workflow-number">1</span>
                    <span><strong>Ajukan pemeliharaan</strong><small>Pilih barang BMD milik bidang Anda.</small></span>
                </li>
                <li class="workflow-step">
                    <span class="workflow-number">2</span>
                    <span><strong>Isi data realisasi</strong><small>Pilih kode DPA bidang dan catat anggaran.</small></span>
                </li>
                <li class="workflow-step">
                    <span class="workflow-number">3</span>
                    <span><strong>Tunggu persetujuan</strong><small>Verifikator 1, Verifikator 2, lalu Acceptor.</small></span>
                </li>
            </ol>
            <a class="btn btn-secondary btn-block" href="pengajuan-create.php">Mulai pengajuan</a>
        </div>

        <div class="panel budget-panel">
            <p class="eyebrow">RINGKASAN DISETUJUI</p>
            <h2>Realisasi bidang</h2>
            <div class="budget-row"><span>Anggaran</span><strong>Rp <?= number_format((float) $approvedSummary['anggaran'], 0, ',', '.') ?></strong></div>
            <div class="budget-row"><span>Realisasi</span><strong>Rp <?= number_format((float) $approvedSummary['realisasi'], 0, ',', '.') ?></strong></div>
            <a class="text-link" href="realisasi-list.php">Lihat detail <span aria-hidden="true">→</span></a>
        </div>
    </aside>
</section>

<section class="panel dashboard-bottom-panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">LAPORAN</p>
            <h2>Realisasi yang telah disetujui</h2>
        </div>
        <a class="text-link" href="realisasi-list.php">Lihat semua <span aria-hidden="true">→</span></a>
    </div>
    <div class="table-wrap">
        <table class="data-table table table-hover align-middle mb-0">
            <thead>
            <tr><th>Pengajuan / Barang</th><th>Kegiatan</th><th>Kode DPA</th><th>Tahun</th><th>Anggaran</th><th>Realisasi</th></tr>
            </thead>
            <tbody>
            <?php if ($approvedRows === []): ?>
                <tr><td colspan="6" class="empty-state">Realisasi yang disetujui akan muncul di sini.</td></tr>
            <?php else: ?>
                <?php foreach ($approvedRows as $row): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars((string) $row['nomor_pengajuan'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span class="table-sub"><?= htmlspecialchars((string) $row['kode_bmd'] . ' — ' . (string) $row['nama_barang'], ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td><?= htmlspecialchars((string) $row['kegiatan'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row['sub_kegiatan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['tahun'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="number">Rp <?= number_format((float) $row['anggaran'], 0, ',', '.') ?></td>
                        <td class="number">Rp <?= number_format((float) $row['realisasi'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
