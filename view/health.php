<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use App\Database;

$database = Database::health();
$application = [
    'status' => 'up',
    'name' => APP_NAME,
    'php' => PHP_VERSION,
    'timezone' => date_default_timezone_get(),
    'platform' => PHP_OS,
    'checked_at' => date(DATE_ATOM),
];

$isHealthy = $database['status'] === 'up';

if (!$isHealthy) {
    http_response_code(503);
}

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Health Check - <?= $e($application['name']) ?></title>
    <style>
        :root { color-scheme: light; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #f4f6f8; color: #1f2937; display: grid; place-items: center; padding: 2rem 1rem; }
        main { width: min(100%, 720px); }
        h1 { margin: 0 0 .25rem; font-size: 1.75rem; }
        .subtitle { margin: 0 0 1.5rem; color: #6b7280; }
        .banner { display: flex; align-items: center; gap: .75rem; padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; font-weight: 600; }
        .banner.up { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .banner.down { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .dot { width: .65rem; height: .65rem; border-radius: 50%; background: currentColor; box-shadow: 0 0 0 4px color-mix(in srgb, currentColor 15%, transparent); }
        .grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 1.25rem; box-shadow: 0 1px 2px rgb(0 0 0 / 5%); }
        .card h2 { margin: 0 0 1rem; font-size: 1.1rem; display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
        .badge { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; padding: .25rem .55rem; border-radius: 999px; }
        .badge.up { background: #d1fae5; color: #065f46; }
        .badge.down { background: #fee2e2; color: #991b1b; }
        dl { display: grid; grid-template-columns: auto 1fr; gap: .55rem 1rem; margin: 0; font-size: .9rem; }
        dt { color: #6b7280; }
        dd { margin: 0; text-align: right; overflow-wrap: anywhere; }
        .error { margin-top: 1rem; padding: .75rem; border-radius: 8px; background: #fef2f2; color: #991b1b; font-size: .85rem; overflow-wrap: anywhere; }
        .footer { margin-top: 1.5rem; font-size: .8rem; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
<main>
    <h1>Health Check</h1>
    <p class="subtitle">Status aplikasi dan koneksi database <?= $e($application['name']) ?>.</p>

    <div class="banner <?= $isHealthy ? 'up' : 'down' ?>" role="status">
        <span class="dot" aria-hidden="true"></span>
        <span><?= $isHealthy ? 'Semua layanan dalam keadaan sehat' : 'Database tidak tersedia' ?></span>
    </div>

    <div class="grid">
        <section class="card">
            <h2>Aplikasi <span class="badge up"><?= $e($application['status']) ?></span></h2>
            <dl>
                <dt>Nama</dt><dd><?= $e($application['name']) ?></dd>
                <dt>PHP</dt><dd><?= $e($application['php']) ?></dd>
                <dt>Timezone</dt><dd><?= $e($application['timezone']) ?></dd>
                <dt>Platform</dt><dd><?= $e($application['platform']) ?></dd>
                <dt>Dicek</dt><dd><?= $e($application['checked_at']) ?></dd>
            </dl>
        </section>

        <section class="card">
            <h2>Database <span class="badge <?= $database['status'] === 'up' ? 'up' : 'down' ?>"><?= $e($database['status']) ?></span></h2>
            <dl>
                <dt>Driver</dt><dd>PDO MariaDB</dd>
                <dt>Host</dt><dd><?= $e($database['host']) ?></dd>
                <dt>Port</dt><dd><?= $e($database['port']) ?></dd>
                <dt>Database</dt><dd><?= $e($database['database']) ?></dd>
            </dl>
            <?php if ($database['error'] !== null): ?>
                <p class="error"><?= $e($database['error']) ?></p>
            <?php endif; ?>
        </section>
    </div>

    <p class="footer">Halaman ini mengembalikan HTTP 503 saat database tidak tersedia.</p>
</main>
</body>
</html>
