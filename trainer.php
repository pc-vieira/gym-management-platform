<?php
// trainer.php — Public trainer profile (read-only mirror of profile.php)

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

// Viewer context — lets members book / waitlist straight from the profile.
$currentUser    = current_user();
$isLoggedIn     = is_logged_in();
$isMember       = $currentUser && ($currentUser['role'] ?? '') === 'member';
$memberHasPlan  = $isMember && ($currentUser['plan'] ?? 'none') !== 'none';
$isTrainerView  = $currentUser && ($currentUser['role'] ?? '') === 'trainer';
$myEnrollments  = $isMember ? get_member_enrollments((int)$currentUser['id']) : [];

$pageTitle  = $trainer ? $trainer['full_name'] . ' | LTW Gym' : 'Trainer | LTW Gym';
$activePage = 'classes';

require_once __DIR__ . '/includes/header.php';
?>

<main class="standalone-page">
    <div class="standalone-card-lg card">
        <header class="standalone-card-header">
            <span class="badge">Trainer</span>
            <h1>Trainer<br /><span>Profile</span></h1>
        </header>

        <?php if (!$trainer): ?>
            <div class="card-body">
                <p class="text-muted">Trainer not found. <a href="/classes.php" class="text-primary">Back to classes</a>.</p>
            </div>
        <?php else: ?>

            <div class="card-header">
                <h2 class="card-title">Trainer Information</h2>
            </div>
            <div class="card-body">
                <div class="input-group">
                    <p class="label">Photo</p>
                    <div class="profile-photo-container">
                        <div class="profile-photo">
                            <?php if (!empty($trainer['profile_picture'])): ?>
                                <img src="<?= e($trainer['profile_picture']) ?>" alt="<?= attr($trainer['full_name']) ?>">
                            <?php else: ?>
                                <span class="profile-photo-placeholder"><?= e(strtoupper(substr($trainer['full_name'], 0, 1))) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <p class="label">Name</p>
                    <p class="field-value"><?= e($trainer['full_name']) ?></p>
                </div>
            </div>

            <section class="card-section mt-m">
                <header class="card-header">
                    <h2 class="card-title">Professional Information</h2>
                </header>
                <div class="card-body">
                    <div class="input-group">
                        <p class="label">Bio</p>
                        <p class="field-value">
                            <?= !empty($trainer['bio'])
                                ? nl2br(e($trainer['bio']))
                                : '<span class="text-muted">No bio available.</span>' ?>
                        </p>
                    </div>

                    <div class="input-group">
                        <p class="label">Specializations</p>
                        <?php if (empty($specs)): ?>
                            <p class="text-muted">Not specified.</p>
                        <?php else: ?>
                            <ul class="profile-list">
                                <?php foreach ($specs as $spec): ?>
                                    <li><?= e($spec) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <div class="input-group">
                        <p class="label">Certifications</p>
                        <?php if (empty($certs)): ?>
                            <p class="text-muted">Not specified.</p>
                        <?php else: ?>
                            <ul class="profile-list">
                                <?php foreach ($certs as $cert): ?>
                                    <li><?= e($cert) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="card-section mt-m">
                <header class="card-header">
                    <h2 class="card-title">Classes</h2>
                </header>
                <div class="card-body">
                    <?php if (empty($classes)): ?>
                        <p class="text-muted">This trainer has no active classes right now.</p>
                    <?php else: ?>
                        <ul class="grid" role="list">
                            <?php foreach ($classes as $class):
                                $classId  = (int)$class['id'];
                                $enrolled = (int)($class['enrolled_count'] ?? 0);
                                $isFull   = $enrolled >= (int)$class['capacity'];
                                $myStatus = $myEnrollments[$classId] ?? null;
                                $isOwn    = $isTrainerView && (int)$class['trainer_id'] === (int)$currentUser['id'];

                                $statusLabel = null;
                                $statusClass = '';
                                $actionHtml  = '';
                                $cardStatus  = '';

                                if (!$isLoggedIn) {
                                    $actionHtml = '<a href="/auth/login.php" class="btn btn-outline btn-sm">Book</a>';
                                } elseif ($isOwn) {
                                    $statusLabel = 'Your Class';
                                    $statusClass = 'status-available';
                                    $actionHtml  = '<a href="/roster.php?class_id=' . $classId . '" class="btn btn-outline btn-sm">View Roster</a>';
                                } elseif ($isMember && $myStatus !== null) {
                                    $statusLabel = enrollment_status_label($myStatus);
                                    $statusClass = enrollment_status_class($myStatus);
                                    $cardStatus  = $myStatus;
                                    $actionHtml  = cancel_action_html($classId);
                                } elseif ($isMember && $memberHasPlan) {
                                    $actionHtml = enroll_action_html($classId, $isFull);
                                    $cardStatus = $isFull ? 'waitlist-available' : '';
                                } elseif ($isMember) {
                                    $actionHtml = '<a href="/payment.php" class="btn btn-outline btn-sm">Get a Plan</a>';
                                }

                                $meta = array_merge(
                                    default_class_meta($class),
                                    [class_availability_meta($enrolled, (int)$class['capacity'])]
                                );
                            ?>
                                <li><?php render_class_card($class, [
                                    'status_label'      => $statusLabel,
                                    'status_class'      => $statusClass,
                                    'meta'              => $meta,
                                    'show_description'  => true,
                                    'action_html'       => $actionHtml,
                                    'enrollment_status' => $cardStatus,
                                ]); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>

        <?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
