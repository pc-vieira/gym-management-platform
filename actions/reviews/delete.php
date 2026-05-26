<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/data.php';

require_login();

if (current_role() !== 'member') {
    flash_set('error', 'Only members can delete their own reviews.');
    redirect('/pages/classes/list.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/classes/list.php');
}

csrf_verify();

$classId = (int)($_POST['class_id'] ?? 0);
$userId  = (int)current_user()['id'];

$redirectTo = $_POST['redirect_to'] ?? '/pages/classes/list.php';
if (!str_starts_with($redirectTo, '/')) {
    $redirectTo = '/pages/classes/list.php';
}

if ($classId <= 0) {
    flash_set('error', 'Invalid class.');
    redirect($redirectTo);
}

delete_member_review($userId, $classId);
flash_set('success', 'Your review has been deleted.');
redirect($redirectTo);
