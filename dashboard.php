<?php
// dashboard.php — Route to the correct dashboard based on role

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_login();

$role = current_role();

if ($role === 'trainer') {
    require __DIR__ . '/dashboard/trainer.php';
} elseif ($role === 'admin') {
    require __DIR__ . '/dashboard/admin.php';
} else {
    require __DIR__ . '/dashboard/member.php';
}
