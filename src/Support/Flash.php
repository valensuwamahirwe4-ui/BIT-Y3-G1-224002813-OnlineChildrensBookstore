<?php
namespace App\Support;

/** One-time messages (Post-Redirect-Get). */
class Flash
{
    public static function set(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function success(string $m): void { self::set('success', $m); }
    public static function error(string $m): void   { self::set('error', $m); }

    public static function take(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }
}
