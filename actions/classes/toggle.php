<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/data.php';

require_role('admin', '/pages/dashboard/');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /pages/admin/classes/manage.php');
    exit;
}

csrf_verify();

$classId = positive_int_filter($_POST['class_id'] ?? 0);
$active  = (int)(bool)($_POST['active'] ?? 0);

if ($classId <= 0) {
    flash_set('error', 'Invalid class.');
    header('Location: /pages/admin/classes/manage.php');
    exit;
}

$class = admin_get_class($classId);
if (!$class) {
    flash_set('error', 'Class not found.');
    header('Location: /pages/admin/classes/manage.php');
    exit;
}

admin_set_class_active($classId, $active);
flash_set('success', $active ? 'Class activated.' : 'Class deactivated.');
header('Location: /pages/admin/classes/manage.php');
exit;
