<?php
// pages/auth/login.php — Login page + POST handler

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/data.php';

if (is_logged_in()) {
    redirect('/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        $user = find_active_user_by_identifier($identifier);

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user']    = [
                'id'              => $user['id'],
                'username'        => $user['username'],
                'email'           => $user['email'],
                'full_name'       => $user['full_name'],
                'role'            => $user['role'],
                'plan'            => $user['plan'] ?? 'none',
                'profile_picture' => $user['profile_picture'] ?? null,
                'payment_method'  => $user['payment_method'] ?? null,
                'payment_summary' => $user['payment_summary'] ?? null,
                'bio'             => $user['bio'] ?? null,
            ];

            flash_set('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('/pages/dashboard/');
        } else {
            $error = 'Invalid username/email or password.';
        }
    }
}

$pageTitle       = 'Login | LTW Gym';
$pageDescription = 'Log in to your LTW Gym account to manage classes and bookings.';
$activePage      = 'login';

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="standalone-page">
  <div class="standalone-card-sm card">
    <header class="standalone-card-header">
      <span class="badge">Members Area</span>
      <h1>Welcome<br /><span>Back</span></h1>
    </header>

    <?php if ($error): ?>
      <p class="form-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form action="/pages/auth/login.php" method="POST" novalidate>
      <?= csrf_field() ?>

      <div class="input-group">
        <label for="identifier" class="label">Username or Email</label>
        <input
          type="text"
          id="identifier"
          name="identifier"
          class="input"
          autocomplete="username"
          required
          value="<?= attr($_POST['identifier'] ?? '') ?>"
        />
      </div>

      <div class="input-group">
        <label for="password" class="label">Password</label>
        <input
          type="password"
          id="password"
          name="password"
          class="input"
          autocomplete="current-password"
          required
        />
      </div>

      <button type="submit" class="btn btn-primary btn-full mt-s">
        Log In
      </button>
    </form>

    <footer class="standalone-card-footer">
      <p>Don't have an account? <a href="/pages/auth/register.php">Register here</a></p>
    </footer>
  </div>
</main>

<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>
