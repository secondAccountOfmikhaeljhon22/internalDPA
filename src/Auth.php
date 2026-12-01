<?php

declare(strict_types=1);

namespace App;

/**
 * Autentikasi berbasis session untuk seluruh peran aplikasi.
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
     * @return array{id:int, nama:string, email:string, role:string, pegawai_id:?int, bidang_id:?int, bidang_nama:?string}|null
     */
    public static function user(): ?array
    {
        self::start();
        $user = $_SESSION['user'] ?? null;

        if (!is_array($user)) {
            return null;
        }

        return [
            'id' => (int) ($user['id'] ?? 0),
            'nama' => (string) ($user['nama'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'role' => (string) ($user['role'] ?? ''),
            'pegawai_id' => isset($user['pegawai_id']) ? (int) $user['pegawai_id'] : null,
            'bidang_id' => isset($user['bidang_id']) ? (int) $user['bidang_id'] : null,
            'bidang_nama' => isset($user['bidang_nama']) ? (string) $user['bidang_nama'] : null,
        ];
    }

    public static function attempt(string $email, string $password): bool
    {
        self::start();

        $statement = Database::connection()->prepare(
            "SELECT u.id, u.nama AS user_nama, u.email AS user_email, u.password_hash, u.role,
                    p.id AS pegawai_id, p.nama AS pegawai_nama, p.email AS pegawai_email,
                    p.bidang_id, b.nama AS bidang_nama
             FROM users u
             LEFT JOIN pegawai p ON p.id = u.pegawai_id
             LEFT JOIN bidang b ON b.id = p.bidang_id
             WHERE u.aktif = 1
               AND u.role IN (
                    'admin', 'superadmin', 'bidang',
                    'verifikator_pertama', 'verifikator_kedua', 'acceptor'
               )
               AND (
                    (u.role IN ('admin', 'superadmin') AND u.email = ?)
                    OR (
                        u.role NOT IN ('admin', 'superadmin')
                        AND p.email = ?
                        AND p.aktif = 1
                        AND (u.role <> 'bidang' OR p.bidang_id IS NOT NULL)
                    )
               )
             LIMIT 1"
        );
        $statement->execute([$email, $email]);
        $row = $statement->fetch();

        if ($row === false || !password_verify($password, (string) $row['password_hash'])) {
            return false;
        }

        $isEmployeeAccount = $row['role'] === 'bidang';
        $_SESSION['user'] = [
            'id' => (int) $row['id'],
            'nama' => $isEmployeeAccount ? (string) $row['pegawai_nama'] : (string) $row['user_nama'],
            'email' => $isEmployeeAccount ? (string) $row['pegawai_email'] : (string) $row['user_email'],
            'role' => (string) $row['role'],
            'pegawai_id' => $row['pegawai_id'] === null ? null : (int) $row['pegawai_id'],
            'bidang_id' => $row['bidang_id'] === null ? null : (int) $row['bidang_id'],
            'bidang_nama' => $row['bidang_nama'] === null ? null : (string) $row['bidang_nama'],
        ];

        return true;
    }

    public static function requireAdmin(string $loginPath = 'login.php'): void
    {
        $user = self::user();

        if ($user === null) {
            self::start();
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Silakan login sebagai admin terlebih dahulu.',
            ];
            header('Location: ' . $loginPath);
            exit;
        }

        if (!in_array($user['role'], ['admin', 'superadmin'], true)) {
            self::start();
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Halaman ini hanya dapat diakses oleh Admin atau Superadmin.',
            ];
            header('Location: ' . self::dashboardPathForRole($user['role']));
            exit;
        }
    }

    public static function requireBidang(string $loginPath = 'login.php'): void
    {
        $user = self::user();

        if ($user === null) {
            self::start();
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Silakan login menggunakan akun Bidang.',
            ];
            header('Location: ' . $loginPath);
            exit;
        }

        if ($user['role'] !== 'bidang' || $user['pegawai_id'] === null || $user['bidang_id'] === null) {
            self::start();
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Halaman ini hanya dapat diakses oleh akun Bidang yang terhubung ke pegawai.',
            ];
            header('Location: ' . self::dashboardPathForRole($user['role']));
            exit;
        }
    }

    /**
     * @param list<string> $roles
     */
    public static function requireRoles(array $roles, string $loginPath = 'login.php'): void
    {
        $user = self::user();

        if ($user === null) {
            self::start();
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Silakan login untuk mengakses halaman ini.',
            ];
            header('Location: ' . $loginPath);
            exit;
        }

        if (!in_array($user['role'], $roles, true)) {
            self::start();
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Akun ini tidak memiliki akses ke halaman tersebut.',
            ];
            header('Location: ' . self::dashboardPathForRole($user['role']));
            exit;
        }
    }

    public static function dashboardPathForRole(string $role): string
    {
        if ($role === 'bidang') {
            return 'dashboard-bidang.php';
        }

        if (in_array($role, ['verifikator_pertama', 'verifikator_kedua', 'acceptor'], true)) {
            return 'dashboard-approval.php';
        }

        return 'dashboard.php';
    }

    public static function roleLabel(string $role): string
    {
        return [
            'admin' => 'Admin',
            'superadmin' => 'Superadmin',
            'bidang' => 'Bidang',
            'verifikator_pertama' => 'Verifikator 1',
            'verifikator_kedua' => 'Verifikator 2',
            'acceptor' => 'Acceptor',
        ][$role] ?? 'Pengguna';
    }

    public static function logout(): void
    {
        self::start();
        unset($_SESSION['user']);
    }
}
