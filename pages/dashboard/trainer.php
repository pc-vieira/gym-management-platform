<?php
// dashboard/trainer.php — Trainer dashboard view

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';
require_once __DIR__ . '/../../includes/data.php';
require_once __DIR__ . '/../../includes/components.php';

require_role('trainer', '/pages/dashboard/');

$user = current_user();
$weekOffset  = max(-52, min(52, (int)($_GET['week'] ?? 0)));
$baseMonday  = strtotime('monday this week');
$startOfWeek = date('Y-m-d', $baseMonday + $weekOffset * 604800);
$endOfWeek   = date('Y-m-d', $baseMonday + $weekOffset * 604800 + 6 * 86400);

$classes = get_trainer_classes((int)$user['id']);
$privateBookings = get_trainer_private_bookings((int)$user['id']);

foreach ($privateBookings as $b) {
    if ($b['status'] === 'cancelled') {
        continue;
    }
    if ($b['booking_date'] >= $startOfWeek && $b['booking_date'] <= $endOfWeek) {
        $dayOfWeek = strtolower(date('D', strtotime($b['booking_date'])));
        $classes[] = [
            'id' => 0,
            'name' => '1-on-1: ' . $b['member_name'],
            'day_of_week' => $dayOfWeek,
            'start_time' => $b['booking_time'],
            'duration_min' => 60,
            'category' => 'Private',
            'level' => 'Session',
            'status' => $b['status'],
            'is_private' => true,
        ];
    }
}

if (!empty($classes)) {
    $daysOrder = ['mon' => 0, 'tue' => 1, 'wed' => 2, 'thu' => 3, 'fri' => 4, 'sat' => 5, 'sun' => 6];
    usort($classes, function($a, $b) use ($daysOrder) {
        $orderA = $daysOrder[$a['day_of_week']] ?? 9;
        $orderB = $daysOrder[$b['day_of_week']] ?? 9;
        if ($orderA !== $orderB) {
            return $orderA <=> $orderB;
        }
        return strcmp($a['start_time'], $b['start_time']);
    });
}

$pageTitle  = 'Trainer Dashboard | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="container">
    <header class="page-header">
        <span class="badge">Instructor Portal</span>
        <h1>Trainer <br /><span>Dashboard</span></h1>
    </header>

    <!-- Actions -->
    <ul class="grid mt-l" role="list">
        <li>
            <article class="card card-centered">
                <header class="card-header">
                  <h2 class="card-title">View Schedule</h2>
                </header>
                <p class="card-body">Check your weekly classes and upcoming sessions.</p>
                <a href="#schedule-heading" class="btn btn-primary btn-full mt-s">Open Schedule</a>
            </article>
        </li>
        <li>
            <article class="card card-centered">
                <header class="card-header">
                  <h2 class="card-title">Physical Assessments</h2>
                </header>
                <p class="card-body">Create and manage member fitness evaluations.</p>
                <a href="/pages/assessments/list.php" class="btn btn-primary btn-full mt-s">Manage Assessments</a>
            </article>
        </li>
        <li>
            <article class="card card-centered">
                <header class="card-header">
                  <h2 class="card-title">Private Sessions</h2>
                </header>
                <p class="card-body">Manage private training bookings from members.</p>
                <a href="/pages/sessions/list.php" class="btn btn-primary btn-full mt-s">Manage Bookings</a>
            </article>
        </li>
    </ul>


    <!-- Schedule -->
    <section aria-labelledby="schedule-heading" class="mt-xl">
        <header class="section-header">
            <h2 id="schedule-heading">Weekly Schedule</h2>
            <div class="week-nav" data-week="<?= $weekOffset ?>">
                <a href="?week=<?= $weekOffset - 1 ?>#schedule-heading" class="btn btn-outline btn-sm" data-delta="-1">← Prev</a>
                <span class="week-nav-label">
                    <?php if ($weekOffset === 0): ?>This week · <?php elseif ($weekOffset === 1): ?>Next week · <?php elseif ($weekOffset === -1): ?>Last week · <?php endif; ?>
                    <?= date('d M', strtotime($startOfWeek)) ?> – <?= date('d M', strtotime($endOfWeek)) ?>
                </span>
                <a href="?week=<?= $weekOffset + 1 ?>#schedule-heading" class="btn btn-outline btn-sm" data-delta="1">Next →</a>
            </div>
        </header>
        <div id="schedule-region">
        <?php if (empty($classes)): ?>
            <p class="text-muted">No sessions this week.</p>
        <?php else: ?>
            <?php render_weekly_schedule($classes, [
                'link_resolver' => fn(array $class): string => !empty($class['is_private'])
                    ? '/pages/sessions/list.php'
                    : '/pages/classes/detail.php?id=' . (int)$class['id'] . '&from=/pages/dashboard/',
                'status_resolver' => fn(array $class): string => !empty($class['is_private'])
                    ? (string)$class['status']
                    : '',
            ]); ?>
        <?php endif; ?>
        </div>
    </section>
</main>

<script src="/js/schedule.js"></script>
<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>
