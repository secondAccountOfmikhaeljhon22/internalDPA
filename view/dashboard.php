<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/../bootstrap.php';

Auth::requireAdmin('login.php');

$pdo = Database::connection();
$dpaCount = (int) $pdo->query('SELECT COUNT(*) FROM dpa')->fetchColumn();
$bmdCount = (int) $pdo->query('SELECT COUNT(*) FROM BMD')->fetchColumn();

$dpaRecent = $pdo->query(
    'SELECT d.kode, d.nama, d.tahun, d.status, d.created_at, b.nama AS bidang
     FROM dpa d
     LEFT JOIN bidang b ON b.id = d.bidang_id
     ORDER BY d.id DESC LIMIT 5'
)->fetchAll();

$bmdRecent = $pdo->query(
    'SELECT m.kode_bmd, m.nama_barang, m.tahun, m.nilai_pembelian, b.nama AS bidang
     FROM BMD m
     LEFT JOIN bidang b ON b.id = m.bidang_id
     ORDER BY m.id DESC LIMIT 5'
)->fetchAll();

$base = '../';
$title = 'Dashboard';
$active = 'dashboard';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <h1 class="page-title">Dashboard Admin</h1>
    <p class="page-desc">
        Alur 1.0–2.0: masuk dashboard, lalu pilih penambahan Master DPA atau penambahan BMD.
    </p>
</div>

<div class="grid">
    <a class="menu-card" href="dpa-create.php">
        <div class="menu-icon">📘</div>
        <h3>Penambahan Master DPA</h3>
        <p>Input data DPA termasuk kode yang tertera &rarr; tersimpan di D1 Master DPA.</p>
    </a>

    <a class="menu-card" href="bmd-create.php">
        <div class="menu-icon">📦</div>
        <h3>Penambahan BMD</h3>
        <p>Input data BMD termasuk bidang pemiliknya &rarr; tersimpan di D2 Master BMD.</p>
    </a>
</div>

<div class="grid" style="margin-top:18px">
    <div class="card">
        <h2 class="card-title">Ringkasan Data</h2>
        <table>
            <tbody>
                <tr><th> Master DPA</th><td class="number"><?= $dpaCount ?></td></tr>
                <tr><th> Master BMD</th><td class="number"><?= $bmdCount ?></td></tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2 class="card-title">Petunjuk Singkat</h2>
        <ol style="margin:0;padding-left:20px">
            <li>Pilih menu <strong>Master DPA</strong> untuk menginput kode dan data DPA.</li>
            <li>Pilih menu <strong>Master BMD</strong> untuk menginput barang beserta bidangnya.</li>
            <li>Data yang disimpan berstatus <span class="badge">draft</span> sebelum diproses lebih lanjut.</li>
        </ol>
    </div>
</div>

<div class="grid" style="margin-top:18px">
    <div class="card">
        <h2 class="card-title">DPA Terakhir</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>Kode</th><th>Nama</th><th>Bidang</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php if ($dpaRecent === []): ?>
                    <tr><td colspan="4" class="empty">Belum ada data DPA.</td></tr>
                <?php else: ?>
                    <?php foreach ($dpaRecent as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $row['kode'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $row['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($row['bidang'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge"><?= htmlspecialchars((string) $row['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">BMD Terakhir</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>Kode</th><th>Nama Barang</th><th>Bidang</th><th>Tahun</th></tr>
                </thead>
                <tbody>
                <?php if ($bmdRecent === []): ?>
                    <tr><td colspan="4" class="empty">Belum ada data BMD.</td></tr>
                <?php else: ?>
                    <?php foreach ($bmdRecent as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $row['kode_bmd'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $row['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($row['bidang'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $row['tahun'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
