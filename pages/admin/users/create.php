<?php
// pages/admin/users/create.php — Admin: create a new user
// (Editing is handled on /pages/users/public.php?edit=1.)

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/lib/session.php';
require_once __DIR__ . '/../../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../../includes/lib/helpers.php';
require_once __DIR__ . '/../../../includes/data.php';

require_role('admin', '/pages/dashboard/');

// If admin opened this URL with ?id=N, redirect to the edit page.
$editId = positive_int_filter($_GET['id'] ?? 0);
if ($editId > 0) {
    header('Location: /pages/users/public.php?id=' . $editId . '&edit=1');
    exit;
}

$errors = [];
$values = [
    'full_name' => '',
    'username'  => '',
    'email'     => '',
    'role'      => 'member',
    'plan'      => 'none',
];

$trainerBio      = '';
$specializations = [];
$certifications  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $values['full_name'] = trim($_POST['full_name'] ?? '');
    $values['username']  = trim($_POST['username']  ?? '');
    $values['email']     = trim($_POST['email']     ?? '');
    $values['role']      = valid_filter($_POST['role'] ?? '', user_roles());
    $password            = $_POST['password'] ?? '';
    $passwordConfirm     = $_POST['password_confirm'] ?? '';

    // Plan only applies to members; force 'none' for other roles
    $values['plan'] = $values['role'] === 'member'
        ? valid_filter($_POST['plan'] ?? '', user_plans())
        : 'none';

    $trainerBio      = trim($_POST['bio'] ?? '');
    $specializations = array_values(array_filter(array_map('trim', (array)($_POST['specializations'] ?? []))));
    $certifications  = array_values(array_filter(array_map('trim', (array)($_POST['certifications']  ?? []))));

    if ($values['full_name'] === '') $errors[] = 'Full name is required.';
    if ($values['username']  === '') $errors[] = 'Username is required.';
    if ($values['email']     === '') $errors[] = 'Email is required.';
    elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if ($values['role']      === '') $errors[] = 'Invalid role.';
    if ($password === '') $errors[] = 'Password is required for new users.';
    elseif (strlen($password) < 8)   $errors[] = 'Password must be at least 8 characters.';
    elseif ($password !== $passwordConfirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        if (admin_username_exists($values['username'])) $errors[] = 'Username already in use.';
        if (admin_email_exists($values['email']))       $errors[] = 'Email already in use.';
    }

    if (empty($errors)) {
        $newId = admin_create_user(
            $values['full_name'], $values['username'], $values['email'],
            password_hash($password, PASSWORD_DEFAULT),
            $values['role'], $values['plan']
        );
        if ($values['role'] === 'trainer' && $newId > 0) {
            update_trainer_bio($newId, $trainerBio);
            set_trainer_attributes($newId, 'specialization', $specializations);
            set_trainer_attributes($newId, 'certification',  $certifications);
        }
        flash_set('success', 'User created successfully.');
        header('Location: /pages/admin/users/manage.php');
        exit;
    }
}

$pageTitle  = 'New User | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../../../includes/layout/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge">Admin</span>
    <h1>New <br/><span>User</span></h1>
    <div class="page-header-actions">
      <button type="submit" form="edit-form" class="btn btn-primary btn-sm">Create User</button>
      <a href="/pages/admin/users/manage.php" class="btn btn-outline btn-sm">Cancel</a>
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
    <form id="edit-form" method="post" action="">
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
        <div class="form-group<?= $values['role'] !== 'member' ? ' hidden' : '' ?>" id="plan-field">
          <label for="plan">Plan</label>
          <select id="plan" name="plan">
            <option value="none"    <?= $values['plan'] === 'none'    ? 'selected' : '' ?>>None</option>
            <option value="starter" <?= $values['plan'] === 'starter' ? 'selected' : '' ?>>Starter</option>
            <option value="pro"     <?= $values['plan'] === 'pro'     ? 'selected' : '' ?>>Pro</option>
            <option value="elite"   <?= $values['plan'] === 'elite'   ? 'selected' : '' ?>>Elite</option>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password"
                 required minlength="8" placeholder="Min. 8 characters">
        </div>
        <div class="form-group" id="password-confirm-field">
          <label for="password_confirm">Confirm Password</label>
          <input type="password" id="password_confirm" name="password_confirm"
                 required minlength="8" placeholder="Repeat password">
        </div>
      </div>

      <div id="trainer-fields"<?= $values['role'] !== 'trainer' ? ' class="hidden"' : '' ?>>
        <hr class="divider">
        <p class="section-label">Trainer Profile</p>

        <div class="form-group">
          <label for="bio">Bio</label>
          <textarea id="bio" name="bio" rows="4"><?= e($trainerBio) ?></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Specializations</label>
            <div class="repeatable-list" id="specs-list">
              <?php foreach ($specializations as $spec): ?>
                <div class="repeatable-row">
                  <input type="text" name="specializations[]" value="<?= e($spec) ?>">
                  <button type="button" class="btn btn-outline btn-sm repeatable-remove">&times;</button>
                </div>
              <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline btn-sm repeatable-add mt-xs"
                    data-target="specs-list" data-name="specializations[]">+ Add specialization</button>
          </div>
          <div class="form-group">
            <label>Certifications</label>
            <div class="repeatable-list" id="certs-list">
              <?php foreach ($certifications as $cert): ?>
                <div class="repeatable-row">
                  <input type="text" name="certifications[]" value="<?= e($cert) ?>">
                  <button type="button" class="btn btn-outline btn-sm repeatable-remove">&times;</button>
                </div>
              <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline btn-sm repeatable-add mt-xs"
                    data-target="certs-list" data-name="certifications[]">+ Add certification</button>
          </div>
        </div>
      </div>

    </form>
  </div>
</main>

<script>
(function () {
    const roleSelect    = document.getElementById('role');
    const planField     = document.getElementById('plan-field');
    const trainerFields = document.getElementById('trainer-fields');

    function syncFields() {
        const role = roleSelect.value;
        planField.classList.toggle('hidden', role !== 'member');
        trainerFields.classList.toggle('hidden', role !== 'trainer');
    }
    roleSelect.addEventListener('change', syncFields);

    document.querySelectorAll('.repeatable-list').forEach(list => {
        list.addEventListener('click', e => {
            const removeBtn = e.target.closest('.repeatable-remove');
            if (removeBtn) removeBtn.closest('.repeatable-row').remove();
        });
    });

    document.querySelectorAll('.repeatable-add').forEach(btn => {
        btn.addEventListener('click', () => {
            const list = document.getElementById(btn.dataset.target);
            const row  = document.createElement('div');
            row.className = 'repeatable-row';
            row.innerHTML =
                `<input type="text" name="${btn.dataset.name}" value="">` +
                `<button type="button" class="btn btn-outline btn-sm repeatable-remove">&times;</button>`;
            list.appendChild(row);
            row.querySelector('input').focus();
        });
    });
}());
</script>

<?php require __DIR__ . '/../../../includes/layout/footer.php'; ?>
