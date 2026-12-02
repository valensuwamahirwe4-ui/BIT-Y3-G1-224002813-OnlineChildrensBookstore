<?php
namespace App\Controllers;

use App\Models\Order;
use App\Support\Auth;
use App\Support\Flash;

class OrderController extends BaseController
{
    private Order $orders;

    public function __construct()
    {
        $this->orders = new Order();
    }

    public function index(): void
    {
        $this->requireLogin();
        $status = trim((string)($_GET['status'] ?? ''));
        if (!in_array($status, ['', ...Order::STATUSES], true)) {
            $status = '';
        }
        $list = Auth::isAdmin()
            ? $this->orders->all($status)
            : $this->orders->forCustomer(Auth::id(), $status);
        $this->render('orders/index', [
            'title' => Auth::isAdmin() ? 'All orders' : 'My orders',
            'orders' => $list,
            'status' => $status,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function show(): void
    {
        $this->requireLogin();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $order = $id === false ? null : $this->orders->find($id);
        // Customers may only see their own orders; 404 avoids revealing that other IDs exist.
        if (!$order || (!Auth::isAdmin() && (int)$order['customer_id'] !== Auth::id())) {
            $this->abort(404, 'Order not found.');
        }
        $this->render('orders/show', [
            'title' => 'Order #' . $order['order_id'], 'order' => $order,
            'items' => $this->orders->items((int)$order['order_id']), 'statuses' => Order::STATUSES,
        ]);
    }

    public function edit(): void
    {
        $this->requireLogin();
        $rawId = $_GET['id'] ?? null;
        $id = is_string($rawId) || is_int($rawId)
            ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        $order = $id === false ? null : $this->orders->find($id);
        if (!$order || Auth::isAdmin() || (int)$order['customer_id'] !== Auth::id()) {
            $this->abort(404, 'Order not found.');
        }
        if ($order['status'] !== 'pending') {
            Flash::error('Only pending orders can be edited.');
            redirect('order', ['id' => $id]);
        }
        $this->render('orders/edit', [
            'title' => 'Edit order #' . $order['order_id'],
            'order' => $order,
            'items' => $this->orders->items((int)$order['order_id']),
        ]);
    }

    public function save(): void
    {
        $this->requireLogin();
        $this->requirePost();
        if (Auth::isAdmin()) {
            $this->abort(403, 'Only customers can edit order items.');
        }
        $rawId = $_POST['id'] ?? null;
        $id = is_string($rawId) || is_int($rawId)
            ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        if ($id === false) {
            Flash::error('Invalid order.');
            redirect('orders');
        }
        $quantities = $_POST['qty'] ?? null;
        if (!is_array($quantities)) {
            Flash::error('Order quantities are missing.');
            redirect('order-edit', ['id' => $id]);
        }
        try {
            if ($this->orders->updateItems($id, Auth::id(), $quantities)) {
                Flash::success('Order updated.');
                redirect('order', ['id' => $id]);
            }
        } catch (\InvalidArgumentException $e) {
            Flash::error($e->getMessage());
            redirect('order-edit', ['id' => $id]);
        }
        Flash::error('Only your pending orders can be edited.');
        redirect('order', ['id' => $id]);
    }

    public function updateStatus(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            Flash::error('Invalid order.');
            redirect('orders');
        }
        if ($this->orders->updateStatus($id, (string)($_POST['status'] ?? ''))) {
            Flash::success('Order status updated.');
        } else {
            Flash::error('Status could not be changed (order missing, cancelled or invalid status).');
        }
        if (($_POST['return_to'] ?? '') === 'orders') {
            redirect('orders');
        }
        redirect('order', ['id' => $id]);
    }

    /** A customer may cancel their own pending order. */
    public function cancel(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || !$this->orders->cancelPendingForCustomer($id, Auth::id())) {
            $this->abort(404, 'Order not found or cannot be cancelled.');
        }
        Flash::success('Order cancelled.');
        if (($_POST['return_to'] ?? '') === 'orders') {
            redirect('orders');
        }
        redirect('order', ['id' => $id]);
    }

    public function delete(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            Flash::error('Invalid order.');
            redirect('orders');
        }
        $deleted = Auth::isAdmin()
            ? $this->orders->delete($id)
            : $this->orders->deleteForCustomer($id, Auth::id());
        if ($deleted) {
            Flash::success('Order deleted.');
        } else {
            Flash::error('Order not found or you do not have permission to delete it.');
        }
        redirect('orders');
    }
}
