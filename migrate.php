<?php

declare(strict_types=1);

use App\Database;
use App\Migrator;

require __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Migration hanya boleh dijalankan dari CLI.' . PHP_EOL);
}

try {
    $results = (new Migrator(Database::connection()))->run(APP_ROOT . '/migrations');

    if ($results === []) {
        echo 'Tidak ada file migrasi.' . PHP_EOL;
        exit(0);
    }

    foreach ($results as $result) {
        printf("[%s] %s%s", $result['status'], $result['version'], PHP_EOL);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Migration gagal: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
