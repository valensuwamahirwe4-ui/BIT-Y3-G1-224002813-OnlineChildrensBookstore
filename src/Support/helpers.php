<?php
// Small global helpers used by controllers and views.

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return $dir === '.' ? '' : $dir;
}

function url(string $route, array $params = []): string
{
    $query = ['route' => $route] + $params;
    return base_path() . '/index.php?' . http_build_query($query);
}

function asset(string $path): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function cover_asset(string $title, string $author, string $ageGroup): string
{
    $query = http_build_query([
        'title' => $title,
        'author' => $author,
        'age' => $ageGroup,
    ]);
    return asset('assets/covers.php?' . $query);
}

function redirect(string $route, array $params = []): void
{
    header('Location: ' . url($route, $params));
    exit;
}

function money($amount): string
{
    return number_format((float)$amount, 0, '.', ',') . ' RWF';
}

function old(array $old, string $key, $default = '')
{
    return e($old[$key] ?? $default);
}
