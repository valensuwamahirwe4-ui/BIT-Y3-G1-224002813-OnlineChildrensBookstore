<?php
namespace App\Controllers;

use App\Models\Book;
use App\Services\BookValidator;
use App\Support\Flash;

class BookController extends BaseController
{
    private Book $books;

    public function __construct()
    {
        $this->books = new Book();
    }

    /** Public catalogue. Server-rendered so it works even when JavaScript is off. */
    public function index(): void
    {
        $q   = trim((string)($_GET['q'] ?? ''));
        $age = (string)($_GET['age_group'] ?? '');
        $color = (string)($_GET['color'] ?? '');
        if ($age !== '' && !in_array($age, Book::AGE_GROUPS, true)) {
            $age = '';
        }
        if ($color !== '' && !in_array($color, Book::AGE_GROUP_COLORS, true)) {
            $color = '';
        }
        $this->render('books/index', [
            'title' => 'Browse books', 'books' => $this->books->search($q, $age, 60, $color),
            'q' => $q, 'age' => $age, 'color' => $color, 'ageGroups' => Book::AGE_GROUPS,
            'ageGroupColors' => Book::AGE_GROUP_COLORS,
        ]);
    }

    public function show(): void
    {
        $book = $this->books->find((int)($_GET['id'] ?? 0));
        if (!$book) {
            $this->abort(404, 'Book not found.');
        }
        $this->render('books/show', ['title' => $book['title'], 'book' => $book]);
    }

    // ---------- Admin CRUD ----------

    public function manage(): void
    {
        $this->requireAdmin();
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }
        $this->render('books/manage', [
            'title' => 'Manage books',
            'books' => $this->books->search($q, '', 500),
            'q' => $q,
            'bulkOld' => [],
            'bulkErrors' => [],
        ]);
    }

    public function bulkSave(): void
    {
        $this->requireAdmin();
        $this->requirePost();

        $ids = $_POST['ids'] ?? [];
        $titles = $_POST['title'] ?? [];
        $prices = $_POST['price'] ?? [];
        $stocks = $_POST['stock'] ?? [];
        $updates = [];
        $bulkOld = ['title' => [], 'price' => [], 'stock' => []];
        $errors = [];

        if (!is_array($ids) || !is_array($titles) || !is_array($prices) || !is_array($stocks)) {
            Flash::error('Invalid bulk edit submission.');
            redirect('admin-books');
        }

        foreach ($ids as $rawId) {
            $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                $errors['general'][] = 'Invalid book identifier.';
                continue;
            }

            $title = trim((string)($titles[$id] ?? ''));
            $price = trim((string)($prices[$id] ?? ''));
            $stock = trim((string)($stocks[$id] ?? ''));
            $bulkOld['title'][$id] = $title;
            $bulkOld['price'][$id] = $price;
            $bulkOld['stock'][$id] = $stock;

            if ($title === '' || mb_strlen($title) > 150) {
                $errors[$id]['title'] = 'Title is required (max 150 characters).';
            }
            if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $price) || (float)$price <= 0 || (float)$price > 1000000) {
                $errors[$id]['price'] = 'Enter a valid price.';
            }
            if (filter_var($stock, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]) === false) {
                $errors[$id]['stock'] = 'Enter stock from 0 to 100,000.';
            }
            if (!$this->books->find($id)) {
                $errors[$id]['general'] = 'Book not found.';
            }
            if (!isset($errors[$id])) {
                $updates[$id] = [
                    'title' => $title,
                    'price' => number_format((float)$price, 2, '.', ''),
                    'stock' => (int)$stock,
                ];
            }
        }

        if ($errors) {
            $q = trim((string)($_POST['q'] ?? ''));
            $this->render('books/manage', [
                'title' => 'Manage books',
                'books' => $this->books->search($q, '', 500),
                'q' => $q,
                'bulkOld' => $bulkOld,
                'bulkErrors' => $errors,
            ], 422);
            return;
        }

        if (!$updates) {
            Flash::error('No books were submitted for editing.');
            redirect('admin-books');
        }

        $this->books->updateFields($updates);
        Flash::success('Book names, prices, and quantities updated.');
        redirect('admin-books');
    }

    public function form(): void
    {
        $this->requireAdmin();
        $id   = (int)($_GET['id'] ?? 0);
        $book = $id ? $this->books->find($id) : null;
        if ($id && !$book) {
            $this->abort(404, 'Book not found.');
        }
        $this->render('books/form', [
            'title' => $book ? 'Edit book' : 'Add book', 'book' => $book,
            'old' => $book ?? [], 'errors' => [], 'ageGroups' => Book::AGE_GROUPS,
        ]);
    }

    public function save(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        $id   = (int)($_POST['id'] ?? 0);
        $data = BookValidator::normalise($_POST);
        $errors = BookValidator::validate($data);
        $existing = $id ? $this->books->find($id) : null;
        if ($id && !$existing) {
            $this->abort(404, 'Book not found.');
        }
        if ($errors) {
            $this->render('books/form', [
                'title' => $id ? 'Edit book' : 'Add book', 'book' => $existing,
                'old' => $data, 'errors' => $errors, 'ageGroups' => Book::AGE_GROUPS,
            ], 422);
            return;
        }
        $data['price'] = number_format((float)$data['price'], 2, '.', '');
        $data['stock'] = (int)$data['stock'];
        if ($id) {
            $this->books->update($id, $data);
            Flash::success('Book updated.');
        } else {
            $this->books->create($data);
            Flash::success('Book added.');
        }
        redirect('admin-books');
    }

    public function delete(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        $id = (int)($_POST['id'] ?? 0);
        try {
            if ($this->books->delete($id) === 1) {
                Flash::success('Book deleted.');
            } else {
                Flash::error('Book not found.');
            }
        } catch (\PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) !== 1451) {
                throw $e;
            }
            Flash::error('This book cannot be deleted because it appears in existing orders. Set its stock to 0 instead.');
        }
        redirect('admin-books');
    }
}
