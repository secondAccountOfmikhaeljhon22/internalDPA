<?php

declare(strict_types=1);

/**
 * Bootstrap minimal: memuat .env, konstanta aplikasi, dan autoloader.
 */

define('APP_ROOT', __DIR__);

$envFile = APP_ROOT . '/.env';

if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES) as $line) {
        $line = trim((string) $line);

        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // Environment variable dari sistem lebih prioritas daripada isi .env.
        if ($key === '' || getenv($key) !== false) {
            continue;
        }

        // Hapus tanda kutip pembungkus jika ada.
        if (
            strlen($value) >= 2
            && (($value[0] === '"' && str_ends_with($value, '"'))
                || ($value[0] === "'" && str_ends_with($value, "'")))
        ) {
            $value = substr($value, 1, -1);
        }

        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
    }
}

unset($envFile, $line, $key, $value);

define('APP_NAME', getenv('APP_NAME') ?: 'internalDPA');

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Jakarta');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = APP_ROOT . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});
