<?php

declare(strict_types=1);

/**
 * Router untuk PHP built-in server: menolak file sensitif (.env, .htaccess, src/).
 * Dipakai dengan: php -S localhost:8000 -t . router.php
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = '/' . ltrim((string) $path, '/');

if (preg_match('#/(?:\.|src/)#', $path) === 1) {
    http_response_code(404);
    exit;
}

$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
