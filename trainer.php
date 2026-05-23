<?php
// trainer.php — Public trainer profile

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/components.php';

$trainerId = positive_int_filter($_GET['id'] ?? 0);
$trainer   = $trainerId > 0 ? get_trainer_profile($trainerId) : null;
$specs     = $trainer ? get_trainer_attributes($trainerId, 'specialization') : [];
$certs     = $trainer ? get_trainer_attributes($trainerId, 'certification') : [];
$classes   = $trainer ? get_trainer_classes($trainerId) : [];
$pageTitle = $trainer ? $trainer['full_name'] . ' | LTW Gym' : 'Trainer | LTW Gym';
$activePage = 'classes';

$from      = ($_GET['from'] ?? '') === 'profile' ? 'profile' : 'classes';
$backUrl   = $from === 'profile' ? '/profile.php' : '/classes.php';
$backLabel = $from === 'profile' ? '← Profile' : '← Classes';

require_once __DIR__ . '/includes/header.php';
?>

<main class="standalone-page">
  <div class="profile-layout card">

    <a href="<?= attr($backUrl) ?>" class="btn btn-outline btn-sm btn-back"><?= e($backLabel) ?></a>

    <header class="standalone-card-header">
      <span class="badge">Trainer</span>
      <h1>Trainer<br><span>Profile</span></h1>
    </header>

    <?php if (!$trainer): ?>

      <div class="card-body">
        <p class="text-muted">
          Trainer not found. <a href="/classes.php" class="text-primary">Back to classes</a>.
        </p>
      </div>

    <?php else: ?>

      <section class="profile-top">

        <aside class="profile-sidebar">
          <div class="card-section">
            <div class="profile-photo-container">
              <div class="profile-photo profile-photo--lg">
                <?php if (!empty($trainer['profile_picture'])): ?>
                  <img src="<?= e($trainer['profile_picture']) ?>" alt="<?= attr($trainer['full_name']) ?>">
                <?php else: ?>
                  <span class="profile-photo-placeholder">
                    <?= e(strtoupper(substr($trainer['full_name'], 0, 1))) ?>
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <div class="input-group mt-m">
              <span class="label">Name</span>
              <p class="field-value"><?= e($trainer['full_name']) ?></p>
            </div>

            <div class="input-group mt-m">
              <span class="label">Username</span>
              <p class="field-value"><?= e($trainer['username']) ?></p>
            </div>

            <div class="input-group mt-s">
              <span class="label">Email</span>
              <p class="field-value"><?= e($trainer['email']) ?></p>
            </div>
          </div>
        </aside>

        <div class="profile-main">

          <section class="card-section">
            <header class="card-header">
              <h2 class="card-title">About</h2>
            </header>
            <div class="card-body">
              <p class="bio-text">
                <?= !empty($trainer['bio']) ? nl2br(e($trainer['bio'])) : '<span class="text-muted">No bio available.</span>' ?>
              </p>
            </div>
          </section>

          <div class="profile-attr-grid">

            <div class="card-section">
              <header class="card-header">
                <h2 class="card-title">Specializations</h2>
              </header>
              <div class="card-body">
                <?php if (empty($specs)): ?>
                  <p class="text-muted">Not specified.</p>
                <?php else: ?>
                  <div class="tag-list">
                    <?php foreach ($specs as $spec): ?>
                      <span class="badge"><?= e($spec) ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <div class="card-section">
              <header class="card-header">
                <h2 class="card-title">Certifications</h2>
              </header>
              <div class="card-body">
                <?php if (empty($certs)): ?>
                  <p class="text-muted">Not specified.</p>
                <?php else: ?>
                  <div class="tag-list">
                    <?php foreach ($certs as $cert): ?>
                      <span class="badge"><?= e($cert) ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

          </div>

        </div>

      </section>

      <section class="card-section mt-l">
        <header class="card-header">
          <h2 class="card-title">Weekly Schedule</h2>
        </header>

        <?php if (empty($classes)): ?>
          <p class="text-muted">This trainer has no active classes right now.</p>
        <?php else: ?>
          <?php render_weekly_schedule($classes, [
            'link_resolver' => fn(array $class): string => '/classes.php?trainer=' . (int)$trainer['id'],
          ]); ?>
        <?php endif; ?>
      </section>

    <?php endif; ?>

  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>