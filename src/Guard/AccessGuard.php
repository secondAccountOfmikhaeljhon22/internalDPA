<?php

declare(strict_types=1);

namespace App\Guard;

use App\Auth;
use App\Session;

final class AccessGuard
{
    /**
     * @return array{id:int, nama:string, email:string, role:string, pegawai_id:?int, bidang_id:?int, bidang_nama:?string}
     */
    public static function requireAdmin(string $loginPath = 'login.php'): array
    {
        return self::authorize(
            ['admin', 'superadmin'],
            $loginPath,
            'Silakan login sebagai admin terlebih dahulu.',
            'Halaman ini hanya dapat diakses oleh Admin atau Superadmin.'
        );
    }

    /**
     * @return array{id:int, nama:string, email:string, role:string, pegawai_id:?int, bidang_id:?int, bidang_nama:?string}
     */
    public static function requireBidang(string $loginPath = 'login.php'): array
    {
        $user = self::authorize(
            ['bidang'],
            $loginPath,
            'Silakan login menggunakan akun Bidang.',
            'Halaman ini hanya dapat diakses oleh akun Bidang yang terhubung ke pegawai.'
        );

        if ($user['pegawai_id'] === null || $user['bidang_id'] === null) {
            self::deny($user, 'Halaman ini hanya dapat diakses oleh akun Bidang yang terhubung ke pegawai.');
        }

        return $user;
    }

    /**
     * @param list<string> $roles
     * @return array{id:int, nama:string, email:string, role:string, pegawai_id:?int, bidang_id:?int, bidang_nama:?string}
     */
    public static function requireRoles(array $roles, string $loginPath = 'login.php'): array
    {
        return self::authorize(
            $roles,
            $loginPath,
            'Silakan login untuk mengakses halaman ini.',
            'Akun ini tidak memiliki akses ke halaman tersebut.'
        );
    }

    /**
     * @param list<string> $roles
     * @return array{id:int, nama:string, email:string, role:string, pegawai_id:?int, bidang_id:?int, bidang_nama:?string}
     */
    private static function authorize(
        array $roles,
        string $loginPath,
        string $loginMessage,
        string $deniedMessage
    ): array {
        $user = Auth::user();

        if ($user === null) {
            Session::setFlash('error', $loginMessage);
            header('Location: ' . $loginPath);
            exit;
        }

        if (!in_array($user['role'], $roles, true)) {
            self::deny($user, $deniedMessage);
        }

        return $user;
    }

    /**
     * @param array{id:int, nama:string, email:string, role:string, pegawai_id:?int, bidang_id:?int, bidang_nama:?string} $user
     */
    private static function deny(array $user, string $message): void
    {
        Session::setFlash('error', $message);
        header('Location: ' . Auth::dashboardPathForRole($user['role']));
        exit;
    }
}
