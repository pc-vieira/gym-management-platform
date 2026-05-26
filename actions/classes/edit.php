<?php
// actions/admin_edit_class.php — Admin saves edits made on class.php?edit=1

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';
require_once __DIR__ . '/../../includes/data.php';

require_role('admin', '/pages/dashboard/');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/classes/manage.php');
}

csrf_verify();

$classId = positive_int_filter($_POST['class_id'] ?? 0);
if ($classId <= 0) {
    flash_set('error', 'Invalid class.');
    redirect('/pages/admin/classes/manage.php');
}

$class = admin_get_class($classId);
if (!$class) {
    flash_set('error', 'Class not found.');
    redirect('/pages/admin/classes/manage.php');
}

$name        = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$category    = valid_filter($_POST['category'] ?? '', ['mobility', 'strength', 'cardio', 'functional']);
$level       = valid_filter($_POST['level'] ?? '', ['beginner', 'intermediate', 'advanced']);
$trainerId   = positive_int_filter($_POST['trainer_id'] ?? 0) ?: null;
$dayOfWeek   = valid_filter($_POST['day_of_week'] ?? '', ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']);
$startTime   = trim($_POST['start_time'] ?? '');
$durationMin = max(1, (int)($_POST['duration_min'] ?? 0));
$capacity    = max(1, (int)($_POST['capacity'] ?? 0));
$isActive    = isset($_POST['is_active']) ? 1 : 0;

$errors = [];

if ($name        === '') $errors[] = 'Name is required.';
if ($description === '') $errors[] = 'Description is required.';
if ($category    === '') $errors[] = 'Invalid category.';
if ($level       === '') $errors[] = 'Invalid level.';
if ($trainerId   === null) $errors[] = 'Trainer is required.';
if ($dayOfWeek   === '') $errors[] = 'Day is required.';
if ($startTime   === '') $errors[] = 'Start time is required.';
elseif (!\DateTime::createFromFormat('H:i', $startTime)) $errors[] = 'Invalid start time format.';

$enrollInfo    = get_class_enrollment_info($classId);
$currentlyEnrolled = (int)$enrollInfo['enrolled'];
if ($capacity < $currentlyEnrolled) {
    $errors[] = "Capacity cannot be less than the number of currently enrolled members ({$currentlyEnrolled}).";
}

if (empty($errors) && $trainerId !== null) {
    $dayLabels = ['mon'=>'Monday','tue'=>'Tuesday','wed'=>'Wednesday','thu'=>'Thursday','fri'=>'Friday','sat'=>'Saturday','sun'=>'Sunday'];
    $conflict  = trainer_schedule_conflict($trainerId, $dayOfWeek, $startTime, $durationMin, $classId);
    if ($conflict) {
        $endTime  = date('H:i', strtotime($conflict['start_time']) + $conflict['duration_min'] * 60);
        $errors[] = 'Schedule conflict: this trainer already has "' . $conflict['name'] . '" on '
            . ($dayLabels[$conflict['day_of_week']] ?? $conflict['day_of_week'])
            . ' from ' . $conflict['start_time'] . ' to ' . $endTime . '.';
    }
}

if (!empty($errors)) {
    flash_set('error', implode(' ', $errors));
    redirect('/pages/classes/detail.php?id=' . $classId . '&edit=1');
}

admin_update_class($classId, $name, $description, $category, $level, $trainerId,
                   $dayOfWeek, $startTime, $durationMin, $capacity, $isActive);

flash_set('success', 'Class updated successfully.');
redirect('/pages/classes/detail.php?id=' . $classId);
