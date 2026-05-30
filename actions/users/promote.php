<?php
// actions/users/promote.php — Admin elevates a user to admin status

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/data.php';

require_role('admin', '/pages/dashboard/');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/users/manage.php');
}

csrf_verify();

$userId = positive_int_filter($_POST['user_id'] ?? 0);
if ($userId <= 0) {
    flash_set('error', 'Invalid user.');
    redirect('/pages/admin/users/manage.php');
}

$user = admin_get_user($userId);
if (!$user) {
    flash_set('error', 'User not found.');
    redirect('/pages/admin/users/manage.php');
}

if ($user['role'] === 'admin') {
    flash_set('error', 'User is already an admin.');
    redirect('/pages/admin/users/manage.php');
}

admin_promote_to_admin($userId);
flash_set('success', $user['full_name'] . ' has been promoted to Admin.');
redirect('/pages/admin/users/manage.php');
