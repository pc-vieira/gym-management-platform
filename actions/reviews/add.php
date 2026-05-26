<?php
// actions/add_review.php
// POST handler to add class reviews

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/data.php';

require_login();

if (current_role() !== 'member') {
    flash_set('error', 'Only members can review classes.');
    redirect('/pages/classes/list.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Invalid request method.');
    redirect('/pages/classes/list.php');
}

csrf_verify();

$classId = (int)($_POST['class_id'] ?? 0);
$rating  = (float)($_POST['rating'] ?? 0.0);
$comment = trim($_POST['comment'] ?? '');
$userId  = (int)current_user()['id'];

$redirectTo = $_POST['redirect_to'] ?? '/pages/classes/list.php';
if (!str_starts_with($redirectTo, '/')) {
    $redirectTo = '/pages/classes/list.php';
}

if ($classId <= 0 || $rating < 0.5 || $rating > 5.0) {
    flash_set('error', 'Please select a valid rating (0.5 to 5 stars).');
    redirect($redirectTo);
}

if (!member_can_review($userId, $classId)) {
    flash_set('error', 'You cannot review this class. You must be enrolled and you can only review each class once.');
    redirect($redirectTo);
}

try {
    add_class_review($userId, $classId, $rating, $comment);
    flash_set('success', 'Thank you for your feedback!');
} catch (Throwable $e) {
    flash_set('error', 'An error occurred while saving your review.');
}

redirect($redirectTo);
