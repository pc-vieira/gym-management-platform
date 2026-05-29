<?php
// actions/payment/cancel_plan.php — Cancels the user's plan, enrollments and bookings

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

// Cancel all class enrollments and free waitlist spots
cancel_all_member_enrollments($userId);
// Cancel any upcoming private sessions
cancel_future_member_bookings($userId);

flash_set('success', 'Your plan has been cancelled and your enrollments have been removed.');
redirect('/pages/users/profile.php');
