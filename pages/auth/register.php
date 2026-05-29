<?php
// pages/auth/register.php — Registration page + POST handler

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/data.php';

if (is_logged_in()) {
    redirect('/index.php');
}

$errors = [];
$values = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $values['full_name'] = trim($_POST['full_name'] ?? '');
    $values['username']  = trim($_POST['username']  ?? '');
    $values['email']     = trim($_POST['email']     ?? '');
    $password            =      $_POST['password']  ?? '';
    $passwordConfirm     =      $_POST['password_confirm'] ?? '';

    if ($values['full_name'] === '') $errors['full_name'] = 'Full name is required.';
    if ($values['username']  === '') {
        $errors['username'] = 'Username is required.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $values['username'])) {
        $errors['username'] = 'Username must be 3–30 alphanumeric characters or underscores.';
    }
    if ($values['email'] === '' || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'A valid email address is required.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    } elseif ($password !== $passwordConfirm) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        if (username_or_email_exists($values['username'], $values['email'])) {
            $errors['general'] = 'Username or email is already taken.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        create_member_user($values['full_name'], $values['username'], $values['email'], $hash);

        flash_set('success', 'Account created! You can now log in.');
        redirect('/pages/auth/login.php');
    }
}

$pageTitle       = 'Register | LTW Gym';
$pageDescription = 'Create your LTW Gym account and start booking classes today.';
$activePage      = 'register';

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="standalone-page">
  <div class="standalone-card-sm card">
    <header class="standalone-card-header">
      <span class="badge">Join Us</span>
      <h1>Create your<br /><span>Account</span></h1>
    </header>

    <?php if (!empty($errors['general'])): ?>
      <p class="form-error" role="alert"><?= e($errors['general']) ?></p>
    <?php endif; ?>

    <form action="/pages/auth/register.php" method="POST" novalidate>
      <?= csrf_field() ?>

      <div class="input-group">
        <label for="full_name" class="label">Full Name</label>
        <input
          type="text" id="full_name" name="full_name"
          class="input <?= isset($errors['full_name']) ? 'input-error' : '' ?>"
          value="<?= attr($values['full_name'] ?? '') ?>"
          autocomplete="name" required
        />
        <?php if (isset($errors['full_name'])): ?>
          <span class="field-error"><?= e($errors['full_name']) ?></span>
        <?php endif; ?>
      </div>

      <div class="input-group">
        <label for="username" class="label">Username</label>
        <input
          type="text" id="username" name="username"
          class="input <?= isset($errors['username']) ? 'input-error' : '' ?>"
          value="<?= attr($values['username'] ?? '') ?>"
          autocomplete="username" required
        />
        <?php if (isset($errors['username'])): ?>
          <span class="field-error"><?= e($errors['username']) ?></span>
        <?php endif; ?>
      </div>

      <div class="input-group">
        <label for="email" class="label">Email Address</label>
        <input
          type="email" id="email" name="email"
          class="input <?= isset($errors['email']) ? 'input-error' : '' ?>"
          value="<?= attr($values['email'] ?? '') ?>"
          autocomplete="email" required
        />
        <?php if (isset($errors['email'])): ?>
          <span class="field-error"><?= e($errors['email']) ?></span>
        <?php endif; ?>
      </div>

      <div class="input-group">
        <label for="password" class="label">Password</label>
        <input
          type="password" id="password" name="password"
          class="input <?= isset($errors['password']) ? 'input-error' : '' ?>"
          autocomplete="new-password" required
        />
        <small class="text-muted">At least 8 characters.</small>
        <?php if (isset($errors['password'])): ?>
          <span class="field-error"><?= e($errors['password']) ?></span>
        <?php endif; ?>
      </div>

      <div class="input-group">
        <label for="password_confirm" class="label">Confirm Password</label>
        <input
          type="password" id="password_confirm" name="password_confirm"
          class="input <?= isset($errors['password_confirm']) ? 'input-error' : '' ?>"
          autocomplete="new-password" required
        />
        <?php if (isset($errors['password_confirm'])): ?>
          <span class="field-error"><?= e($errors['password_confirm']) ?></span>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn btn-primary btn-full mt-s">
        Create Account
      </button>
    </form>

    <footer class="standalone-card-footer">
      <p>Already have an account? <a href="/pages/auth/login.php">Log in here</a></p>
    </footer>
  </div>
</main>

<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>
