<?php
// dashboard/member.php — Member dashboard view

declare(strict_types=1);

require_once __DIR__ . '/../database/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';

$user = current_user();
$db   = getDB();

$stmt = $db->prepare(
    "SELECT c.*, ce.status AS enroll_status, u.full_name AS trainer_name
     FROM ClassEnrollments ce
     JOIN Classes c ON ce.class_id = c.id
     LEFT JOIN Users u ON c.trainer_id = u.id
     WHERE ce.member_id = :member_id AND c.is_active = 1
     ORDER BY c.day_of_week, c.start_time"
);
$stmt->execute([':member_id' => $user['id']]);
$enrollments = $stmt->fetchAll();

$dayLabels = [
    'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday',
    'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday',
];

$pageTitle  = 'Dashboard | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main class="container" style="padding-top: var(--space-xl); min-height: 70vh;">
  <header class="page-header">
    <span class="badge">Dashboard</span>
    <h1>Welcome, <br/><span><?= e($user['full_name']) ?></span></h1>
  </header>

  <section aria-labelledby="enrolled-heading" style="margin-top: var(--space-l);">
    <h2 id="enrolled-heading" style="font-size: 1.5rem; margin-bottom: var(--space-m);">
      Your Schedule
    </h2>

    <?php if (empty($enrollments)): ?>
      <p style="color: var(--text-muted);">
        You have no upcoming classes.
        <a href="/classes.php" style="color: var(--primary);">Browse the schedule</a>.
      </p>
    <?php else: ?>
      <ul class="grid" role="list">
        <?php foreach ($enrollments as $class): ?>
        <li>
          <article class="card">
            <div class="card-header">
              <div>
                <span class="badge"><?= e(ucfirst($class['category'])) ?></span>
                <h3 class="card-title"><?= e($class['name']) ?></h3>
              </div>
              <span class="status-badge <?= $class['enroll_status'] === 'waitlist' ? 'status-in-use' : 'status-available' ?>">
                <?= $class['enroll_status'] === 'waitlist' ? 'Waitlisted' : 'Enrolled' ?>
              </span>
            </div>

            <dl class="class-meta">
              <div class="meta-item">
                <dt class="sr-only">Trainer</dt>
                <dd>Trainer: <strong><?= e($class['trainer_name'] ?? 'TBA') ?></strong></dd>
              </div>
              <div class="meta-item">
                <dt class="sr-only">Level</dt>
                <dd>Level: <strong><?= e(ucfirst($class['level'])) ?></strong></dd>
              </div>
            </dl>

            <footer class="card-footer">
              <div class="schedule-info">
                <span class="day-label"><?= e($dayLabels[$class['day_of_week']] ?? $class['day_of_week']) ?></span>
                <time datetime="<?= attr($class['start_time']) ?>"><?= e(date('g:i A', strtotime($class['start_time']))) ?></time>
              </div>
              <form action="/actions/cancel_enrollment.php" method="POST" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="class_id" value="<?= (int)$class['id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm">Cancel</button>
              </form>
            </footer>
          </article>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
