<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

/**
 * Satu-satunya tempat koneksi database dibuat.
 */
final class Database
{
    private static ?PDO $connection = null;

    /**
     * @return array{host:string, port:string, database:string, username:string, password:string, charset:string}
     */
    public static function config(): array
    {
        return [
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: '3306',
            'database' => getenv('DB_NAME') ?: 'internal_dpa',
            'username' => getenv('DB_USER') ?: 'root',
            'password' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
            'charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
        ];
    }

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $config = self::config();

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['database'],
                $config['charset']
            );

            self::$connection = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }

        return self::$connection;
    }

    /**
     * Cek koneksi tanpa membuat halaman mati ketika database tidak tersedia.
     *
     * @return array{status:string, host:string, port:string, database:string, error:?string}
     */
    public static function health(): array
    {
        $config = self::config();

        $result = [
            'status' => 'down',
            'host' => $config['host'],
            'port' => $config['port'],
            'database' => $config['database'],
            'error' => null,
        ];

        try {
            self::connection()->query('SELECT 1');
            $result['status'] = 'up';
        } catch (PDOException $exception) {
            $result['error'] = $exception->getMessage();
        }

        return $result;
    }
}
