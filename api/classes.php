<?php
// api/classes.php — Ajax endpoint for filtered class list

declare(strict_types=1);

require_once __DIR__ . '/../includes/lib/session.php';
require_once __DIR__ . '/../includes/lib/sanitize.php';
require_once __DIR__ . '/../includes/data.php';

header('Content-Type: application/json');

$validTypes  = ['mobility', 'strength', 'cardio', 'functional'];
$validDays   = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
$validLevels = ['beginner', 'intermediate', 'advanced'];
$validTimes  = ['morning', 'afternoon', 'evening'];
$validEnrollmentStatuses = ['enrolled', 'waitlist'];

$currentUser = current_user();
$isMember    = $currentUser && $currentUser['role'] === 'member';
$isTrainer   = $currentUser && $currentUser['role'] === 'trainer';
$isAdmin     = $currentUser && $currentUser['role'] === 'admin';
$memberHasPlan = $isMember && ($currentUser['plan'] ?? 'none') !== 'none';
$filterEnrollment = $isMember
    ? valid_filter($_GET['enrollment'] ?? '', $validEnrollmentStatuses)
    : '';
$filterMyClasses = $isTrainer && !empty($_GET['my_classes']);

$filters = [
    'type'       => valid_filter($_GET['type'] ?? '', $validTypes),
    'day'        => valid_filter($_GET['day'] ?? '', $validDays),
    'level'      => valid_filter($_GET['level'] ?? '', $validLevels),
    'time'       => valid_filter($_GET['time'] ?? '', $validTimes),
    'trainer_id' => $filterMyClasses
        ? (int)($currentUser['id'] ?? 0)
        : positive_int_filter($_GET['trainer'] ?? 0),
];

$classes      = get_active_classes($filters);
$enrollCounts = get_enrollment_counts();

$myEnrollments = [];
if ($isMember) {
    $myEnrollments = get_member_enrollment_details((int)$currentUser['id']);
}

$output = [];
foreach ($classes as $class) {
    $classId  = (int)$class['id'];
    $enrolled = $enrollCounts[$classId] ?? 0;
    $isFull   = $enrolled >= (int)$class['capacity'];
    $myEnrollment = $myEnrollments[$classId] ?? null;
    $myStatus = $myEnrollment['status'] ?? null;
    $isOwn    = $isTrainer && (int)$class['trainer_id'] === (int)($currentUser['id'] ?? 0);

    if ($filterEnrollment !== '' && $myStatus !== $filterEnrollment) {
        continue;
    }

    $ratingSummary = get_class_rating_summary($classId);
    $canReview = $isMember && member_can_review((int)$currentUser['id'], $classId);
    $hasReviewed = $isMember && get_member_class_review((int)$currentUser['id'], $classId) !== null;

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
        'waitlist_position' => $myEnrollment['waitlist_position'] ?? null,
        'is_own_class' => $isOwn,
        'avg_rating'   => $ratingSummary['avg_rating'],
        'review_count' => $ratingSummary['review_count'],
        'can_review'   => $canReview,
        'has_reviewed' => $hasReviewed,
    ];

}

echo json_encode([
    'classes'         => $output,
    'csrf_token'      => csrf_token(),
    'is_logged_in'    => is_logged_in(),
    'is_member'       => $isMember,
    'member_has_plan' => $memberHasPlan,
    'is_admin'        => $isAdmin,
    'is_trainer'      => $isTrainer,
]);
