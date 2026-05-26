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
 
if ($userId <= 0) {
    flash_set('error', 'Invalid user.');
    header('Location: /pages/admin/users/manage.php');
    exit;
}
 
$user = admin_get_user($userId);
if (!$user) {
    flash_set('error', 'User not found.');
    header('Location: /pages/admin/users/manage.php');
    exit;
}
 
if ($user['role'] === 'admin') {
    flash_set('error', 'User is already an admin.');
    header('Location: /pages/admin/users/manage.php');
    exit;
}
 
admin_promote_to_admin($userId);
flash_set('success', $user['full_name'] . ' has been promoted to Admin.');
header('Location: /pages/admin/users/manage.php');
exit;
 