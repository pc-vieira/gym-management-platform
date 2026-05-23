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
        <h1>Trainer <br /><span>Dashboard</span></h1>
    </header>

    <!-- Actions -->
    <ul class="grid mt-l" role="list">
        <li>
            <article class="card card-centered">
                <h2 class="card-title">View Schedule</h2>
                <p class="card-body">Check your weekly classes and upcoming sessions.</p>
                <a href="#schedule-heading" class="btn btn-primary btn-full mt-s">Open Schedule</a>
            </article>
        </li>
        <li>
            <article class="card card-centered">
                <h2 class="card-title">Physical Assessments</h2>
                <p class="card-body">Create and manage member fitness evaluations.</p>
                <a href="/physical_assessments.php" class="btn btn-outline btn-full mt-s">Manage Assessments</a>
            </article>
        </li>
        <li>
            <article class="card card-centered">
                <h2 class="card-title">Private Sessions</h2>
                <p class="card-body">Manage private training bookings from members.</p>
                <a href="/private_sessions.php" class="btn btn-outline btn-full mt-s">Manage Bookings</a>
            </article>
        </li>
    </ul>


    <!-- Schedule -->
    <section aria-labelledby="schedule-heading" class="mt-xl">
        <header class="section-header">
            <h2 id="schedule-heading">Weekly Schedule</h2>
        </header>
        <?php if (empty($classes)): ?>
            <p class="text-muted">You have no classes assigned yet.</p>
        <?php else: ?>
            <?php render_weekly_schedule($classes, [
                'link_resolver' => fn(array $class): string => '/roster.php?class_id=' . (int)$class['id'],
            ]); ?>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
