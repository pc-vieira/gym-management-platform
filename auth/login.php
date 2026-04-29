<?php
// auth/login.php — Login page + POST handler

declare(strict_types=1);

require_once __DIR__ . '/../database/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';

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
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT * FROM Users WHERE (username = :id OR email = :id) AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([':id' => $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user']    = [
                'id'        => $user['id'],
                'username'  => $user['username'],
                'full_name' => $user['full_name'],
                'role'      => $user['role'],
                'photo'     => $user['photo'],
            ];

            flash_set('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('/dashboard.php');
        } else {
            $error = 'Invalid username/email or password.';
        }
    }
}

$pageTitle       = 'Login | LTW Gym';
$pageDescription = 'Log in to your LTW Gym account to manage classes and bookings.';
$activePage      = 'login';

require __DIR__ . '/../includes/header.php';
?>

<main class="auth-page">
  <div class="auth-card card">
    <div class="auth-card-header">
      <span class="badge">Members Area</span>
      <h1>Welcome<br /><span>Back</span></h1>
    </div>

    <?php if ($error): ?>
      <p class="form-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form action="/auth/login.php" method="POST" novalidate>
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

    <div class="auth-card-footer">
      <p>Don't have an account? <a href="/auth/register.php">Register here</a></p>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
