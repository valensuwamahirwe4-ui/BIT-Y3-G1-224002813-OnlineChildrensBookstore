<?php
namespace App\Controllers;

use App\Models\Book;
use App\Models\Order;
use App\Support\Auth;
use App\Support\Flash;

class CartController extends BaseController
{
    public function index(): void
    {
        $this->requireLogin();
        $books = new Book();
        $lines = [];
        $total = 0.0;
        foreach ($_SESSION['cart'] ?? [] as $bookId => $qty) {
            $book = $books->find((int)$bookId);
            if (!$book) {
                unset($_SESSION['cart'][$bookId]);
                continue;
            }
            $sub = (float)$book['price'] * $qty;
            $total += $sub;
            $lines[] = ['book' => $book, 'qty' => $qty, 'subtotal' => $sub];
        }
        $this->render('cart/index', ['title' => 'Your cart', 'lines' => $lines, 'total' => $total]);
    }

    public function add(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $id   = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $qty  = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        $book = $id === false ? null : (new Book())->find($id);
        if (!$book || $qty === false) {
            Flash::error('Invalid book or quantity.');
            redirect('books');
        }
        $newQty = ($_SESSION['cart'][$id] ?? 0) + $qty;
        if ($newQty > (int)$book['stock']) {
            Flash::error('Only ' . (int)$book['stock'] . ' copies of "' . $book['title'] . '" are available.');
            redirect('book', ['id' => $id]);
        }
        $_SESSION['cart'][$id] = $newQty;
        Flash::success('Added to your cart.');
        redirect('cart');
    }

    public function update(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $books = new Book();
        $updates = [];
        $errors = [];
        foreach ((array)($_POST['qty'] ?? []) as $id => $qty) {
            $id = filter_var((string)$id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || !isset($_SESSION['cart'][$id])) {
                continue;
            }
            $book = $books->find($id);
            if (!$book) {
                $errors[] = 'A book in your cart is no longer available. Reload your cart and try again.';
                continue;
            }
            $quantity = filter_var($qty, FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 0) {
                $errors[] = 'Enter a whole-number quantity of 0 or more for "' . $book['title'] . '".';
                continue;
            }
            if ($quantity > (int)$book['stock']) {
                $errors[] = 'Only ' . (int)$book['stock'] . ' copies of "' . $book['title'] . '" are available.';
                continue;
            }
            $updates[$id] = $quantity;
        }
        if ($errors) {
            Flash::error(implode(' ', array_unique($errors)));
            redirect('cart');
        }
        if (!$updates) {
            Flash::error('No cart quantities were submitted. Reload your cart and try again.');
            redirect('cart');
        }
        foreach ($updates as $id => $quantity) {
            if ($quantity === 0) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id] = $quantity;
            }
        }
        Flash::success('Cart updated.');
        redirect('cart');
    }

    public function remove(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $id = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || !isset($_SESSION['cart'][$id])) {
            Flash::error('That item is not in your cart.');
            redirect('cart');
        }
        unset($_SESSION['cart'][$id]);
        Flash::success('Item removed.');
        redirect('cart');
    }

    public function checkout(): void
    {
        $this->requireLogin();
        $this->requirePost();
        try {
            $orderId = (new Order())->createFromCart(Auth::id(), $_SESSION['cart'] ?? []);
        } catch (\RuntimeException $e) {
            Flash::error($e->getMessage());
            redirect('cart');
        }
        $_SESSION['cart'] = [];
        Flash::success('Order #' . $orderId . ' placed successfully.');
        redirect('order', ['id' => $orderId]);
    }
}
