<?php
// actions/enroll.php — POST handler for class enrollment

declare(strict_types=1);

require_once __DIR__ . '/../database/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';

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

$db = getDB();

$stmt = $db->prepare("SELECT capacity, is_active FROM Classes WHERE id = ?");
$stmt->execute([$class_id]);
$class = $stmt->fetch();

if (!$class || !$class['is_active']) {
    flash_set('error', 'This class is no longer available.');
    redirect('/classes.php');
}

$stmt = $db->prepare("SELECT status FROM ClassEnrollments WHERE member_id = ? AND class_id = ?");
$stmt->execute([$user_id, $class_id]);
if ($stmt->fetch()) {
    flash_set('error', 'You are already enrolled or waitlisted for this class.');
    redirect('/classes.php');
}

$stmt = $db->prepare("SELECT COUNT(*) FROM ClassEnrollments WHERE class_id = ? AND status = 'enrolled'");
$stmt->execute([$class_id]);
$enrolled_count = (int)$stmt->fetchColumn();

$status = ($enrolled_count < $class['capacity']) ? 'enrolled' : 'waitlist';

try {
    $stmt = $db->prepare("INSERT INTO ClassEnrollments (member_id, class_id, status) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $class_id, $status]);

    flash_set('success', $status === 'enrolled'
        ? 'Successfully booked the class!'
        : 'Class is full. You have been added to the waitlist.'
    );
} catch (PDOException $e) {
    flash_set('error', 'An error occurred while booking the class.');
}

redirect('/dashboard.php');
