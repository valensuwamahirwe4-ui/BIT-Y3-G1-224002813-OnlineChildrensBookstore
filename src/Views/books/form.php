<?php use App\Support\Csrf; $editing = !empty($book); ?>
<section class="card narrow">
  <h1><?= $editing ? 'Edit book' : 'Add a book' ?></h1>
  <form method="post" action="<?= e(url('book-save')) ?>" novalidate>
    <?= Csrf::field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$book['book_id'] ?>"><?php endif; ?>

    <label for="title">Title</label>
    <input id="title" name="title" value="<?= old($old, 'title') ?>" required maxlength="150">
    <?php if (isset($errors['title'])): ?><p class="error"><?= e($errors['title']) ?></p><?php endif; ?>

    <label for="author">Author</label>
    <input id="author" name="author" value="<?= old($old, 'author') ?>" required maxlength="100">
    <?php if (isset($errors['author'])): ?><p class="error"><?= e($errors['author']) ?></p><?php endif; ?>

    <label for="age_group">Age group</label>
    <select id="age_group" name="age_group" required>
      <option value="">Choose...</option>
      <?php foreach ($ageGroups as $g): ?>
        <option value="<?= e($g) ?>" <?= ($old['age_group'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['age_group'])): ?><p class="error"><?= e($errors['age_group']) ?></p><?php endif; ?>

    <label for="price">Price (RWF)</label>
    <input id="price" name="price" type="number" step="0.01" min="0.01" value="<?= old($old, 'price') ?>" required>
    <?php if (isset($errors['price'])): ?><p class="error"><?= e($errors['price']) ?></p><?php endif; ?>

    <label for="stock">Stock</label>
    <input id="stock" name="stock" type="number" min="0" value="<?= old($old, 'stock', '0') ?>" required>
    <?php if (isset($errors['stock'])): ?><p class="error"><?= e($errors['stock']) ?></p><?php endif; ?>

    <button class="btn" type="submit"><?= $editing ? 'Save changes' : 'Add book' ?></button>
    <a href="<?= e(url('admin-books')) ?>">Cancel</a>
  </form>
</section>
