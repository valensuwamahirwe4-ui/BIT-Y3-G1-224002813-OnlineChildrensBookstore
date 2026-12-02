<?php
namespace App\Support;

class View
{
    public static function render(string $view, array $data = [], int $httpStatus = 200): void
    {
        http_response_code($httpStatus);
        extract($data, EXTR_SKIP);
        $title = $data['title'] ?? "Children's Bookstore";
        $file  = __DIR__ . '/../Views/' . $view . '.php';
        require __DIR__ . '/../Views/layout/header.php';
        require $file;
        require __DIR__ . '/../Views/layout/footer.php';
    }
}
