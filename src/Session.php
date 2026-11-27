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
}
