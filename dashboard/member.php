<?php
// dashboard/member.php — Member dashboard view

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/../includes/components.php';

require_role('member', '/dashboard.php');

$user = current_user();
$plan = $user['plan'] ?? 'none';
$tiers = ['none' => 0, 'starter' => 1, 'pro' => 2, 'elite' => 3];
$tier  = $tiers[$plan] ?? 0;

$planLabels = ['none' => 'No Plan', 'starter' => 'Starter', 'pro' => 'Pro Member', 'elite' => 'Elite Club'];

$enrollments  = $tier >= 1 ? get_member_schedule((int)$user['id']) : [];
$enrollCounts = $tier >= 1 ? get_enrollment_counts() : [];

$enrolledCount = count(array_filter($enrollments, fn($e) => $e['enroll_status'] === 'enrolled'));
$waitlistCount = count(array_filter($enrollments, fn($e) => $e['enroll_status'] === 'waitlist'));

$pageTitle  = 'Dashboard | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge"><?= e($planLabels[$plan]) ?></span>
    <h1>Welcome,<br /><span><?= e($user['full_name']) ?></span></h1>
  </header>

  <div class="mt-l">
    <dl class="stats-bar" aria-label="Membership overview">
      <div class="stat-item">
        <dt class="stat-label">Enrolled</dt>
        <dd class="stat-number"><?= $enrolledCount ?></dd>
      </div>
      <div class="stat-divider" aria-hidden="true"></div>
      <div class="stat-item">
        <dt class="stat-label">Waitlisted</dt>
        <dd class="stat-number stat-number--warning"><?= $waitlistCount ?></dd>
      </div>
    </dl>
  </div>

  <div class="mt-l">
    <ul class="grid" role="list">

      <li>
        <article class="card card-centered">
          <h2 class="card-title">My Schedule</h2>
          <p class="card-body">Your enrolled classes and upcoming sessions.</p>
          <?php if ($tier >= 1): ?>
            <a href="#schedule" class="btn btn-primary btn-full mt-s">View Schedule</a>
          <?php else: ?>
            <a href="/payment.php" class="btn btn-outline btn-full mt-s">Requires Starter</a>
          <?php endif; ?>
        </article>
      </li>

      <li>
        <article class="card card-centered">
          <h2 class="card-title">Physical Assessments</h2>
          <p class="card-body">Progress reports and evaluations from your trainer.</p>
          <?php if ($tier >= 2): ?>
            <button type="button" class="btn btn-outline btn-full mt-s" disabled>Not implemented</button>
          <?php else: ?>
            <a href="/payment.php?plan=pro" class="btn btn-outline btn-full mt-s">Requires Pro</a>
          <?php endif; ?>
        </article>
      </li>

      <li>
        <article class="card card-centered">
          <h2 class="card-title">Private Sessions</h2>
          <p class="card-body">Book one-on-one coaching with a personal trainer.</p>
          <?php if ($tier >= 3): ?>
            <button type="button" class="btn btn-outline btn-full mt-s" disabled>Not implemented</button>
          <?php else: ?>
            <a href="/payment.php?plan=elite" class="btn btn-outline btn-full mt-s">Requires Elite</a>
          <?php endif; ?>
        </article>
      </li>

    </ul>
  </div>

  <?php if ($tier >= 1): ?>
  <div id="schedule" class="mt-l" aria-labelledby="schedule-heading">
    <h2 id="schedule-heading" class="mt-m">Your Schedule</h2>

    <?php if (empty($enrollments)): ?>
      <p class="text-muted">
        You have no upcoming classes.
        <a href="/classes.php" class="text-primary">Browse the schedule</a>.
      </p>
    <?php else: ?>
      <ul class="grid" role="list">
        <?php foreach ($enrollments as $class):
          $enrolled = $enrollCounts[(int)$class['id']] ?? 0;
          $meta     = default_class_meta($class);
          $meta[]   = class_availability_meta($enrolled, (int)$class['capacity']);

          if ($class['enroll_status'] === 'waitlist') {
              $meta[] = waitlist_position_meta((int)($class['waitlist_position'] ?? 1));
          }

          $actionHtml = cancel_action_html((int)$class['id']);
        ?>
        <li>
          <?php render_class_card($class, [
              'status_label'      => enrollment_status_label($class['enroll_status']),
              'status_class'      => enrollment_status_class($class['enroll_status']),
              'meta'              => $meta,
              'show_description'  => true,
              'action_html'       => $actionHtml,
              'enrollment_status' => $class['enroll_status'],
          ]); ?>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
  <?php endif; ?>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
