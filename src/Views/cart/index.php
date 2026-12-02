<?php use App\Support\Csrf; ?>
<h1>Your cart</h1>
<?php if (!$lines): ?>
  <p class="card">Your cart is empty. <a href="<?= e(url('books')) ?>">Browse books</a></p>
<?php else: ?>
<form id="cartUpdateForm" method="post" action="<?= e(url('cart-update')) ?>">
  <?= Csrf::field() ?>
</form>
<div class="cart-actions">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Book</th><th>Price</th><th>Qty</th><th>Subtotal</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($lines as $l): ?>
      <tr>
        <td><?= e($l['book']['title']) ?></td>
        <td><?= e(money($l['book']['price'])) ?></td>
        <td><input class="qty" form="cartUpdateForm" type="number" name="qty[<?= (int)$l['book']['book_id'] ?>]" value="<?= (int)$l['qty'] ?>" min="0" max="<?= (int)$l['book']['stock'] ?>" required data-cart-quantity data-price="<?= e($l['book']['price']) ?>" data-subtotal-target="subtotal-<?= (int)$l['book']['book_id'] ?>" aria-label="Quantity for <?= e($l['book']['title']) ?>"></td>
        <td><span id="subtotal-<?= (int)$l['book']['book_id'] ?>"><?= e(money($l['subtotal'])) ?></span></td>
        <td>
          <form method="post" action="<?= e(url('cart-remove')) ?>" class="inline" data-confirm="Remove <?= e($l['book']['title']) ?> from your cart?">
            <?= Csrf::field() ?>
            <input type="hidden" name="book_id" value="<?= (int)$l['book']['book_id'] ?>">
            <button class="btn small danger" type="submit">Remove</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3">Total</th><th colspan="2"><span id="cartTotal" aria-live="polite"><?= e(money($total)) ?></span></th></tr></tfoot>
  </table>
  </div>
  <div class="cart-controls">
    <p id="cartPreviewStatus" class="muted" role="status" aria-live="polite">Change quantities to preview totals, then update your cart.</p>
    <button class="btn" form="cartUpdateForm" type="submit">Update cart</button>
  </div>
</div>
<form method="post" action="<?= e(url('checkout')) ?>" class="mt">
  <?= Csrf::field() ?>
  <button class="btn primary" type="submit">Place order</button>
</form>
<?php endif; ?>
