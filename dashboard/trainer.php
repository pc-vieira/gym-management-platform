<?php
// dashboard/trainer.php — Trainer dashboard view

declare(strict_types=1);

require_once __DIR__ . '/../database/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';

$user = current_user();
$db   = getDB();

$stmt = $db->prepare(
    "SELECT c.*,
            (SELECT COUNT(*) FROM ClassEnrollments ce WHERE ce.class_id = c.id AND ce.status = 'enrolled') AS enrolled_count,
            (SELECT COUNT(*) FROM ClassEnrollments ce WHERE ce.class_id = c.id AND ce.status = 'waitlist') AS waitlist_count
     FROM Classes c
     WHERE c.trainer_id = :trainer_id AND c.is_active = 1
     ORDER BY c.day_of_week, c.start_time"
);
$stmt->execute([':trainer_id' => $user['id']]);
$classes = $stmt->fetchAll();

$dayLabels = [
    'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday',
    'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday',
];

$pageTitle  = 'Trainer Dashboard | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main class="container" style="padding-top: var(--space-xl); min-height: 70vh;">
  <header class="page-header">
    <span class="badge">Instructor Portal</span>
    <h1>Welcome, <br/><span><?= e($user['full_name']) ?></span></h1>
  </header>

  <section aria-labelledby="schedule-heading" style="margin-top: var(--space-l);">
    <h2 id="schedule-heading" style="font-size: 1.5rem; margin-bottom: var(--space-m);">
      Your Assigned Classes
    </h2>

    <?php if (empty($classes)): ?>
      <p style="color: var(--text-muted);">You have no classes assigned yet.</p>
    <?php else: ?>
      <ul class="grid" role="list">
        <?php foreach ($classes as $class): ?>
        <li>
          <article class="card">
            <div class="card-header">
              <div>
                <span class="badge"><?= e(ucfirst($class['category'])) ?></span>
                <h3 class="card-title"><?= e($class['name']) ?></h3>
              </div>
            </div>

            <dl class="class-meta">
              <div class="meta-item">
                <dt class="sr-only">Level</dt>
                <dd>Level: <strong><?= e(ucfirst($class['level'])) ?></strong></dd>
              </div>
              <div class="meta-item">
                <dt class="sr-only">Enrolled</dt>
                <dd>Enrolled: <strong><?= (int)$class['enrolled_count'] ?> / <?= (int)$class['capacity'] ?></strong></dd>
              </div>
              <?php if ((int)$class['waitlist_count'] > 0): ?>
              <div class="meta-item">
                <dt class="sr-only">Waitlist</dt>
                <dd style="color: #facc15;">Waitlist: <strong><?= (int)$class['waitlist_count'] ?></strong></dd>
              </div>
              <?php endif; ?>
            </dl>

            <footer class="card-footer">
              <div class="schedule-info">
                <span class="day-label"><?= e($dayLabels[$class['day_of_week']] ?? $class['day_of_week']) ?></span>
                <time datetime="<?= attr($class['start_time']) ?>"><?= e(date('g:i A', strtotime($class['start_time']))) ?></time>
              </div>
            </footer>
          </article>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
