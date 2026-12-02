<?php
namespace App\Controllers;

use App\Models\Book;
use App\Support\Logger;

/** JSON API: stable shape, correct media type, correct status codes, no debug output. */
class ApiController
{
    public function books(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
            $this->json(['message' => 'Method not allowed'], 405);
        }
        $q   = trim((string)($_GET['q'] ?? ''));
        $age = trim((string)($_GET['age_group'] ?? ''));
        $color = trim((string)($_GET['color'] ?? ''));

        if (mb_strlen($q) > 100) {
            $this->json(['message' => 'Search text is too long (max 100 characters).'], 400);
        }
        if ($age !== '' && !in_array($age, Book::AGE_GROUPS, true)) {
            $this->json(['message' => 'Invalid age group.'], 400);
        }
        if ($color !== '' && !in_array($color, Book::AGE_GROUP_COLORS, true)) {
            $this->json(['message' => 'Invalid color.'], 400);
        }
        try {
            $books = (new Book())->search($q, $age, 60, $color);
        } catch (\Throwable $e) {
            Logger::error($e, 'api-books');
            $this->json(['message' => 'Something went wrong. Please try again later.'], 500);
        }
        $data = array_map(fn($b) => [
            'id' => (int)$b['book_id'], 'title' => $b['title'], 'author' => $b['author'],
            'age_group' => $b['age_group'], 'price' => (float)$b['price'], 'stock' => (int)$b['stock'],
            'cover_url' => cover_asset($b['title'], $b['author'], $b['age_group']),
        ], $books);
        $this->json(['data' => $data, 'meta' => ['count' => count($data)]]);
    }

    public function notFound(): void
    {
        $this->json(['message' => 'Not found'], 404);
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
