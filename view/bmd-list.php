<?php

declare(strict_types=1);

use App\Database;
use App\Guard\AccessGuard;
use App\Pagination;

require __DIR__ . '/../bootstrap.php';

AccessGuard::requireAdmin('login.php');

$pdo = Database::connection();

$search = trim((string) ($_GET['q'] ?? ''));
$requestedPerPage = (int) ($_GET['per_page'] ?? 10);
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE m.kode_bmd LIKE ? OR m.nama_barang LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like];
}

$countStatement = $pdo->prepare('SELECT COUNT(*) FROM BMD m ' . $where);
$countStatement->execute($params);
$total = (int) $countStatement->fetchColumn();

$pagination = Pagination::resolvePageSize($total, $requestedPerPage);
$perPageOptions = $pagination['options'];
$perPage = $pagination['per_page'];

$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT m.id, m.kode_bmd, m.nama_barang, m.tahun, m.merk, m.bahan, m.nomor,
               m.lokasi, m.nilai_pembelian, m.keterangan, m.pengguna
        FROM BMD m
        ' . $where . '
        ORDER BY m.id DESC
        LIMIT ' . $perPage . ' OFFSET ' . $offset;

$statement = $pdo->prepare($sql);
$statement->execute($params);
$rows = $statement->fetchAll();

$pageUrl = static function (int $targetPage) use ($search, $perPage): string {
    $query = ['per_page' => $perPage, 'page' => $targetPage];
    if ($search !== '') {
        $query['q'] = $search;
    }

    return 'bmd-list.php?' . http_build_query($query);
};

$base = '../';
$title = 'Master BMD';
$active = 'bmd';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> / Master BMD</div>
    <h1 class="page-title">Master BMD</h1>
    <p class="page-desc">Daftar barang dari tabel BMD. Cari berdasarkan kode atau nama barang, lalu atur jumlah data per halaman.</p>
</div>

<div class="card">
    <div class="actions" style="margin:0 0 14px">
        <a href="bmd-create.php" class="btn btn-primary">Tambah BMD</a>
    </div>

    <form method="get" action="bmd-list.php" class="list-filters">
        <div class="field list-search">
            <label for="q">Cari BMD</label>
            <input type="text" id="q" name="q" placeholder="Kode BMD atau nama barang"
                   value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        </div>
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
        <div class="list-filter-actions">
            <button type="submit" class="btn btn-secondary">Cari</button>
            <?php if ($search !== ''): ?>
                <a href="bmd-list.php?per_page=<?= $perPage ?>" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>No.</th>
                <th>Kode BMD</th>
                <th>Nama Barang</th>
                <th>Tahun</th>
                <th>Merek</th>
                <th>Bahan</th>
                <th>Nomor</th>
                <th>Lokasi</th>
                <th>Nilai Pembelian</th>
                <th>Keterangan</th>
                <th>Pengguna</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="12" class="empty">Tidak ada data BMD.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $index => $row): ?>
                    <tr>
                        <td><?= $offset + $index + 1 ?></td>
                        <td><?= htmlspecialchars((string) $row['kode_bmd'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['tahun'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['merk'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['bahan'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['nomor'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="max-width:220px"><?= htmlspecialchars((string) ($row['lokasi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="number"><?= number_format((float) $row['nilai_pembelian'], 2, ',', '.') ?></td>
                        <td style="max-width:220px"><?= htmlspecialchars((string) $row['keterangan'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['pengguna'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <a href="bmd-create.php?id=<?= (int) $row['id'] ?>" class="btn btn-secondary btn-small">Edit</a>
                            <form method="post" action="bmd-create.php" style="margin:6px 0 0"
                                  onsubmit="return confirm('Yakin ingin menghapus data BMD ini?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-secondary btn-small">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Navigasi halaman daftar barang">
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

            <?php for ($p = $firstPage; $p <= $lastPage; $p++): ?>
                <?php if ($p === $page): ?>
                    <span class="current" aria-current="page"><?= $p ?></span>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($pageUrl($p), ENT_QUOTES, 'UTF-8') ?>"><?= $p ?></a>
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
        Menampilkan <?= $rows === [] ? 0 : $offset + 1 ?>–<?= $offset + count($rows) ?> dari <?= $total ?> data.
    </p>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
