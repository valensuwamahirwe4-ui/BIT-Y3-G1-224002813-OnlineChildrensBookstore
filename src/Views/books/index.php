<?php use App\Models\Book; use App\Support\{Auth, Csrf}; ?>
<section class="catalog-heading">
  <div>
    <p class="eyebrow">Readers Library</p>
    <h1>Browse the complete book stock</h1>
  </div>
  <p>All books are shown below. Choose an age range or its color to narrow the stock, then open a title to view details.</p>
</section>
<section class="age-browse" aria-label="Browse books by age and color">
  <?php foreach ($ageGroups as $g): ?>
    <?php $colorName = Book::AGE_GROUP_COLORS[$g]; $coverGroup = str_replace('+', '-plus', $g); ?>
    <a class="age-tile age-color-<?= e($colorName) ?>" href="<?= e(url('books', ['age_group' => $g, 'color' => $colorName])) ?>">
      <img src="<?= e(asset('assets/images/age-' . $coverGroup . '.svg')) ?>" alt="" loading="lazy">
      <span>Ages <?= e($g) ?></span>
      <span class="color-label"><?= e(ucfirst($colorName)) ?></span>
    </a>
  <?php endforeach; ?>
</section>
<form id="searchForm" class="search" method="get" action="<?= e(base_path() . '/index.php') ?>" role="search">
  <input type="hidden" name="route" value="books">
  <label for="searchInput" class="sr">Search by title or author</label>
  <input id="searchInput" name="q" type="search" value="<?= e($q) ?>" placeholder="Search title or author" maxlength="100">
  <label for="ageSelect" class="sr">Age group</label>
  <select id="ageSelect" name="age_group">
    <option value="">All ages</option>
    <?php foreach ($ageGroups as $g): ?>
      <option value="<?= e($g) ?>" <?= $g === $age ? 'selected' : '' ?>>Ages <?= e($g) ?></option>
    <?php endforeach; ?>
  </select>
  <label for="colorSelect" class="sr">Book color group</label>
  <select id="colorSelect" name="color">
    <option value="">All colors</option>
    <?php foreach ($ageGroupColors as $group => $colorName): ?>
      <option value="<?= e($colorName) ?>" <?= $colorName === $color ? 'selected' : '' ?>><?= e(ucfirst($colorName)) ?> (ages <?= e($group) ?>)</option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Search</button>
</form>
<div class="row between search-actions">
  <p id="searchStatus" class="muted" role="status" aria-live="polite"><?= count($books) ?> book(s) found</p>
  <?php if ($q !== '' || $age !== '' || $color !== ''): ?>
    <a class="btn small" href="<?= e(url('books')) ?>">Clear filters</a>
  <?php endif; ?>
</div>

<div id="results" class="grid" data-api="<?= e(base_path() . '/index.php') ?>" data-detail="<?= e(url('book')) ?>"
     data-cover-base="<?= e(asset('assets/images/age-')) ?>"
     data-admin="<?= Auth::isAdmin() ? '1' : '0' ?>"
     <?php if (Auth::isAdmin()): ?>
       data-edit="<?= e(url('book-form')) ?>"
       data-delete="<?= e(url('book-delete')) ?>"
       data-csrf="<?= e(Csrf::token()) ?>"
     <?php endif; ?>>
  <?php foreach ($books as $b): ?>
    <?php $coverGroup = str_replace('+', '-plus', $b['age_group']); $colorName = Book::AGE_GROUP_COLORS[$b['age_group']]; ?>
    <article class="card book age-color-<?= e($colorName) ?>">
      <a class="book-cover" href="<?= e(url('book', ['id' => $b['book_id']])) ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= e(cover_asset($b['title'], $b['author'], $b['age_group'])) ?>" alt="Cover of <?= e($b['title']) ?>" loading="lazy">
      </a>
      <h2><a href="<?= e(url('book', ['id' => $b['book_id']])) ?>"><?= e($b['title']) ?></a></h2>
      <p class="muted">by <?= e($b['author']) ?></p>
      <p><span class="badge">Ages <?= e($b['age_group']) ?> · <?= e(ucfirst($colorName)) ?></span></p>
      <p class="price"><?= e(money($b['price'])) ?></p>
      <p class="<?= (int)$b['stock'] > 0 ? 'ok' : 'error' ?>"><?= (int)$b['stock'] > 0 ? (int)$b['stock'] . ' copies in stock' : 'Out of stock' ?></p>
      <?php if (Auth::isAdmin()): ?>
        <div class="row book-actions">
          <a class="btn small" href="<?= e(url('book-form', ['id' => $b['book_id']])) ?>">Update</a>
          <form method="post" action="<?= e(url('book-delete')) ?>" class="inline" data-confirm="Delete &quot;<?= e($b['title']) ?>&quot;? This cannot be undone.">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int)$b['book_id'] ?>">
            <button class="btn small danger" type="submit">Delete</button>
          </form>
        </div>
      <?php else: ?>
        <a class="btn small" href="<?= e(url('book', ['id' => $b['book_id']])) ?>">Details</a>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
<div id="noResults" class="card empty-state" <?= $books ? 'hidden' : '' ?>>
  <h2>No books found</h2>
  <p>Try a different title, author or age group.</p>
  <a class="btn small" href="<?= e(url('books')) ?>">Browse all books</a>
</div>
