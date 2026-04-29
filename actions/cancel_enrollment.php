<?php
// actions/cancel_enrollment.php — POST handler to cancel a class booking

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/data.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/dashboard.php');
}

csrf_verify();

$class_id = (int)($_POST['class_id'] ?? 0);
$user_id  = current_user()['id'];

try {
    $result = cancel_member_enrollment_and_promote((int)$user_id, $class_id);
} catch (Throwable $e) {
    flash_set('error', 'An error occurred while cancelling your enrollment.');
    redirect('/dashboard.php');
}

if (!$result['cancelled']) {
    flash_set('error', 'Could not find your enrollment.');
} elseif ($result['promoted']) {
    flash_set('success', 'Your enrollment was cancelled. The first waitlisted member was moved into the class.');
} else {
    flash_set('success', 'Your enrollment was successfully cancelled.');
}

redirect('/dashboard.php');
