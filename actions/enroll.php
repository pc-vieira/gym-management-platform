<?php
// actions/enroll.php — POST handler for class enrollment

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/data.php';

require_login();
if (current_role() !== 'member') {
    flash_set('error', 'Only members can book classes.');
    redirect('/classes.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Invalid request method.');
    redirect('/classes.php');
}

csrf_verify();

$class_id = (int)($_POST['class_id'] ?? 0);
$user_id  = current_user()['id'];

if ($class_id <= 0) {
    flash_set('error', 'Invalid class selected.');
    redirect('/classes.php');
}

$class = get_active_class_for_booking($class_id);

if (!$class || !$class['is_active']) {
    flash_set('error', 'This class is no longer available.');
    redirect('/classes.php');
}

if (member_has_class_enrollment((int)$user_id, $class_id)) {
    flash_set('error', 'You are already enrolled or waitlisted for this class.');
    redirect('/classes.php');
}

$enrolled_count = count_enrolled_members($class_id);
$status = ($enrolled_count < $class['capacity']) ? 'enrolled' : 'waitlist';

try {
    create_class_enrollment((int)$user_id, $class_id, $status);

    flash_set('success', $status === 'enrolled'
        ? 'Successfully booked the class!'
        : 'Class is full. You have been added to the waitlist.'
    );
} catch (PDOException $e) {
    flash_set('error', 'An error occurred while booking the class.');
}

redirect('/dashboard.php');
