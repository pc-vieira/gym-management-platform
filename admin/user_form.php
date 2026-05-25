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
    'username'  => $user['username']  ?? '',
    'email'     => $user['email']     ?? '',
    'role'      => $user['role']      ?? 'member',
    'plan'      => $user['plan']      ?? 'none',
    'is_active' => $user['is_active'] ?? 1,
];

// Trainer-specific fields — load from DB when editing a trainer
$trainerBio      = $user['bio'] ?? '';
$specializations = ($isEdit && ($user['role'] ?? '') === 'trainer')
    ? get_trainer_attributes($editId, 'specialization') : [];
$certifications  = ($isEdit && ($user['role'] ?? '') === 'trainer')
    ? get_trainer_attributes($editId, 'certification')  : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $values['full_name'] = trim($_POST['full_name'] ?? '');
    $values['username']  = trim($_POST['username']  ?? '');
    $values['email']     = trim($_POST['email']     ?? '');
    $values['role']      = valid_filter($_POST['role'] ?? '', ['member', 'trainer', 'admin']);
    $values['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $password            = $_POST['password'] ?? '';
    $passwordConfirm     = $_POST['password_confirm'] ?? '';

    // Plan only applies to members; force 'none' for other roles
    if ($values['role'] === 'member') {
        $values['plan'] = valid_filter($_POST['plan'] ?? '', ['none', 'starter', 'pro', 'elite']);
    } else {
        $values['plan'] = 'none';
    }

    // Trainer-specific POST values (preserved on form re-display)
    $trainerBio      = trim($_POST['bio'] ?? '');
    $specializations = array_values(array_filter(array_map('trim', (array)($_POST['specializations'] ?? []))));
    $certifications  = array_values(array_filter(array_map('trim', (array)($_POST['certifications']  ?? []))));

    if ($values['full_name'] === '') $errors[] = 'Full name is required.';
    if ($values['username']  === '') $errors[] = 'Username is required.';
    if ($values['email']     === '') $errors[] = 'Email is required.';
    elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if ($values['role']      === '') $errors[] = 'Invalid role.';
    if (!$isEdit && $password === '') $errors[] = 'Password is required for new users.';
    if ($password !== '' && strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== '' && $password !== $passwordConfirm)       $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        if ($isEdit) {
            if (admin_username_taken_by_other($editId, $values['username'])) $errors[] = 'Username already in use.';
            if (admin_email_taken_by_other($editId, $values['email']))       $errors[] = 'Email already in use.';

            $currentUser = current_user();
            if ($currentUser && (int)$currentUser['id'] === $editId && $values['role'] !== 'admin') {
                $errors[] = 'You cannot remove your own admin role.';
            } elseif ($user['role'] === 'admin' && $values['role'] !== 'admin' && admin_count_admins() <= 1) {
                $errors[] = 'Cannot demote the last admin account.';
            }
        } else {
            if (admin_username_exists($values['username'])) $errors[] = 'Username already in use.';
            if (admin_email_exists($values['email']))       $errors[] = 'Email already in use.';
        }
    }

    if (empty($errors)) {
        if ($isEdit) {
            admin_update_user(
                $editId,
                $values['full_name'], $values['username'], $values['email'],
                $values['role'], $values['plan'], $values['is_active']
            );
            if ($password !== '') {
                update_user_password($editId, password_hash($password, PASSWORD_DEFAULT));
            }
            if ($values['role'] === 'trainer') {
                update_trainer_bio($editId, $trainerBio);
                set_trainer_attributes($editId, 'specialization', $specializations);
                set_trainer_attributes($editId, 'certification',  $certifications);
            }
            flash_set('success', 'User updated successfully.');
        } else {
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
        <div class="form-group" id="plan-field"
             <?= $values['role'] !== 'member' ? 'style="display:none"' : '' ?>>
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
          <label for="password"><?= $isEdit ? 'New Password (leave blank to keep current)' : 'Password' ?></label>
          <input type="password" id="password" name="password"
                 <?= $isEdit ? '' : 'required' ?> minlength="8"
                 placeholder="<?= $isEdit ? 'Leave blank to keep current' : 'Min. 8 characters' ?>">
        </div>
        <div class="form-group" id="password-confirm-field">
          <label for="password_confirm">Confirm Password</label>
          <input type="password" id="password_confirm" name="password_confirm"
                 <?= $isEdit ? '' : 'required' ?> minlength="8"
                 placeholder="Repeat password">
        </div>
      </div>

      <?php if ($isEdit): ?>
      <div class="form-group form-checkbox">
        <label>
          <input type="checkbox" name="is_active" value="1"
                 <?= $values['is_active'] ? 'checked' : '' ?>>
          Active account
          <small style="font-weight:400;text-transform:none;letter-spacing:0;margin-left:.4rem;color:var(--text-muted)">
            (inactive users cannot log in)
          </small>
        </label>
      </div>
      <?php endif; ?>

      <div id="trainer-fields" <?= $values['role'] !== 'trainer' ? 'style="display:none"' : '' ?>>
        <hr style="border-color:var(--border);margin:var(--space-m) 0">
        <p style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:var(--space-m)">Trainer Profile</p>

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

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">
          <?= $isEdit ? 'Save Changes' : 'Create User' ?>
        </button>
        <a href="/admin/users.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</main>

<script>
(function () {
    const roleSelect    = document.getElementById('role');
    const planField     = document.getElementById('plan-field');
    const trainerFields = document.getElementById('trainer-fields');

    const passwordInput  = document.getElementById('password');
    const confirmField   = document.getElementById('password-confirm-field');
    const confirmInput   = document.getElementById('password_confirm');

    <?php if ($isEdit): ?>
    function syncConfirm() {
        const filled = passwordInput.value !== '';
        confirmField.style.display = filled ? '' : 'none';
        confirmInput.required      = filled;
        if (!filled) confirmInput.value = '';
    }
    passwordInput.addEventListener('input', syncConfirm);
    syncConfirm();
    <?php endif; ?>

    function syncFields() {
        const role = roleSelect.value;
        planField.style.display     = role === 'member'  ? '' : 'none';
        trainerFields.style.display = role === 'trainer' ? '' : 'none';
    }
    roleSelect.addEventListener('change', syncFields);

    // Repeatable lists (specializations / certifications)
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

<?php require __DIR__ . '/../includes/footer.php'; ?>
