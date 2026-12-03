<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Guard\AccessGuard;
use App\Pagination;

require __DIR__ . '/../bootstrap.php';

$user = AccessGuard::requireRoles(['bidang', 'admin', 'superadmin'], 'login.php');

if ($user['role'] === 'bidang') {
    $user = AccessGuard::requireBidang('login.php');
}

$pdo = Database::connection();
$requestedPerPage = (int) ($_GET['per_page'] ?? 10);
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = "WHERE p.status = 'disetujui'";
$params = [];
if ($user['role'] === 'bidang') {
    $where .= ' AND p.bidang_id = ?';
    $params[] = (int) $user['bidang_id'];
}

$countStatement = $pdo->prepare(
    'SELECT COUNT(*)
     FROM bmd_realisasi r
     JOIN pengajuan p ON p.id = r.pengajuan_id
     ' . $where
);
$countStatement->execute($params);
$total = (int) $countStatement->fetchColumn();

$pagination = Pagination::resolvePageSize($total, $requestedPerPage);
$perPageOptions = $pagination['options'];
$perPage = $pagination['per_page'];

$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$statement = $pdo->prepare(
    "SELECT r.id, p.nomor AS nomor_pengajuan, p.bidang_id,
            r.kegiatan, r.sub_kegiatan, r.tahun, r.anggaran, r.realisasi,
            m.kode_bmd, m.nama_barang, b.nama AS nama_bidang,
            a.decided_at AS disetujui_pada
     FROM bmd_realisasi r
     JOIN pengajuan p ON p.id = r.pengajuan_id
     JOIN BMD m ON m.id = r.bmd_id
     JOIN bidang b ON b.id = p.bidang_id
     LEFT JOIN persetujuan a
        ON a.pengajuan_id = p.id AND a.tahap = 'acceptor' AND a.keputusan = 'setuju'
     " . $where . '
     ORDER BY COALESCE(a.decided_at, p.updated_at) DESC, r.id DESC
     LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$statement->execute($params);
$rows = $statement->fetchAll();

$pageUrl = static function (int $targetPage) use ($perPage): string {
    return 'realisasi-list.php?' . http_build_query([
        'per_page' => $perPage,
        'page' => $targetPage,
    ]);
};

$isBidang = $user['role'] === 'bidang';
$base = '../';
$title = 'Realisasi Disetujui';
$active = 'realisasi-disetujui';
$description = $isBidang
    ? 'Realisasi yang telah disetujui untuk bidang Anda.'
    : 'Realisasi yang telah disetujui dari seluruh bidang.';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb">
        <a href="<?= htmlspecialchars(Auth::dashboardPathForRole($user['role']), ENT_QUOTES, 'UTF-8') ?>">Dashboard</a>
        / Realisasi Disetujui
    </div>
    <h1 class="page-title">Realisasi Disetujui</h1>
    <p class="page-desc"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
</div>

<div class="card">
    <form method="get" action="realisasi-list.php" class="list-filters">
        <div class="field list-page-size">
            <label for="per_page">Tampilkan</label>
            <select id="per_page" name="per_page" onchange="this.form.submit()">
                <?php foreach ($perPageOptions as $option): ?>
                    <option value="<?= $option ?>" <?= $perPage === $option ? 'selected' : '' ?>>
                        <?= $option ?> data
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <div class="table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>No.</th>
                <th>Nomor Pengajuan</th>
                <th>BMD</th>
                <th>Bidang</th>
                <th>Kegiatan</th>
                <th>Kode DPA</th>
                <th>Tahun</th>
                <th>Anggaran</th>
                <th>Realisasi</th>
                <th>Disetujui Pada</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="10" class="empty">Belum ada realisasi yang disetujui.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $index => $row): ?>
                    <tr>
                        <td><?= $offset + $index + 1 ?></td>
                        <td><?= htmlspecialchars((string) $row['nomor_pengajuan'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['kode_bmd'] . ' — ' . (string) $row['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['nama_bidang'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['kegiatan'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row['sub_kegiatan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['tahun'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="number"><?= number_format((float) $row['anggaran'], 2, ',', '.') ?></td>
                        <td class="number"><?= number_format((float) $row['realisasi'], 2, ',', '.') ?></td>
                        <td><?= htmlspecialchars((string) ($row['disetujui_pada'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Navigasi halaman realisasi disetujui">
            <?php if ($page > 1): ?>
                <a href="<?= htmlspecialchars($pageUrl($page - 1), ENT_QUOTES, 'UTF-8') ?>" rel="prev">Sebelumnya</a>
            <?php else: ?>
                <span class="disabled" aria-disabled="true">Sebelumnya</span>
            <?php endif; ?>

            <?php
            $firstPage = max(1, $page - 2);
            $lastPage = min($pages, $page + 2);
            ?>

            <?php if ($firstPage > 1): ?>
                <a href="<?= htmlspecialchars($pageUrl(1), ENT_QUOTES, 'UTF-8') ?>">1</a>
                <?php if ($firstPage > 2): ?><span class="ellipsis" aria-hidden="true">…</span><?php endif; ?>
            <?php endif; ?>

            <?php for ($targetPage = $firstPage; $targetPage <= $lastPage; $targetPage++): ?>
                <?php if ($targetPage === $page): ?>
                    <span class="current" aria-current="page"><?= $targetPage ?></span>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($pageUrl($targetPage), ENT_QUOTES, 'UTF-8') ?>"><?= $targetPage ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($lastPage < $pages): ?>
                <?php if ($lastPage < $pages - 1): ?><span class="ellipsis" aria-hidden="true">…</span><?php endif; ?>
                <a href="<?= htmlspecialchars($pageUrl($pages), ENT_QUOTES, 'UTF-8') ?>"><?= $pages ?></a>
            <?php endif; ?>

            <?php if ($page < $pages): ?>
                <a href="<?= htmlspecialchars($pageUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>" rel="next">Selanjutnya</a>
            <?php else: ?>
                <span class="disabled" aria-disabled="true">Selanjutnya</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <p class="hint" style="margin-top:12px">
        Menampilkan <?= $rows === [] ? 0 : $offset + 1 ?>–<?= $offset + count($rows) ?> dari <?= $total ?> data disetujui.
    </p>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
