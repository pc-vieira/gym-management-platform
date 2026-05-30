<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/data.php';

require_login();

$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

$role = current_role();
if ($role !== 'member' && $role !== 'admin') {
    if ($isAjax) { header('Content-Type: application/json'); http_response_code(403); echo json_encode(['success' => false, 'message' => 'Not authorised.']); exit; }
    flash_set('error', 'Not authorised.');
    redirect('/pages/classes/list.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) { header('Content-Type: application/json'); http_response_code(405); echo json_encode(['success' => false, 'message' => 'Invalid method.']); exit; }
    redirect('/pages/classes/list.php');
}

$submitted = $_POST['csrf_token'] ?? '';
if (!hash_equals(csrf_token(), $submitted)) {
    if ($isAjax) { header('Content-Type: application/json'); http_response_code(403); echo json_encode(['success' => false, 'message' => 'Invalid request token.']); exit; }
    http_response_code(403);
    die('Invalid CSRF token. Please go back and try again.');
}

$classId = (int)($_POST['class_id'] ?? 0);
$currentUser = current_user();

$redirectTo = $_POST['redirect_to'] ?? '/pages/classes/list.php';
if (!str_starts_with($redirectTo, '/') || str_starts_with($redirectTo, '//')) {
    $redirectTo = '/pages/classes/list.php';
}

if ($classId <= 0) {
    if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['success' => false, 'message' => 'Invalid class.']); exit; }
    flash_set('error', 'Invalid class.');
    redirect($redirectTo);
}

if ($role === 'admin') {
    $memberId = (int)($_POST['member_id'] ?? 0);
    if ($memberId <= 0) {
        if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['success' => false, 'message' => 'Invalid request.']); exit; }
        flash_set('error', 'Invalid request.');
        redirect($redirectTo);
    }
    delete_member_review($memberId, $classId);
} else {
    delete_member_review((int)$currentUser['id'], $classId);
}

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

flash_set('success', 'Review removed.');
redirect($redirectTo);
