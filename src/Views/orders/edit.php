<?php use App\Support\Csrf; ?>
<?php
$statusLabels = [
  'pending' => 'Pending',
  'paid' => 'Paid',
  'shipped' => 'Shipped',
  'cancelled' => 'Cancelled',
];
?>
<h1>Edit books for order #<?= (int)$order['order_id'] ?></h1>
<p>Customer: <strong><?= e($order['username']) ?></strong>
  &middot; Status: <span class="badge status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? ucfirst($order['status'])) ?></span>
</p>
<p>Change quantities for this pending order. Set a quantity to 0 to remove that book. At least one book must remain.</p>
<p class="muted">Only an administrator can change the order status. An admin can open this order from All orders to mark it Paid, Shipped or another status.</p>
<form method="post" action="<?= e(url('order-save')) ?>">
  <?= Csrf::field() ?>
  <input type="hidden" name="id" value="<?= (int)$order['order_id'] ?>">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Book</th><th>Unit price</th><th>Quantity</th><th>Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($items as $item): ?>
      <tr>
        <td><?= e($item['title']) ?></td>
        <td><?= e(money($item['unit_price'])) ?></td>
        <td>
          <input class="qty" type="number" name="qty[<?= (int)$item['book_id'] ?>]"
                 value="<?= (int)$item['quantity'] ?>" min="0"
                 max="<?= (int)$item['quantity'] + (int)$item['stock'] ?>" required
                 aria-label="Quantity for <?= e($item['title']) ?>">
        </td>
        <td><?= e(money($item['unit_price'] * $item['quantity'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3">Current total</th><th><?= e(money($order['total'])) ?></th></tr></tfoot>
  </table>
  </div>
  <div class="row mt">
    <button class="btn primary" type="submit">Save changes</button>
    <a class="btn" href="<?= e(url('order', ['id' => $order['order_id']])) ?>">Cancel</a>
  </div>
</form>
