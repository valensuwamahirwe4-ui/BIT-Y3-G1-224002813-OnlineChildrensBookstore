<?php use App\Support\Csrf; ?>
<section class="card narrow">
  <h1>Create an account</h1>
  <form method="post" action="<?= e(url('register-save')) ?>" id="registerForm" novalidate>
    <?= Csrf::field() ?>
    <label for="username">Username</label>
    <input id="username" name="username" value="<?= old($old, 'username') ?>" required maxlength="30" pattern="[A-Za-z0-9_]{3,30}" autocomplete="username">
    <?php if (isset($errors['username'])): ?><p class="error"><?= e($errors['username']) ?></p><?php endif; ?>

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="<?= old($old, 'email') ?>" required maxlength="120" autocomplete="email" placeholder="name@gmail.com" pattern="[A-Za-z0-9._%+\-]+@gmail\.com">
    <?php if (isset($errors['email'])): ?><p class="error"><?= e($errors['email']) ?></p><?php endif; ?>

    <label for="password">Password</label>
    <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
    <?php if (isset($errors['password'])): ?><p class="error"><?= e($errors['password']) ?></p><?php endif; ?>

    <label for="password_confirm">Confirm password</label>
    <input id="password_confirm" type="password" name="password_confirm" required autocomplete="new-password">
    <?php if (isset($errors['password_confirm'])): ?><p class="error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>

    <p class="error" id="clientError" role="alert" hidden></p>
    <button class="btn" type="submit">Register</button>
  </form>
  <p>Already registered? <a href="<?= e(url('login')) ?>">Log in</a></p>
</section>
