<?php

declare(strict_types=1);

namespace App;

/**
 * Autentikasi sederhana berbasis session untuk peran Admin.
 */
final class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * @return array{id:int, nama:string, email:string, role:string}|null
     */
    public static function user(): ?array
    {
        self::start();
        $user = $_SESSION['user'] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function attempt(string $email, string $password): bool
    {
        self::start();

        $statement = Database::connection()->prepare(
            'SELECT id, nama, email, password_hash, role FROM users
             WHERE email = ? AND aktif = 1 LIMIT 1'
        );
        $statement->execute([$email]);
        $row = $statement->fetch();

        if ($row === false || !password_verify($password, (string) $row['password_hash'])) {
            return false;
        }

        $_SESSION['user'] = [
            'id' => (int) $row['id'],
            'nama' => (string) $row['nama'],
            'email' => (string) $row['email'],
            'role' => (string) $row['role'],
        ];

        return true;
    }

    public static function requireAdmin(string $loginPath = 'login.php'): void
    {
        $user = self::user();

        if ($user === null || $user['role'] !== 'admin') {
            self::start();
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Silakan login sebagai admin terlebih dahulu.',
            ];
            header('Location: ' . $loginPath);
            exit;
        }
    }

    public static function logout(): void
    {
        self::start();
        unset($_SESSION['user']);
    }
}
