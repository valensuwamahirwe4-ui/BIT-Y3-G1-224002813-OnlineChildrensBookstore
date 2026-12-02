<?php
namespace App\Support;

class Config
{
    private static ?array $data = null;

    public static function get(string $section, string $key)
    {
        if (self::$data === null) {
            self::$data = require __DIR__ . '/../../config/config.php';
        }
        return self::$data[$section][$key] ?? null;
    }
}
