<?php
// actions/enrollments/enroll.php — POST handler for class enrollment

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/data.php';

require_login();
if (current_role() !== 'member') {
    flash_set('error', 'Only members can book classes.');
    redirect('/pages/classes/list.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Invalid request method.');
    redirect('/pages/classes/list.php');
}

csrf_verify();

$class_id = (int)($_POST['class_id'] ?? 0);
$currentUser = current_user();
$user_id  = $currentUser['id'];

$redirect = $_POST['redirect_to'] ?? '/pages/dashboard/';
if (!str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
    $redirect = '/pages/dashboard/';
}

$planTiers = ['none' => 0, 'starter' => 1, 'pro' => 2, 'elite' => 3];
if (($planTiers[$currentUser['plan'] ?? 'none'] ?? 0) < 1) {
    flash_set('error', 'A membership plan is required to book classes.');
    redirect($redirect);
}

if ($class_id <= 0) {
    flash_set('error', 'Invalid class selected.');
    redirect($redirect);
}

try {
    $result = book_member_class((int)$user_id, $class_id);

    if (!$result['success']) {
        if ($result['reason'] === 'duplicate') {
            flash_set('error', 'You are already enrolled or waitlisted for this class.');
        } else {
            flash_set('error', 'This class is no longer available.');
        }

        redirect($redirect);
    }

    flash_set('success', $result['status'] === 'enrolled'
        ? 'Successfully booked the class!'
        : 'Class is full. You have been added to the waitlist.'
    );
} catch (Throwable $e) {
    flash_set('error', 'An error occurred while booking the class.');
}

redirect($redirect);
