<?php use App\Support\{Auth, Csrf}; ?>
<?php
$statusLabels = [
  'pending' => 'Pending',
  'paid' => 'Paid',
  'shipped' => 'Shipped',
  'cancelled' => 'Cancelled',
];
?>
<section class="card">
  <h1>Order #<?= (int)$order['order_id'] ?></h1>
  <p>Customer: <?= e($order['username']) ?> &middot; Date: <?= e($order['order_date']) ?></p>
  <p>Status: <span class="badge status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? ucfirst($order['status'])) ?></span></p>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Book</th><th>Unit price</th><th>Qty</th><th>Line total</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i): ?>
      <tr>
        <td><?= e($i['title']) ?></td>
        <td><?= e(money($i['unit_price'])) ?></td>
        <td><?= (int)$i['quantity'] ?></td>
        <td><?= e(money($i['unit_price'] * $i['quantity'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3">Total</th><th><?= e(money($order['total'])) ?></th></tr></tfoot>
  </table>
  </div>

  <?php if (!Auth::isAdmin() && $order['status'] === 'pending'): ?>
    <div class="row">
      <a class="btn" href="<?= e(url('order-edit', ['id' => $order['order_id']])) ?>">Edit books</a>
      <form method="post" action="<?= e(url('order-cancel')) ?>" class="inline" data-confirm="Cancel order #<?= (int)$order['order_id'] ?>?">
        <?= Csrf::field() ?>
        <input type="hidden" name="id" value="<?= (int)$order['order_id'] ?>">
        <button class="btn danger" type="submit">Cancel order</button>
      </form>
    </div>
  <?php endif; ?>

  <?php if (Auth::isAdmin() && $order['status'] !== 'cancelled'): ?>
    <form method="post" action="<?= e(url('order-status')) ?>" class="row" data-order-status-form>
      <?= Csrf::field() ?>
      <input type="hidden" name="id" value="<?= (int)$order['order_id'] ?>">
      <label for="status">Change status</label>
      <select id="status" name="status" data-order-status-select data-current-status="<?= e($order['status']) ?>">
        <?php foreach ($statuses as $s): ?>
          <option value="<?= e($s) ?>" <?= $s === $order['status'] ? 'selected' : '' ?>><?= e($statusLabels[$s]) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn" type="submit">Update</button>
    </form>
  <?php endif; ?>

  <form method="post" action="<?= e(url('order-delete')) ?>" class="mt" data-confirm="Delete order #<?= (int)$order['order_id'] ?> permanently?">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$order['order_id'] ?>">
    <button class="btn danger" type="submit">Delete order</button>
  </form>
  <p><a href="<?= e(url('orders')) ?>">&larr; Back to orders</a></p>
</section>
