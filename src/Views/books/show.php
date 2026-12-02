<?php use App\Support\{Auth, Csrf}; ?>
<section class="card">
  <div class="book-detail">
    <?php $coverGroup = str_replace('+', '-plus', $book['age_group']); ?>
    <img class="detail-cover" src="<?= e(cover_asset($book['title'], $book['author'], $book['age_group'])) ?>" alt="Cover of <?= e($book['title']) ?>">
    <div>
      <h1><?= e($book['title']) ?></h1>
      <p class="muted">by <?= e($book['author']) ?></p>
      <p><span class="badge">Ages <?= e($book['age_group']) ?></span></p>
      <p class="price"><?= e(money($book['price'])) ?></p>
      <p><?= (int)$book['stock'] > 0 ? (int)$book['stock'] . ' in stock' : '<span class="error">Out of stock</span>' ?></p>

      <?php if (Auth::isAdmin()): ?>
        <a class="btn" href="<?= e(url('book-form', ['id' => $book['book_id']])) ?>">Edit this book</a>
      <?php elseif (Auth::check() && (int)$book['stock'] > 0): ?>
        <form method="post" action="<?= e(url('cart-add')) ?>" class="row">
          <?= Csrf::field() ?>
          <input type="hidden" name="book_id" value="<?= (int)$book['book_id'] ?>">
          <label for="quantity">Quantity</label>
          <input id="quantity" type="number" name="quantity" value="1" min="1" max="<?= (int)$book['stock'] ?>" required>
          <button class="btn" type="submit">Add to cart</button>
        </form>
      <?php elseif (!Auth::check()): ?>
        <p><a href="<?= e(url('login')) ?>">Log in</a> to buy this book.</p>
      <?php endif; ?>
    </div>
  </div>
  <p><a href="<?= e(url('books')) ?>">&larr; Back to all books</a></p>
</section>
