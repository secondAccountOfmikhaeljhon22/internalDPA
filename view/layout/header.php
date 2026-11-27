<?php

declare(strict_types=1);

use App\Auth;
use App\Session;

Auth::start();

$base = $base ?? '../';
$title = $title ?? 'Internal DPA';
$active = $active ?? '';
$user = Auth::user();
$flash = Session::pullFlash();

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> · Internal DPA</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>assets/css/app.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <div class="brand-mark">DPA</div>
            <div>
                <div class="brand-title">Sistem Informasi Internal DPA</div>
                <div class="brand-sub">Portal Pengelolaan Data Anggaran &amp; Barang Milik Negara</div>
            </div>
        </div>

        <?php if ($user !== null): ?>
            <nav class="topnav">
                <a href="dashboard.php" class="<?= $active === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                <a href="dpa-list.php" class="<?= $active === 'dpa' ? 'active' : '' ?>">Master DPA</a>
                <a href="bmd-list.php" class="<?= $active === 'bmd' ? 'active' : '' ?>">Master BMD</a>
                <a href="health.php">Kesehatan</a>
                <span class="user-chip"><?= htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                <form method="post" action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>auth.php" style="margin:0">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit">Keluar</button>
                </form>
            </nav>
        <?php else: ?>
            <nav class="topnav">
                <a href="login.php">Login Admin</a>
                <a href="health.php">Kesehatan</a>
            </nav>
        <?php endif; ?>
    </div>
</header>

<main class="container">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
