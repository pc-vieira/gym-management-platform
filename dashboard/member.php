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
$enrollments = get_member_schedule((int)$user['id']);

$pageTitle  = 'Dashboard | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main class="container dashboard-page">
  <header class="page-header">
    <span class="badge">Dashboard</span>
    <h1>Welcome, <br/><span><?= e($user['full_name']) ?></span></h1>
  </header>

  <section aria-labelledby="enrolled-heading" class="dashboard-section">
    <h2 id="enrolled-heading" class="dashboard-section-title">
      Your Schedule
    </h2>

    <?php if (empty($enrollments)): ?>
      <p class="text-muted">
        You have no upcoming classes.
        <a href="/classes.php" class="text-primary">Browse the schedule</a>.
      </p>
    <?php else: ?>
      <ul class="grid" role="list">
        <?php foreach ($enrollments as $class): ?>
        <li>
          <?php
            $meta = default_class_meta($class);
            $meta[] = [
                'label' => 'Capacity',
                'html' => 'Capacity: <strong>' . (int)$class['capacity'] . '</strong>',
            ];

            if ($class['enroll_status'] === 'waitlist') {
                $meta[] = waitlist_position_meta((int)($class['waitlist_position'] ?? 1));
            }

            $actionHtml = '<form action="/actions/cancel_enrollment.php" method="POST" class="inline-form">'
                . csrf_field()
                . '<input type="hidden" name="class_id" value="' . (int)$class['id'] . '">'
                . '<button type="submit" class="btn btn-outline btn-sm">Cancel</button>'
                . '</form>';

            render_class_card($class, [
                'status_label' => enrollment_status_label($class['enroll_status']),
                'status_class' => enrollment_status_class($class['enroll_status']),
                'meta' => $meta,
                'show_description' => true,
                'action_html' => $actionHtml,
                'enrollment_status' => $class['enroll_status'],
            ]);
          ?>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
