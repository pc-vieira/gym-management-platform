<?php
// dashboard.php — Route to the correct dashboard based on role

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_login();

$role = current_role();

if ($role === 'trainer') {
    require __DIR__ . '/trainer.php';
} elseif ($role === 'admin') {
    require __DIR__ . '/admin.php';
} else {
    if ((current_user()['plan'] ?? 'none') === 'none') {
        flash_set('error', 'Please choose a membership plan to access the dashboard.');
        redirect('/pages/payment/');
    }
    require __DIR__ . '/member.php';
}
