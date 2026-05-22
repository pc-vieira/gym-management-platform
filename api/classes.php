<?php
// api/classes.php — Ajax endpoint for filtered class list

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/data.php';

header('Content-Type: application/json');

$validTypes  = ['mobility', 'strength', 'cardio', 'functional'];
$validDays   = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
$validLevels = ['beginner', 'intermediate', 'advanced'];

$filters = [
    'type'       => valid_filter($_GET['type'] ?? '', $validTypes),
    'day'        => valid_filter($_GET['day'] ?? '', $validDays),
    'level'      => valid_filter($_GET['level'] ?? '', $validLevels),
    'trainer_id' => positive_int_filter($_GET['trainer'] ?? 0),
];

$currentUser = current_user();
$isMember    = $currentUser && $currentUser['role'] === 'member';
$isTrainer   = $currentUser && $currentUser['role'] === 'trainer';

$showMyClasses = $isTrainer && isset($_GET['my_classes']);

$classes      = get_active_classes($filters);
$enrollCounts = get_enrollment_counts();

$myEnrollments = [];
if ($isMember) {
    $myEnrollments = get_member_enrollments((int)$currentUser['id']);
}

$showEnrolled = $isMember && isset($_GET['show_enrolled']);

$output = [];
foreach ($classes as $class) {
    $classId  = (int)$class['id'];
    $enrolled = $enrollCounts[$classId] ?? 0;
    $isFull   = $enrolled >= (int)$class['capacity'];
    $myStatus = $myEnrollments[$classId] ?? null;
    $isOwn    = $isTrainer && (int)$class['trainer_id'] === (int)($currentUser['id'] ?? 0);

    if ($isMember && !$showEnrolled && $myStatus !== null) {
        continue;
    }
    if ($isTrainer && !$showMyClasses && $isOwn) {
        continue;
    }

    $output[] = [
        'id'           => $classId,
        'name'         => $class['name'],
        'category'     => $class['category'],
        'level'        => $class['level'],
        'trainer_id'   => $class['trainer_id'] !== null ? (int)$class['trainer_id'] : null,
        'trainer_name' => $class['trainer_name'] ?? null,
        'day_of_week'  => $class['day_of_week'],
        'start_time'   => $class['start_time'],
        'duration_min' => (int)$class['duration_min'],
        'capacity'     => (int)$class['capacity'],
        'description'  => $class['description'] ?? '',
        'enrolled'     => $enrolled,
        'is_full'      => $isFull,
        'my_status'    => $myStatus,
        'is_own_class' => $isOwn,
    ];
}

echo json_encode([
    'classes'      => $output,
    'csrf_token'   => csrf_token(),
    'is_member'    => $isMember,
    'is_logged_in' => is_logged_in(),
]);
