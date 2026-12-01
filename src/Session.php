<?php

declare(strict_types=1);

namespace App;

/**
 * Helper session untuk pesan flash dan old input pada form.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function setFlash(string $type, string $message): void
    {
        self::start();
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return array{type:string, message:string}|null
     */
    public static function pullFlash(): ?array
    {
        self::start();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return is_array($flash) ? $flash : null;
    }

    /**
     * @param array<string, mixed> $old
     */
    public static function setOld(array $old): void
    {
        self::start();
        $_SESSION['old'] = $old;
    }

    /**
     * @return array<string, mixed>
     */
    public static function pullOld(): array
    {
        self::start();
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);

        return is_array($old) ? $old : [];
    }

    public static function csrfToken(): string
    {
        self::start();

        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(mixed $token): bool
    {
        self::start();
        $expected = $_SESSION['csrf_token'] ?? null;

        return is_string($token) && is_string($expected) && hash_equals($expected, $token);
    }

    public static function rotateCsrfToken(): string
    {
        self::start();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        return $_SESSION['csrf_token'];
    }
}
