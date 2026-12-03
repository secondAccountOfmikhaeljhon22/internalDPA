<?php

declare(strict_types=1);

use App\Database;
use App\Guard\AccessGuard;

require __DIR__ . '/../bootstrap.php';

AccessGuard::requireAdmin('login.php');

$rows = Database::connection()->query(
    'SELECT d.id, d.kode, d.nama, d.tahun, d.anggaran, d.status, d.created_at, b.nama AS bidang
     FROM dpa d
     LEFT JOIN bidang b ON b.id = d.bidang_id
     ORDER BY d.id DESC'
)->fetchAll();

$base = '../';
$title = 'Master DPA';
$active = 'dpa';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> / Master DPA</div>
    <h1 class="page-title">Master DPA</h1>
    <p class="page-desc">Data DPA yang telah diinput pada sub-proses 1.1.</p>
</div>

<div class="card">
    <div class="actions" style="margin:0 0 14px">
        <a href="dpa-create.php" class="btn btn-primary">Tambah Master DPA</a>
    </div>

    <div class="table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Kode</th>
                <th>Nama / Kegiatan</th>
                <th>Tahun</th>
                <th>Bidang</th>
                <th class="number">Anggaran</th>
                <th>Status</th>
                <th>Waktu Input</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="7" class="empty">Belum ada data DPA.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $row['kode'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['tahun'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row['bidang'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="number"><?= number_format((float) $row['anggaran'], 2, ',', '.') ?></td>
                        <td><span class="badge"><?= htmlspecialchars((string) $row['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= htmlspecialchars((string) $row['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
