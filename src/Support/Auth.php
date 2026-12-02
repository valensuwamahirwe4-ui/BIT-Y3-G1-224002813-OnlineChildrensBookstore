<?php
namespace App\Support;

class Auth
{
    public static function login(array $user): void
    {
        session_regenerate_id(true); // prevents session fixation
        $_SESSION['user'] = [
            'id'       => (int)$user['user_id'],
            'username' => $user['username'],
            'role'     => $user['role'],
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function user(): ?array   { return $_SESSION['user'] ?? null; }
    public static function check(): bool    { return isset($_SESSION['user']); }
    public static function id(): int        { return (int)($_SESSION['user']['id'] ?? 0); }
    public static function isAdmin(): bool  { return ($_SESSION['user']['role'] ?? '') === 'admin'; }
}
