<?php
use App\Support\{Auth, Csrf, Flash};
$cartCount = array_sum($_SESSION['cart'] ?? []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | Readers Bookstore</title>
  <?php $stylesheetPath = dirname(__DIR__, 3) . '/public/assets/css/style.css'; ?>
  <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>?v=<?= (int)@filemtime($stylesheetPath) ?>">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
  <div class="container bar">
    <a class="brand" href="<?= e(url('books')) ?>">Readers Library</a>
    <button class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="mainNav">Menu</button>
    <nav id="mainNav" class="nav" aria-label="Main">
      <a href="<?= e(url('books')) ?>">Browse books</a>
      <?php if (Auth::check()): ?>
        <?php if (Auth::isAdmin()): ?>
          <a href="<?= e(url('admin-books')) ?>">Manage books</a>
          <a href="<?= e(url('orders')) ?>">All orders</a>
        <?php else: ?>
          <a href="<?= e(url('cart')) ?>">Cart (<?= (int)$cartCount ?>)</a>
          <a href="<?= e(url('orders')) ?>">My orders</a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('logout')) ?>" class="inline">
          <?= Csrf::field() ?>
          <button class="link" type="submit">Log out (<?= e(Auth::user()['username']) ?>)</button>
        </form>
      <?php else: ?>
        <a href="<?= e(url('login')) ?>">Log in</a>
        <a href="<?= e(url('register')) ?>">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main id="main" class="container">
  <div aria-live="polite">
  <?php foreach (Flash::take() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
  </div>
