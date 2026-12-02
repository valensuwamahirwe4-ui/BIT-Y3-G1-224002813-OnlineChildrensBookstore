<?php use App\Support\Csrf; ?>
<section class="card narrow">
  <h1>Log in</h1>
  <?php if ($error): ?><p class="alert alert-error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" action="<?= e(url('login-submit')) ?>">
    <?= Csrf::field() ?>
    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="<?= old($old, 'email') ?>" required autocomplete="email" placeholder="Email address">
    <label for="password">Password</label>
    <input id="password" type="password" name="password" required autocomplete="current-password">
    <button class="btn" type="submit">Log in</button>
  </form>
  <p>New here? <a href="<?= e(url('register')) ?>">Create an account</a></p>
</section>
