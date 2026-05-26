<?php
// user.php — Public user profile (all roles); admin edit mode via ?edit

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';
require_once __DIR__ . '/../../includes/data.php';
require_once __DIR__ . '/../../includes/components.php';

$userId      = positive_int_filter($_GET['id'] ?? 0);
$currentUser = current_user();
$isAdmin     = $currentUser && $currentUser['role'] === 'admin';
$isEditMode  = $isAdmin && isset($_GET['edit']);

if ($userId <= 0) {
    flash_set('error', 'User not found.');
    redirect('/pages/classes/list.php');
}

// Admins get full record (email, plan, is_active, bio, created_at, profile_picture)
$profile = $isAdmin ? admin_get_user($userId) : get_user_public_profile($userId);

if (!$profile) {
    flash_set('error', 'User not found.');
    redirect('/pages/classes/list.php');
}

$isTrainerProfile = $profile['role'] === 'trainer';

$specs   = [];
$certs   = [];
$classes = [];

$weekOffset  = max(-52, min(52, (int)($_GET['week'] ?? 0)));
$baseMonday  = strtotime('monday this week');
$startOfWeek = date('Y-m-d', $baseMonday + $weekOffset * 604800);
$endOfWeek   = date('Y-m-d', $baseMonday + $weekOffset * 604800 + 6 * 86400);

if ($isTrainerProfile) {
    $specs = get_trainer_attributes($userId, 'specialization');
    $certs = get_trainer_attributes($userId, 'certification');
    if (!$isEditMode) {
        $classes = get_trainer_classes($userId);
        foreach (get_trainer_private_bookings($userId) as $b) {
            if ($b['status'] === 'cancelled') continue;
            if ($b['booking_date'] < $startOfWeek || $b['booking_date'] > $endOfWeek) continue;
            $classes[] = [
                'id'          => 0,
                'name'        => 'Private Session',
                'day_of_week' => strtolower(date('D', strtotime($b['booking_date']))),
                'start_time'  => $b['booking_time'],
                'duration_min'=> 60,
                'category'    => 'Private',
                'level'       => 'Session',
                'is_private'  => true,
            ];
        }
    }
}

$from = safe_back_url(trim($_GET['from'] ?? ''), '/pages/classes/list.php');

$pageTitle  = e($profile['full_name']) . ' | LTW Gym';
$activePage = 'classes';

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="standalone-page">
  <div class="profile-layout card">

    <a href="<?= attr($from) ?>" class="btn btn-outline btn-sm btn-back">← Back</a>

    <header class="standalone-card-header">
      <div>
        <span class="badge"><?= e(ucfirst($profile['role'])) ?></span>
        <h1><?= e($profile['full_name']) ?><br><span><?= $isEditMode ? 'Edit Profile' : 'Profile' ?></span></h1>
      </div>
      <?php if ($isAdmin && !$isEditMode): ?>
        <div class="page-header-actions">
          <a href="/pages/users/public.php?id=<?= $userId ?>&edit=1&from=<?= rawurlencode($from) ?>" class="btn btn-outline btn-sm">Edit Profile</a>
        </div>
      <?php elseif ($isEditMode): ?>
        <div class="page-header-actions">
          <button type="submit" form="edit-form" class="btn btn-primary btn-sm">Save Changes</button>
          <a href="/pages/users/public.php?id=<?= $userId ?>&from=<?= rawurlencode($from) ?>" class="btn btn-outline btn-sm">Cancel</a>
        </div>
      <?php endif; ?>
    </header>

    <?php if ($isEditMode): ?>
    <!-- ─── Edit Mode ──────────────────────────────────────────── -->
    <form id="edit-form" method="POST" action="/actions/users/edit.php" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="user_id" value="<?= $userId ?>">

      <section class="profile-top">

        <aside class="profile-sidebar">
          <div class="card-section">

            <div class="profile-photo-container">
              <div class="profile-photo profile-photo--lg">
                <?php if (!empty($profile['profile_picture'])): ?>
                  <img src="<?= attr($profile['profile_picture']) ?>" alt="">
                <?php else: ?>
                  <span class="profile-photo-placeholder">
                    <?= e(strtoupper(substr($profile['full_name'], 0, 1))) ?>
                  </span>
                <?php endif; ?>
              </div>
              <?php if (!empty($profile['profile_picture'])): ?>
                <label class="checkbox-label mt-xs">
                  <input type="checkbox" name="remove_photo" value="1">
                  <span class="text-muted">Remove photo</span>
                </label>
              <?php endif; ?>
            </div>

            <div class="input-group mt-m">
              <label for="full_name" class="label">Full Name</label>
              <input type="text" id="full_name" name="full_name" class="input"
                     value="<?= e($profile['full_name']) ?>" required>
            </div>

            <div class="input-group mt-s">
              <label for="username" class="label">Username</label>
              <input type="text" id="username" name="username" class="input"
                     value="<?= e($profile['username']) ?>" required>
            </div>

            <div class="input-group mt-s">
              <label for="email" class="label">Email</label>
              <input type="email" id="email" name="email" class="input"
                     value="<?= e($profile['email']) ?>" required>
            </div>

            <div class="input-group mt-m">
              <label for="role" class="label">Role</label>
              <select id="edit-role" name="role" class="input">
                <option value="member"  <?= $profile['role'] === 'member'  ? 'selected' : '' ?>>Member</option>
                <option value="trainer" <?= $profile['role'] === 'trainer' ? 'selected' : '' ?>>Trainer</option>
                <option value="admin"   <?= $profile['role'] === 'admin'   ? 'selected' : '' ?>>Admin</option>
              </select>
            </div>

            <div class="input-group mt-s<?= $profile['role'] !== 'member' ? ' hidden' : '' ?>" id="plan-field">
              <label for="plan" class="label">Plan</label>
              <select id="plan" name="plan" class="input">
                <option value="none"    <?= ($profile['plan'] ?? 'none') === 'none'    ? 'selected' : '' ?>>None</option>
                <option value="starter" <?= ($profile['plan'] ?? 'none') === 'starter' ? 'selected' : '' ?>>Starter</option>
                <option value="pro"     <?= ($profile['plan'] ?? 'none') === 'pro'     ? 'selected' : '' ?>>Pro</option>
                <option value="elite"   <?= ($profile['plan'] ?? 'none') === 'elite'   ? 'selected' : '' ?>>Elite</option>
              </select>
            </div>

            <div class="input-group mt-s">
              <span class="label">Account Status</span>
              <label class="checkbox-label">
                <input type="checkbox" name="is_active" value="1"
                       <?= ($profile['is_active'] ?? 1) ? 'checked' : '' ?>>
                Active <span class="text-muted">(inactive users cannot log in)</span>
              </label>
            </div>

            <div class="input-group mt-m">
              <label for="new_password" class="label">
                New Password <span class="text-muted">(optional)</span>
              </label>
              <input type="password" id="new_password" name="password" class="input"
                     minlength="8" placeholder="Leave blank to keep current">
            </div>

            <div class="input-group mt-s hidden" id="password-confirm-wrap">
              <label for="confirm_password" class="label">Confirm Password</label>
              <input type="password" id="confirm_password" name="password_confirm" class="input" minlength="8">
            </div>

          </div>
        </aside>

        <div class="profile-main<?= $profile['role'] !== 'trainer' ? ' hidden' : '' ?>" id="trainer-fields">

          <section class="card-section">
            <header class="card-header">
              <h2 class="card-title">About</h2>
            </header>
            <div class="card-body">
              <textarea name="bio" class="input textarea" rows="6"
                        placeholder="Trainer bio..."><?= e($profile['bio'] ?? '') ?></textarea>
            </div>
          </section>

          <div class="profile-attr-grid">

            <section class="card-section">
              <header class="card-header">
                <h2 class="card-title">Specializations</h2>
              </header>
              <div class="card-body">
                <div class="repeatable-list" id="specs-list">
                  <?php foreach ($specs as $spec): ?>
                    <div class="repeatable-row">
                      <input type="text" name="specializations[]" class="input" value="<?= e($spec) ?>">
                      <button type="button" class="btn btn-outline btn-sm repeatable-remove">&times;</button>
                    </div>
                  <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-outline btn-sm repeatable-add mt-xs"
                        data-target="specs-list" data-name="specializations[]">+ Add specialization</button>
              </div>
            </section>

            <section class="card-section">
              <header class="card-header">
                <h2 class="card-title">Certifications</h2>
              </header>
              <div class="card-body">
                <div class="repeatable-list" id="certs-list">
                  <?php foreach ($certs as $cert): ?>
                    <div class="repeatable-row">
                      <input type="text" name="certifications[]" class="input" value="<?= e($cert) ?>">
                      <button type="button" class="btn btn-outline btn-sm repeatable-remove">&times;</button>
                    </div>
                  <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-outline btn-sm repeatable-add mt-xs"
                        data-target="certs-list" data-name="certifications[]">+ Add certification</button>
              </div>
            </section>

          </div>

        </div>

      </section>

    </form>

    <script>
    (function () {
        const roleSelect    = document.getElementById('edit-role');
        const planField     = document.getElementById('plan-field');
        const trainerFields = document.getElementById('trainer-fields');
        const passwordInput = document.getElementById('new_password');
        const confirmWrap   = document.getElementById('password-confirm-wrap');
        const confirmInput  = document.getElementById('confirm_password');

        function syncRole() {
            const role = roleSelect.value;
            planField.classList.toggle('hidden', role !== 'member');
            trainerFields.classList.toggle('hidden', role !== 'trainer');
        }
        roleSelect.addEventListener('change', syncRole);

        function syncPassword() {
            const filled = passwordInput.value !== '';
            confirmWrap.classList.toggle('hidden', !filled);
            confirmInput.required = filled;
            if (!filled) confirmInput.value = '';
        }
        passwordInput.addEventListener('input', syncPassword);

        document.querySelectorAll('.repeatable-list').forEach(function (list) {
            list.addEventListener('click', function (e) {
                const btn = e.target.closest('.repeatable-remove');
                if (btn) btn.closest('.repeatable-row').remove();
            });
        });

        document.querySelectorAll('.repeatable-add').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const list = document.getElementById(btn.dataset.target);
                const row  = document.createElement('div');
                row.className = 'repeatable-row';
                row.innerHTML =
                    '<input type="text" name="' + btn.dataset.name + '" class="input" value="">' +
                    '<button type="button" class="btn btn-outline btn-sm repeatable-remove">&times;</button>';
                list.appendChild(row);
                row.querySelector('input').focus();
            });
        });
    }());
    </script>

    <?php else: ?>
    <!-- ─── View Mode ──────────────────────────────────────────── -->
    <section class="profile-top">

      <aside class="profile-sidebar">
        <div class="card-section">
          <div class="profile-photo-container">
            <div class="profile-photo profile-photo--lg">
              <?php if (!empty($profile['profile_picture'])): ?>
                <img src="<?= attr($profile['profile_picture']) ?>" alt="<?= attr($profile['full_name']) ?>">
              <?php else: ?>
                <span class="profile-photo-placeholder">
                  <?= e(strtoupper(substr($profile['full_name'], 0, 1))) ?>
                </span>
              <?php endif; ?>
            </div>
          </div>

          <dl class="profile-details mt-m">
            <div class="input-group">
              <dt class="label">Name</dt>
              <dd class="field-value"><?= e($profile['full_name']) ?></dd>
            </div>

            <div class="input-group mt-s">
              <dt class="label">Username</dt>
              <dd class="field-value">@<?= e($profile['username']) ?></dd>
            </div>

            <?php if ($isAdmin): ?>
            <div class="input-group mt-s">
              <dt class="label">Email</dt>
              <dd class="field-value"><?= e($profile['email']) ?></dd>
            </div>
            <div class="input-group mt-s">
              <dt class="label">Plan</dt>
              <dd class="field-value"><?= e(ucfirst($profile['plan'] ?? 'none')) ?></dd>
            </div>
            <div class="input-group mt-s">
              <dt class="label">Status</dt>
              <dd class="field-value">
                <?php if ($profile['is_active']): ?>
                  <span class="status-dot status-dot--available">Active</span>
                <?php else: ?>
                  <span class="status-dot status-dot--maintenance">Inactive</span>
                <?php endif; ?>
              </dd>
            </div>
            <?php endif; ?>

            <div class="input-group mt-s">
              <dt class="label">Member since</dt>
              <dd class="field-value"><?= e(date('d M Y', strtotime($profile['created_at']))) ?></dd>
            </div>
          </dl>
        </div>
      </aside>

      <?php if ($isTrainerProfile): ?>
      <div class="profile-main">

        <section class="card-section">
          <header class="card-header">
            <h2 class="card-title">About</h2>
          </header>
          <div class="card-body">
            <p class="bio-text">
              <?= !empty($profile['bio']) ? nl2br(e($profile['bio'])) : '<span class="text-muted">No bio available.</span>' ?>
            </p>
          </div>
        </section>

        <div class="profile-attr-grid">

          <section class="card-section">
            <header class="card-header">
              <h2 class="card-title">Specializations</h2>
            </header>
            <div class="card-body">
              <?php if (empty($specs)): ?>
                <p class="text-muted">Not specified.</p>
              <?php else: ?>
                <ul class="tag-list" role="list">
                  <?php foreach ($specs as $spec): ?>
                    <li><span class="badge"><?= e($spec) ?></span></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </section>

          <section class="card-section">
            <header class="card-header">
              <h2 class="card-title">Certifications</h2>
            </header>
            <div class="card-body">
              <?php if (empty($certs)): ?>
                <p class="text-muted">Not specified.</p>
              <?php else: ?>
                <ul class="tag-list" role="list">
                  <?php foreach ($certs as $cert): ?>
                    <li><span class="badge"><?= e($cert) ?></span></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </section>

        </div>

      </div>
      <?php endif; ?>

    </section>

    <?php if ($isTrainerProfile): ?>
    <section class="card-section mt-l" id="schedule">
      <header class="card-header">
        <h2 class="card-title">Weekly Schedule</h2>
        <div class="week-nav" data-week="<?= $weekOffset ?>" data-trainer-id="<?= $userId ?>">
          <a href="?id=<?= $userId ?>&week=<?= $weekOffset - 1 ?>&from=<?= rawurlencode($from) ?>#schedule" class="btn btn-outline btn-sm" data-delta="-1">← Prev</a>
          <span class="week-nav-label">
            <?php if ($weekOffset === 0): ?>This week · <?php elseif ($weekOffset === 1): ?>Next week · <?php elseif ($weekOffset === -1): ?>Last week · <?php endif; ?>
            <?= date('d M', strtotime($startOfWeek)) ?> – <?= date('d M', strtotime($endOfWeek)) ?>
          </span>
          <a href="?id=<?= $userId ?>&week=<?= $weekOffset + 1 ?>&from=<?= rawurlencode($from) ?>#schedule" class="btn btn-outline btn-sm" data-delta="1">Next →</a>
        </div>
      </header>

      <div id="schedule-region">
      <?php if (empty($classes)): ?>
        <p class="card-body text-muted">No sessions this week.</p>
      <?php else: ?>
        <?php render_weekly_schedule($classes, [
          'link_resolver' => fn(array $class): string => !empty($class['is_private'])
            ? '#'
            : '/pages/classes/detail.php?id=' . (int)$class['id'] . '&from=' . rawurlencode('/pages/users/public.php?id=' . $userId),
        ]); ?>
      <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php endif; ?>

  </div>
</main>

<?php if ($isTrainerProfile && !$isEditMode): ?>
<script src="/js/schedule.js"></script>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>
