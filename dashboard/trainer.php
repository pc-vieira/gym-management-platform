<?php
// dashboard/trainer.php — Trainer dashboard view

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/../includes/components.php';

require_role('trainer', '/dashboard.php');

$user = current_user();
$classes = get_trainer_classes((int)$user['id']);

$pageTitle  = 'Trainer Dashboard | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge">Instructor Portal</span>
    <h1>Welcome, <br/><span><?= e($user['full_name']) ?></span></h1>
  </header>

  <section aria-labelledby="schedule-heading">
    <h2 id="schedule-heading">
      Your Assigned Classes
    </h2>

    <?php if (empty($classes)): ?>
      <p class="text-muted">You have no classes assigned yet.</p>
    <?php else: ?>
      <ul class="grid" role="list">
        <?php foreach ($classes as $class): ?>
        <li>
          <?php
            $meta = array_merge(
                default_class_meta($class),
                class_roster_meta((int)$class['enrolled_count'], (int)$class['capacity'], (int)$class['waitlist_count'])
            );

            render_class_card($class, [
                'meta'             => $meta,
                'show_description' => true,
                'action_html'      => '<a href="/roster.php?class_id=' . (int)$class['id'] . '" class="btn btn-outline btn-sm">View Roster</a>',
            ]);
          ?>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
