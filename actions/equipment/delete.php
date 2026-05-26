<?php

 
declare(strict_types=1);
 
require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/data.php';
 
require_role('admin', '/pages/dashboard/');
 
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /pages/admin/equipment/manage.php');
    exit;
}
 
csrf_verify();
 
$equipmentId = positive_int_filter($_POST['equipment_id'] ?? 0);
 
if ($equipmentId <= 0) {
    flash_set('error', 'Invalid equipment.');
    header('Location: /pages/admin/equipment/manage.php');
    exit;
}
 
admin_delete_equipment($equipmentId);
flash_set('success', 'Equipment deleted successfully.');
header('Location: /pages/admin/equipment/manage.php');
exit;