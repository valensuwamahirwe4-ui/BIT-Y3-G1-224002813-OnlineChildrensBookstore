<?php
namespace App\Services;

use App\Models\Book;

/** Reusable rules: plain array in, field-keyed errors out. No HTML, no redirects. */
class BookValidator
{
    public static function normalise(array $in): array
    {
        return [
            'title'     => trim((string)($in['title'] ?? '')),
            'author'    => trim((string)($in['author'] ?? '')),
            'age_group' => trim((string)($in['age_group'] ?? '')),
            'price'     => trim((string)($in['price'] ?? '')),
            'stock'     => trim((string)($in['stock'] ?? '')),
        ];
    }

    public static function validate(array $d): array
    {
        $errors = [];
        if ($d['title'] === '' || mb_strlen($d['title']) > 150) {
            $errors['title'] = 'Title is required (max 150 characters).';
        }
        if ($d['author'] === '' || mb_strlen($d['author']) > 100) {
            $errors['author'] = 'Author is required (max 100 characters).';
        }
        if (!in_array($d['age_group'], Book::AGE_GROUPS, true)) {
            $errors['age_group'] = 'Choose a valid age group.';
        }
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $d['price']) || (float)$d['price'] <= 0 || (float)$d['price'] > 1000000) {
            $errors['price'] = 'Price must be a positive amount up to 1,000,000 RWF with at most 2 decimal places.';
        }
        if (filter_var($d['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]) === false) {
            $errors['stock'] = 'Stock must be a whole number from 0 to 100,000.';
        }
        return $errors;
    }
}
