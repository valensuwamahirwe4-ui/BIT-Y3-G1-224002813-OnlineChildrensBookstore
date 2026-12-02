<?php
namespace App\Models;

use RuntimeException;

class Order extends BaseModel
{
    public const STATUSES = ['pending', 'shipped', 'cancelled', 'paid'];

    /**
     * Create an order from a cart [book_id => quantity] inside one transaction.
     * Prices and stock come from the database, never from the browser.
     */
    public function createFromCart(int $customerId, array $cart): int
    {
        if (!$cart) {
            throw new RuntimeException('Your cart is empty.');
        }
        ksort($cart, SORT_NUMERIC);
        $this->db->beginTransaction();
        try {
            $lines = [];
            $total = 0.0;
            $select = $this->db->prepare('SELECT book_id, title, price, stock FROM books WHERE book_id = :id FOR UPDATE');
            foreach ($cart as $bookId => $qty) {
                $bookId = filter_var($bookId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $quantity = filter_var($qty, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($bookId === false || $quantity === false) {
                    throw new RuntimeException('The cart contains an invalid item or quantity.');
                }
                $select->execute([':id' => $bookId]);
                $book = $select->fetch();
                if (!$book) {
                    throw new RuntimeException('A book in your cart no longer exists.');
                }
                if ($quantity > (int)$book['stock']) {
                    throw new RuntimeException('Not enough stock for "' . $book['title'] . '".');
                }
                $lines[] = [$book['book_id'], $quantity, $book['price']];
                $total  += (float)$book['price'] * $quantity;
            }

            $ins = $this->db->prepare("INSERT INTO orders (customer_id, total, status) VALUES (:c, :t, 'pending')");
            $ins->execute([':c' => $customerId, ':t' => number_format($total, 2, '.', '')]);
            $orderId = (int)$this->db->lastInsertId();

            $item  = $this->db->prepare('INSERT INTO order_items (order_id, book_id, quantity, unit_price) VALUES (:o, :b, :q, :p)');
            $stock = $this->db->prepare('UPDATE books SET stock = stock - :q WHERE book_id = :b AND stock >= :q2');
            foreach ($lines as [$bookId, $qty, $price]) {
                $item->execute([':o' => $orderId, ':b' => $bookId, ':q' => $qty, ':p' => $price]);
                $stock->execute([':q' => $qty, ':b' => $bookId, ':q2' => $qty]);
                if ($stock->rowCount() !== 1) {
                    throw new RuntimeException('Stock changed while ordering. Please try again.');
                }
            }
            $this->db->commit();
            return $orderId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function forCustomer(int $customerId, string $status = ''): array
    {
        $sql = 'SELECT * FROM orders WHERE customer_id = :c';
        $params = [':c' => $customerId];
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND status = :status';
            $params[':status'] = $status;
        }
        $sql .= ' ORDER BY order_date DESC, order_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function all(string $status = ''): array
    {
        $sql = 'SELECT o.*, u.username FROM orders o JOIN users u ON u.user_id = o.customer_id';
        $params = [];
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' WHERE o.status = :status';
            $params[':status'] = $status;
        }
        $sql .= ' ORDER BY o.order_date DESC, o.order_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, u.username, u.email FROM orders o JOIN users u ON u.user_id = o.customer_id WHERE o.order_id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function items(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT oi.*, b.title, b.stock FROM order_items oi JOIN books b ON b.book_id = oi.book_id WHERE oi.order_id = :id'
        );
        $stmt->execute([':id' => $orderId]);
        return $stmt->fetchAll();
    }

    /** Update quantities on a customer's pending order while keeping reserved stock in sync. */
    public function updateItems(int $id, int $customerId, array $quantities): bool
    {
        $this->db->beginTransaction();
        try {
            $order = $this->lockForUpdate($id);
            if (!$order || (int)$order['customer_id'] !== $customerId || $order['status'] !== 'pending') {
                $this->db->commit();
                return false;
            }

            $stmt = $this->db->prepare(
                'SELECT oi.book_id, oi.quantity, oi.unit_price, b.title
                 FROM order_items oi JOIN books b ON b.book_id = oi.book_id
                 WHERE oi.order_id = :id ORDER BY oi.book_id FOR UPDATE'
            );
            $stmt->execute([':id' => $id]);
            $items = $stmt->fetchAll();
            if (!$items) {
                throw new \InvalidArgumentException('This order has no items to update.');
            }

            $current = [];
            foreach ($items as $item) {
                $current[(int)$item['book_id']] = $item;
            }
            $updates = [];
            foreach ($quantities as $bookId => $quantity) {
                $bookId = filter_var((string)$bookId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $quantity = (is_string($quantity) || is_int($quantity))
                    ? filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]])
                    : false;
                if ($bookId === false || $quantity === false || !array_key_exists($bookId, $current)) {
                    throw new \InvalidArgumentException('The submitted order quantities are invalid. Please try again.');
                }
                $updates[$bookId] = $quantity;
            }
            if (count($updates) !== count($current)) {
                throw new \InvalidArgumentException('Submit a quantity for every item in the order.');
            }
            if (!array_filter($updates, static fn (int $quantity): bool => $quantity > 0)) {
                throw new \InvalidArgumentException('An order must contain at least one item.');
            }

            $reserve = $this->db->prepare(
                'UPDATE books SET stock = stock - :quantity WHERE book_id = :book AND stock >= :available'
            );
            $restore = $this->db->prepare('UPDATE books SET stock = stock + :quantity WHERE book_id = :book');
            $change = $this->db->prepare(
                'UPDATE order_items SET quantity = :quantity WHERE order_id = :order AND book_id = :book'
            );
            $remove = $this->db->prepare(
                'DELETE FROM order_items WHERE order_id = :order AND book_id = :book'
            );
            foreach ($current as $bookId => $item) {
                $newQuantity = $updates[$bookId];
                $difference = $newQuantity - (int)$item['quantity'];
                if ($difference > 0) {
                    $reserve->execute([
                        ':quantity' => $difference, ':book' => $bookId, ':available' => $difference,
                    ]);
                    if ($reserve->rowCount() !== 1) {
                        throw new \InvalidArgumentException('Not enough stock is available for "' . $item['title'] . '".');
                    }
                } elseif ($difference < 0) {
                    $restore->execute([':quantity' => -$difference, ':book' => $bookId]);
                }

                if ($newQuantity === 0) {
                    $remove->execute([':order' => $id, ':book' => $bookId]);
                } elseif ($difference !== 0) {
                    $change->execute([
                        ':quantity' => $newQuantity, ':order' => $id, ':book' => $bookId,
                    ]);
                }
            }

            $total = $this->db->prepare(
                'SELECT COALESCE(SUM(unit_price * quantity), 0.00) FROM order_items WHERE order_id = :id'
            );
            $total->execute([':id' => $id]);
            $updateTotal = $this->db->prepare('UPDATE orders SET total = :total WHERE order_id = :id');
            $updateTotal->execute([':total' => $total->fetchColumn(), ':id' => $id]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Update status; cancelling returns the books to stock. A cancelled order is final. */
    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, self::STATUSES, true)) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $order = $this->lockForUpdate($id);
            if (!$order || $order['status'] === 'cancelled') {
                $this->db->commit();
                return false;
            }
            $stmt = $this->db->prepare('UPDATE orders SET status = :s WHERE order_id = :id');
            $stmt->execute([':s' => $status, ':id' => $id]);
            if ($status === 'cancelled' && $order['status'] !== 'cancelled') {
                $this->restoreStock($id);
            }
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cancelPendingForCustomer(int $id, int $customerId): bool
    {
        $this->db->beginTransaction();
        try {
            $order = $this->lockForUpdate($id);
            if (!$order || (int)$order['customer_id'] !== $customerId || $order['status'] !== 'pending') {
                $this->db->commit();
                return false;
            }
            $stmt = $this->db->prepare("UPDATE orders SET status = 'cancelled' WHERE order_id = :id");
            $stmt->execute([':id' => $id]);
            $this->restoreStock($id);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteForCustomer(int $id, int $customerId): bool
    {
        $this->db->beginTransaction();
        try {
            $order = $this->lockForUpdate($id);
            if (!$order || (int)$order['customer_id'] !== $customerId) {
                $this->db->commit();
                return false;
            }
            if ($order['status'] === 'pending') {
                $this->restoreStock($id);
            }
            $stmt = $this->db->prepare('DELETE FROM orders WHERE order_id = :id');
            $stmt->execute([':id' => $id]);
            $this->db->commit();
            return $stmt->rowCount() === 1;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $order = $this->lockForUpdate($id);
            if (!$order) {
                $this->db->commit();
                return false;
            }
            if ($order['status'] === 'pending') {
                $this->restoreStock($id);
            }
            $stmt = $this->db->prepare('DELETE FROM orders WHERE order_id = :id'); // items cascade
            $stmt->execute([':id' => $id]);
            $this->db->commit();
            return $stmt->rowCount() === 1;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function lockForUpdate(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT order_id, customer_id, status FROM orders WHERE order_id = :id FOR UPDATE'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    private function restoreStock(int $orderId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE books b JOIN order_items oi ON oi.book_id = b.book_id
             SET b.stock = b.stock + oi.quantity WHERE oi.order_id = :id'
        );
        $stmt->execute([':id' => $orderId]);
    }
}
