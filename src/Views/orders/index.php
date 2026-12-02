<?php use App\Support\{Auth, Csrf}; ?>
<div class="row between page-heading">
  <h1><?= e($title) ?></h1>
</div>
<?php
$statusLabels = [
  'pending' => 'Pending',
  'paid' => 'Paid',
  'shipped' => 'Shipped',
  'cancelled' => 'Cancelled',
];
$statusDisplayOrder = ['pending', 'paid', 'shipped', 'cancelled'];
?>
<?php if (!Auth::isAdmin()): ?>
  <p class="muted">Customer: <strong><?= e(Auth::user()['username']) ?></strong></p>
<?php endif; ?>
<div class="order-status-tabs" aria-label="Filter orders by status">
  <a class="order-status-tab <?= $status === '' ? 'active' : '' ?>" href="<?= e(url('orders')) ?>">
    All statuses
  </a>
  <?php foreach ($statusDisplayOrder as $statusName): ?>
    <a class="order-status-tab status-tab-<?= e($statusName) ?> <?= $status === $statusName ? 'active' : '' ?>"
       href="<?= e(url('orders', ['status' => $statusName])) ?>">
      <?= e($statusLabels[$statusName]) ?>
    </a>
  <?php endforeach; ?>
</div>
<form class="search order-filter" method="get" action="<?= e(base_path() . '/index.php') ?>">
  <input type="hidden" name="route" value="orders">
  <label for="statusFilter" class="sr">Filter orders by status</label>
  <select id="statusFilter" name="status" onchange="this.form.submit()">
    <option value="">All statuses</option>
    <?php foreach ($statusDisplayOrder as $s): ?>
      <option value="<?= e($s) ?>" <?= $s === $status ? 'selected' : '' ?>><?= e($statusLabels[$s]) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Filter</button>
  <?php if ($status !== ''): ?>
    <a class="btn small" href="<?= e(url('orders')) ?>">Clear</a>
  <?php endif; ?>
</form>
<?php if (!$orders): ?>
  <div class="card empty-state">
    <h2><?= $status !== '' ? 'No matching orders' : 'No orders yet' ?></h2>
    <p><?= $status !== '' ? 'Try another status or clear the filter.' : 'Browse the catalogue and place your first order.' ?></p>
    <a class="btn small" href="<?= e(url($status !== '' ? 'orders' : 'books')) ?>">
      <?= $status !== '' ? 'View all orders' : 'Browse books' ?>
    </a>
  </div>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead><tr><th>#</th><?php if (Auth::isAdmin()): ?><th>Customer</th><?php endif; ?><th>Date</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td><?= (int)$o['order_id'] ?></td>
      <?php if (Auth::isAdmin()): ?><td><?= e($o['username']) ?></td><?php endif; ?>
      <td><?= e($o['order_date']) ?></td>
      <td><?= e(money($o['total'])) ?></td>
      <td>
        <div class="order-status-cell">
          <span class="badge status-<?= e($o['status']) ?>"><?= e($statusLabels[$o['status']] ?? ucfirst($o['status'])) ?></span>
          <?php if (Auth::isAdmin() && $o['status'] !== 'cancelled'): ?>
            <form method="post" action="<?= e(url('order-status')) ?>" class="order-action-form" data-order-status-form>
              <?= Csrf::field() ?>
              <input type="hidden" name="id" value="<?= (int)$o['order_id'] ?>">
              <input type="hidden" name="return_to" value="orders">
              <label class="sr" for="orderStatus<?= (int)$o['order_id'] ?>">Change status for order #<?= (int)$o['order_id'] ?></label>
              <select id="orderStatus<?= (int)$o['order_id'] ?>" name="status"
                      data-order-status-select data-current-status="<?= e($o['status']) ?>">
                <?php foreach ($statusDisplayOrder as $s): ?>
                  <option value="<?= e($s) ?>" <?= $s === $o['status'] ? 'selected' : '' ?>><?= e($statusLabels[$s]) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn small" type="submit">Update</button>
            </form>
          <?php elseif (!Auth::isAdmin() && $o['status'] === 'pending'): ?>
            <form method="post" action="<?= e(url('order-cancel')) ?>" class="inline" data-confirm="Cancel order #<?= (int)$o['order_id'] ?>?">
              <?= Csrf::field() ?>
              <input type="hidden" name="id" value="<?= (int)$o['order_id'] ?>">
              <input type="hidden" name="return_to" value="orders">
              <button class="btn small danger" type="submit">Cancel</button>
            </form>
          <?php endif; ?>
        </div>
      </td>
      <td>
        <div class="order-actions">
          <?php
          $editRoute = Auth::isAdmin() || $o['status'] !== 'pending' ? 'order' : 'order-edit';
          $editLabel = Auth::isAdmin() ? 'Edit status' : ($o['status'] === 'pending' ? 'Edit books' : 'View order');
          ?>
          <a class="btn small" href="<?= e(url($editRoute, ['id' => $o['order_id']])) ?>"><?= e($editLabel) ?></a>
          <form method="post" action="<?= e(url('order-delete')) ?>" class="inline" data-confirm="Delete order #<?= (int)$o['order_id'] ?> permanently?">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int)$o['order_id'] ?>">
            <button class="btn small danger" type="submit">Delete</button>
          </form>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
