<?php
// admin/user_form.php — Admin: create or edit a user
 
declare(strict_types=1);
 
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/data.php';
 
require_role('admin', '/dashboard.php');
 
$editId = positive_int_filter($_GET['id'] ?? 0);
$isEdit = $editId > 0;
$user   = null;
 
if ($isEdit) {
    $user = admin_get_user($editId);
    if (!$user) {
        flash_set('error', 'User not found.');
        header('Location: /admin/users.php');
        exit;
    }
}
 
$errors = [];
$values = [
    'full_name' => $user['full_name'] ?? '',
    'username'  => $user['username'] ?? '',
    'email'     => $user['email'] ?? '',
    'role'      => $user['role'] ?? 'member',
    'plan'      => $user['plan'] ?? 'none',
    'is_active' => $user['is_active'] ?? 1,
];
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
 
    $values['full_name'] = trim($_POST['full_name'] ?? '');
    $values['username']  = trim($_POST['username'] ?? '');
    $values['email']     = trim($_POST['email'] ?? '');
    $values['role']      = valid_filter($_POST['role'] ?? '', ['member', 'trainer', 'admin']);
    $values['plan']      = valid_filter($_POST['plan'] ?? '', ['none', 'starter', 'pro', 'elite']);
    $values['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $password            = $_POST['password'] ?? '';
 
    if ($values['full_name'] === '') $errors[] = 'Full name is required.';
    if ($values['username'] === '')  $errors[] = 'Username is required.';
    if ($values['email'] === '')     $errors[] = 'Email is required.';
    if ($values['role'] === '')      $errors[] = 'Invalid role.';
    if (!$isEdit && $password === '') $errors[] = 'Password is required for new users.';
    if ($password !== '' && strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
 
    if (empty($errors)) {
        if ($isEdit) {
            if (admin_username_taken_by_other($editId, $values['username'])) $errors[] = 'Username already in use.';
            if (admin_email_taken_by_other($editId, $values['email']))       $errors[] = 'Email already in use.';
        } else {
            if (admin_username_exists($values['username'])) $errors[] = 'Username already in use.';
            if (admin_email_exists($values['email']))       $errors[] = 'Email already in use.';
        }
    }
 
    if (empty($errors)) {
        if ($isEdit) {
            admin_update_user(
                $editId,
                $values['full_name'],
                $values['username'],
                $values['email'],
                $values['role'],
                $values['plan'],
                $values['is_active']
            );
            if ($password !== '') {
                update_user_password($editId, password_hash($password, PASSWORD_BCRYPT));
            }
            flash_set('success', 'User updated successfully.');
        } else {
            admin_create_user(
                $values['full_name'],
                $values['username'],
                $values['email'],
                password_hash($password, PASSWORD_BCRYPT),
                $values['role'],
                $values['plan']
            );
            flash_set('success', 'User created successfully.');
        }
        header('Location: /admin/users.php');
        exit;
    }
}
 
$pageTitle  = ($isEdit ? 'Edit User' : 'New User') . ' | LTW Gym';
$activePage = 'dashboard';
 
require __DIR__ . '/../includes/header.php';
?>
 
<main class="container">
  <header class="page-header">
    <span class="badge">Admin</span>
    <h1><?= $isEdit ? 'Edit' : 'New' ?> <br/><span>User</span></h1>
    <div class="page-header-actions">
      <a href="/admin/users.php" class="btn btn-outline">← Back</a>
    </div>
  </header>
 
  <?php if (!empty($errors)): ?>
    <div class="flash flash--error mt-m">
      <?php foreach ($errors as $err): ?>
        <p><?= e($err) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
 
  <div class="form-card mt-l">
    <form method="post" action="">
      <?= csrf_field() ?>
 
      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name"
               value="<?= e($values['full_name']) ?>" required>
      </div>
 
      <div class="form-row">
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username"
                 value="<?= e($values['username']) ?>" required>
        </div>
        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email"
                 value="<?= e($values['email']) ?>" required>
        </div>
      </div>
 
      <div class="form-row">
        <div class="form-group">
          <label for="role">Role</label>
          <select id="role" name="role">
            <option value="member"  <?= $values['role'] === 'member'  ? 'selected' : '' ?>>Member</option>
            <option value="trainer" <?= $values['role'] === 'trainer' ? 'selected' : '' ?>>Trainer</option>
            <option value="admin"   <?= $values['role'] === 'admin'   ? 'selected' : '' ?>>Admin</option>
          </select>
        </div>
        <div class="form-group">
          <label for="plan">Plan</label>
          <select id="plan" name="plan">
            <option value="none"    <?= $values['plan'] === 'none'    ? 'selected' : '' ?>>None</option>
            <option value="starter" <?= $values['plan'] === 'starter' ? 'selected' : '' ?>>Starter</option>
            <option value="pro"     <?= $values['plan'] === 'pro'     ? 'selected' : '' ?>>Pro</option>
            <option value="elite"   <?= $values['plan'] === 'elite'   ? 'selected' : '' ?>>Elite</option>
          </select>
        </div>
      </div>
 
      <div class="form-group">
        <label for="password"><?= $isEdit ? 'New Password (leave blank to keep current)' : 'Password' ?></label>
        <input type="password" id="password" name="password"
               <?= $isEdit ? '' : 'required' ?> minlength="8"
               placeholder="<?= $isEdit ? 'Leave blank to keep current' : 'Min. 8 characters' ?>">
      </div>
 
      <?php if ($isEdit): ?>
      <div class="form-group form-checkbox">
        <label>
          <input type="checkbox" name="is_active" value="1"
                 <?= $values['is_active'] ? 'checked' : '' ?>>
          Active account
        </label>
      </div>
      <?php endif; ?>
 
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">
          <?= $isEdit ? 'Save Changes' : 'Create User' ?>
        </button>
        <a href="/admin/users.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</main>
 
<?php require __DIR__ . '/../includes/footer.php'; ?>