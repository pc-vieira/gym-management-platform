<?php
// actions/cancel_plan.php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/data.php';

require_login('/pages/auth/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/users/profile.php');
}

csrf_verify();

$userId = (int)current_user()['id'];

update_user_plan($userId, 'none');
$_SESSION['user']['plan'] = 'none';

flash_set('success', 'Your plan has been cancelled.');
redirect('/pages/users/profile.php');
