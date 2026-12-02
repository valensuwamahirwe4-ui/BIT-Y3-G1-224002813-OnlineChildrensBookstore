<?php use App\Support\Csrf; ?>
<div class="row between">
  <h1>Manage books</h1>
  <a class="btn" href="<?= e(url('book-form')) ?>">+ Add book</a>
</div>
<form class="search" method="get" action="<?= e(base_path() . '/index.php') ?>" role="search">
  <input type="hidden" name="route" value="admin-books">
  <label for="manageSearch" class="sr">Search books by title or author</label>
  <input id="manageSearch" name="q" type="search" value="<?= e($q) ?>" maxlength="100" placeholder="Search title or author">
  <button class="btn" type="submit">Search</button>
  <?php if ($q !== ''): ?>
    <a class="btn small" href="<?= e(url('admin-books')) ?>">Clear</a>
  <?php endif; ?>
</form>
<?php if (!$books): ?>
  <div class="card empty-state">
    <h2><?= $q !== '' ? 'No matching books' : 'No books yet' ?></h2>
    <p><?= $q !== '' ? 'Try another title or author.' : 'Add the first book to the catalogue.' ?></p>
    <a class="btn small" href="<?= e(url($q !== '' ? 'admin-books' : 'book-form')) ?>">
      <?= $q !== '' ? 'View all books' : 'Add book' ?>
    </a>
  </div>
<?php else: ?>
<form method="post" action="<?= e(url('book-bulk-save')) ?>" novalidate>
<?= Csrf::field() ?>
<input type="hidden" name="q" value="<?= e($q) ?>">
<div class="table-wrap">
<table>
  <thead><tr><th>Title</th><th>Author</th><th>Age</th><th>Price (RWF)</th><th>Stock / Quantity</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($books as $b): ?>
    <?php $id = (int)$b['book_id']; ?>
    <tr>
      <td>
        <input type="hidden" name="ids[]" value="<?= $id ?>">
        <input name="title[<?= $id ?>]" value="<?= e($bulkOld['title'][$id] ?? $b['title']) ?>" maxlength="150" required aria-label="Title for <?= e($b['title']) ?>">
        <?php if (isset($bulkErrors[$id]['title'])): ?><p class="error"><?= e($bulkErrors[$id]['title']) ?></p><?php endif; ?>
      </td>
      <td><?= e($b['author']) ?></td>
      <td><?= e($b['age_group']) ?></td>
      <td>
        <input class="qty" type="number" name="price[<?= $id ?>]" value="<?= e($bulkOld['price'][$id] ?? $b['price']) ?>" min="0.01" max="1000000" step="0.01" required aria-label="Price for <?= e($b['title']) ?>">
        <?php if (isset($bulkErrors[$id]['price'])): ?><p class="error"><?= e($bulkErrors[$id]['price']) ?></p><?php endif; ?>
      </td>
      <td>
        <input class="qty" type="number" name="stock[<?= $id ?>]" value="<?= e($bulkOld['stock'][$id] ?? $b['stock']) ?>" min="0" max="100000" required aria-label="Stock quantity for <?= e($b['title']) ?>">
        <?php if (isset($bulkErrors[$id]['stock'])): ?><p class="error"><?= e($bulkErrors[$id]['stock']) ?></p><?php endif; ?>
      </td>
      <td class="actions">
        <a class="btn small" href="<?= e(url('book-form', ['id' => $b['book_id']])) ?>">Edit</a>
        <button class="btn small danger" type="submit" formaction="<?= e(url('book-delete')) ?>" name="id" value="<?= $id ?>" formnovalidate data-confirm="Delete &quot;<?= e($b['title']) ?>&quot;? This cannot be undone.">Delete</button>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<div class="mt">
  <button class="btn" type="submit">Save all changes</button>
</div>
</form>
<?php endif; ?>
