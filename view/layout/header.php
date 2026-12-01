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
$stylesheetVersion = (string) filemtime(__DIR__ . '/../../assets/css/app.css');
$brandImageUrl = $base . 'assets/images/bapperida-logo.png?v=' . rawurlencode((string) filemtime(__DIR__ . '/../../assets/images/bapperida-logo.png'));
$userInitial = $user === null ? '' : strtoupper(substr($user['nama'], 0, 1));

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> · Internal DPA</title>
    <link rel="icon" type="image/png" sizes="96x96" href="<?= htmlspecialchars($brandImageUrl, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>assets/css/app.css?v=<?= htmlspecialchars($stylesheetVersion, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
<?php if ($user !== null): ?>
    <div class="app-shell">
        <aside class="app-sidebar">
            <a class="sidebar-brand" href="<?= htmlspecialchars(Auth::dashboardPathForRole($user['role']), ENT_QUOTES, 'UTF-8') ?>">
                <img class="brand-logo" src="<?= htmlspecialchars($brandImageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
                <span>
                    <strong>Internal DPA</strong>
                    <small>Data &amp; Anggaran</small>
                </span>
            </a>

            <div class="sidebar-profile">
                <span class="profile-avatar"><?= htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="profile-copy">
                    <strong><?= htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <small><?= htmlspecialchars(Auth::roleLabel($user['role']), ENT_QUOTES, 'UTF-8') ?></small>
                </span>
                <span class="profile-indicator" aria-label="Akun aktif"></span>
            </div>

            <nav class="sidebar-nav" aria-label="Navigasi utama">
                <?php if ($user['role'] === 'bidang'): ?>
                    <span class="nav-section-label">MENU BIDANG</span>
                    <a href="dashboard-bidang.php" class="sidebar-link <?= $active === 'dashboard-bidang' ? 'active' : '' ?>" <?= $active === 'dashboard-bidang' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true">⌂</span><span>Dashboard</span>
                    </a>
                    <a href="pengajuan-create.php" class="sidebar-link <?= $active === 'pengajuan' ? 'active' : '' ?>" <?= $active === 'pengajuan' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true">＋</span><span>Pengajuan Pemeliharaan</span>
                    </a>
                    <a href="realisasi-list.php" class="sidebar-link <?= $active === 'realisasi-disetujui' ? 'active' : '' ?>" <?= $active === 'realisasi-disetujui' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true">▤</span><span>Realisasi Disetujui</span>
                    </a>
                <?php elseif (in_array($user['role'], ['verifikator_pertama', 'verifikator_kedua', 'acceptor'], true)): ?>
                    <span class="nav-section-label">WORKSPACE</span>
                    <a href="dashboard-approval.php" class="sidebar-link <?= $active === 'approval' ? 'active' : '' ?>" <?= $active === 'approval' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true">▦</span><span>Antrean Persetujuan</span>
                    </a>
                <?php else: ?>
                    <span class="nav-section-label">WORKSPACE</span>
                    <a href="dashboard.php" class="sidebar-link <?= $active === 'dashboard' ? 'active' : '' ?>" <?= $active === 'dashboard' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true">⌂</span><span>Dashboard</span>
                    </a>

                    <span class="nav-section-label">DATA MASTER</span>
                    <a href="dpa-list.php" class="sidebar-link <?= $active === 'dpa' ? 'active' : '' ?>" <?= $active === 'dpa' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true">▤</span><span>Master DPA</span>
                    </a>
                    <a href="bmd-list.php" class="sidebar-link <?= $active === 'bmd' ? 'active' : '' ?>" <?= $active === 'bmd' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true">▣</span><span>Master BMD</span>
                    </a>

                    <span class="nav-section-label">LAPORAN &amp; AKUN</span>
                    <a href="realisasi-list.php" class="sidebar-link <?= $active === 'realisasi-disetujui' ? 'active' : '' ?>" <?= $active === 'realisasi-disetujui' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true">▥</span><span>Realisasi Disetujui</span>
                    </a>
                    <a href="user-create.php" class="sidebar-link <?= $active === 'users' ? 'active' : '' ?>" <?= $active === 'users' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true">♙</span><span>Akun Pengguna</span>
                    </a>
                <?php endif; ?>

                <span class="nav-section-label">SISTEM</span>
                <a href="health.php" class="sidebar-link <?= $active === 'health' ? 'active' : '' ?>">
                    <span class="nav-icon" aria-hidden="true">◉</span><span>Status Sistem</span>
                </a>
            </nav>

            <div class="sidebar-bottom">
                <form method="post" action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>auth.php">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="sidebar-logout">
                        <span class="nav-icon" aria-hidden="true">↪</span><span>Keluar</span>
                    </button>
                </form>
                <span class="sidebar-version">Internal DPA <span>•</span> <?= date('Y') ?></span>
            </div>
        </aside>

        <div class="app-main">
            <header class="app-topbar">
                <div class="topbar-page">
                    <span class="topbar-kicker">SISTEM PENGELOLAAN INTERNAL</span>
                    <strong><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="topbar-tools">
                    <span class="topbar-date"><?= htmlspecialchars(date('d M Y'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="topbar-avatar"><?= htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </header>

            <main class="container">
                <?php if ($flash !== null): ?>
                    <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
<?php else: ?>
    <header class="guest-topbar">
        <div class="guest-topbar-inner">
            <a class="sidebar-brand" href="login.php">
                <img class="brand-logo" src="<?= htmlspecialchars($brandImageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
                <span>
                    <strong>Internal DPA</strong>
                    <small>Data &amp; Anggaran</small>
                </span>
            </a>
            <nav class="guest-nav">
                <a href="login.php">Login</a>
                <a href="health.php">Status Sistem</a>
            </nav>
        </div>
    </header>
    <main class="container guest-container">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
<?php endif; ?>
