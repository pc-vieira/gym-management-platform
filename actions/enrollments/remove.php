<?php
// actions/remove_enrollment.php — Admin or own-class trainer removes a member enrollment

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';
require_once __DIR__ . '/../../includes/data.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/dashboard/');
}

csrf_verify();

$classId  = positive_int_filter($_POST['class_id'] ?? 0);
$memberId = positive_int_filter($_POST['member_id'] ?? 0);

$redirect = $_POST['redirect_to'] ?? '/pages/dashboard/';
if (!str_starts_with($redirect, '/')) {
    $redirect = '/pages/dashboard/';
}

if ($classId <= 0 || $memberId <= 0) {
    flash_set('error', 'Invalid request.');
    redirect($redirect);
}

$currentUser = current_user();
$isAdmin     = $currentUser['role'] === 'admin';

if (!$isAdmin) {
    $class = get_class_for_trainer($classId, (int)$currentUser['id']);
    if (!$class) {
        flash_set('error', 'Access denied.');
        redirect($redirect);
    }
}

try {
    $result = cancel_member_enrollment_and_promote($memberId, $classId);
} catch (Throwable $e) {
    flash_set('error', 'An error occurred while removing the enrollment.');
    redirect($redirect);
}

if (!$result['cancelled']) {
    flash_set('error', 'Enrollment not found.');
} elseif ($result['promoted']) {
    flash_set('success', 'Member removed. The first person on the waitlist has been enrolled.');
} else {
    flash_set('success', 'Member removed from the class.');
}

redirect($redirect);
