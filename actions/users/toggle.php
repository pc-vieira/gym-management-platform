<?php

 
declare(strict_types=1);
 
require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/data.php';
 
require_role('admin', '/pages/dashboard/');
 
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /pages/admin/users/manage.php');
    exit;
}
 
csrf_verify();
 
$userId = positive_int_filter($_POST['user_id'] ?? 0);
$active = (int)(bool)($_POST['active'] ?? 0);
 
if ($userId <= 0) {
    flash_set('error', 'Invalid user.');
    header('Location: /pages/admin/users/manage.php');
    exit;
}
 
// Prevent admin from deactivating their own account
$currentUser = current_user();
if ($currentUser && (int)$currentUser['id'] === $userId) {
    flash_set('error', 'You cannot deactivate your own account.');
    header('Location: /pages/admin/users/manage.php');
    exit;
}
 
admin_set_user_active($userId, $active);
flash_set('success', $active ? 'User activated.' : 'User deactivated.');
header('Location: /pages/admin/users/manage.php');
exit;