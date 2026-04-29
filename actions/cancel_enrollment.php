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

$deletedRows = delete_member_enrollment((int)$user_id, $class_id);

flash_set(
    $deletedRows > 0 ? 'success' : 'error',
    $deletedRows > 0 ? 'Your enrollment was successfully cancelled.' : 'Could not find your enrollment.'
);

redirect('/dashboard.php');
