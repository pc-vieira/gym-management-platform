<?php
// dashboard/member.php — Member dashboard view

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';
require_once __DIR__ . '/../../includes/data.php';
require_once __DIR__ . '/../../includes/components.php';

require_role('member', '/pages/dashboard/');

$user = current_user();
$plan = $user['plan'] ?? 'none';
$tiers = ['none' => 0, 'starter' => 1, 'pro' => 2, 'elite' => 3];
$tier  = $tiers[$plan] ?? 0;

$planLabels = ['none' => 'No Plan', 'starter' => 'Starter', 'pro' => 'Pro Member', 'elite' => 'Elite Club'];

$weekOffset  = max(-52, min(52, (int)($_GET['week'] ?? 0)));
$baseMonday  = strtotime('monday this week');
$startOfWeek = date('Y-m-d', $baseMonday + $weekOffset * 604800);
$endOfWeek   = date('Y-m-d', $baseMonday + $weekOffset * 604800 + 6 * 86400);

$enrollments  = $tier >= 1 ? get_member_schedule((int)$user['id']) : [];

if ($tier >= 3) {
    $privateBookings = get_member_private_bookings((int)$user['id']);

    foreach ($privateBookings as $b) {
        if ($b['status'] === 'cancelled') {
            continue;
        }
        if ($b['booking_date'] >= $startOfWeek && $b['booking_date'] <= $endOfWeek) {
            $dayOfWeek = strtolower(date('D', strtotime($b['booking_date'])));
            $enrollments[] = [
                'id' => 0,
                'name' => '1-on-1: ' . $b['trainer_name'],
                'day_of_week' => $dayOfWeek,
                'start_time' => $b['booking_time'],
                'duration_min' => 60,
                'category' => 'Private',
                'level' => 'Session',
                'enroll_status' => $b['status'],
                'is_private' => true,
            ];
        }
    }
}

if (!empty($enrollments)) {
    $daysOrder = ['mon' => 0, 'tue' => 1, 'wed' => 2, 'thu' => 3, 'fri' => 4, 'sat' => 5, 'sun' => 6];
    usort($enrollments, function($a, $b) use ($daysOrder) {
        $orderA = $daysOrder[$a['day_of_week']] ?? 9;
        $orderB = $daysOrder[$b['day_of_week']] ?? 9;
        if ($orderA !== $orderB) {
            return $orderA <=> $orderB;
        }
        return strcmp($a['start_time'], $b['start_time']);
    });
}

$enrolledCount = count(array_filter($enrollments, fn($e) => $e['enroll_status'] === 'enrolled' || $e['enroll_status'] === 'confirmed'));
$waitlistCount = count(array_filter($enrollments, fn($e) => $e['enroll_status'] === 'waitlist' || $e['enroll_status'] === 'pending'));

$pageTitle  = 'Dashboard | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge"><?= e($planLabels[$plan]) ?></span>
    <h1>Welcome,<br /><span><?= e($user['full_name']) ?></span></h1>
  </header>

  <dl class="stats-bar mt-l" aria-label="Membership overview">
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

  <ul class="grid mt-l" role="list">

      <li>
        <article class="card card-centered">
          <header class="card-header">
            <h2 class="card-title">My Schedule</h2>
          </header>
          <p class="card-body">Your enrolled classes and upcoming sessions.</p>
          <?php if ($tier >= 1): ?>
            <a href="#schedule" class="btn btn-primary btn-full mt-s">View Schedule</a>
          <?php else: ?>
            <a href="/pages/payment/" class="btn btn-outline btn-full mt-s">Requires Starter</a>
          <?php endif; ?>
        </article>
      </li>

      <li>
        <article class="card card-centered">
          <header class="card-header">
            <h2 class="card-title">Physical Assessments</h2>
          </header>
          <p class="card-body">Progress reports and evaluations from your trainer.</p>
          <?php if ($tier >= 2): ?>
            <a href="/pages/assessments/list.php" class="btn btn-primary btn-full mt-s">View Assessments</a>
          <?php else: ?>
            <a href="/pages/payment/?plan=pro" class="btn btn-outline btn-full mt-s">Requires Pro</a>
          <?php endif; ?>
        </article>
      </li>

      <li>
        <article class="card card-centered">
          <header class="card-header">
            <h2 class="card-title">Private Sessions</h2>
          </header>
          <p class="card-body">Book one-on-one coaching with a personal trainer.</p>
          <?php if ($tier >= 3): ?>
            <a href="/pages/sessions/list.php" class="btn btn-primary btn-full mt-s">Book Private</a>
          <?php else: ?>
            <a href="/pages/payment/?plan=elite" class="btn btn-outline btn-full mt-s">Requires Elite</a>
          <?php endif; ?>
        </article>
      </li>


  </ul>

  <?php if ($tier >= 1): ?>
  <section id="schedule" aria-labelledby="schedule-heading">
    <div class="section-header mt-m">
      <h2 id="schedule-heading">Your Schedule</h2>
      <div class="week-nav" data-week="<?= $weekOffset ?>">
        <a href="?week=<?= $weekOffset - 1 ?>#schedule" class="btn btn-outline btn-sm" data-delta="-1">← Prev</a>
        <span class="week-nav-label">
          <?php if ($weekOffset === 0): ?>This week · <?php elseif ($weekOffset === 1): ?>Next week · <?php elseif ($weekOffset === -1): ?>Last week · <?php endif; ?>
          <?= date('d M', strtotime($startOfWeek)) ?> – <?= date('d M', strtotime($endOfWeek)) ?>
        </span>
        <a href="?week=<?= $weekOffset + 1 ?>#schedule" class="btn btn-outline btn-sm" data-delta="1">Next →</a>
      </div>
    </div>

    <div id="schedule-region">
    <?php if (empty($enrollments)): ?>
      <p class="text-muted">
        <?= $weekOffset === 0 ? 'You have no classes this week.' : 'No sessions this week.' ?>
        <?php if ($weekOffset === 0): ?><a href="/pages/classes/list.php" class="text-primary">Browse the schedule</a>.<?php endif; ?>
      </p>
    <?php else: ?>
      <?php render_weekly_schedule($enrollments, [
          'link_resolver' => fn(array $class): string => !empty($class['is_private'])
              ? '/pages/sessions/list.php'
              : '/pages/classes/detail.php?id=' . (int)$class['id'] . '&from=/pages/dashboard/',
          'status_resolver' => fn(array $class): string => (string)$class['enroll_status'],
      ]); ?>
    <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

</main>

<script src="/js/schedule.js"></script>
<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>
