<?php
// actions/sessions/book.php — POST handler to book private training sessions

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/data.php';

require_login();

$user = current_user();
$userId = (int)$user['id'];

if (current_role() !== 'member') {
    flash_set('error', 'Only members can book private sessions.');
    redirect('/pages/dashboard/');
}

$plan = $user['plan'] ?? 'none';
if ($plan !== 'elite') {
    flash_set('error', 'Private sessions are exclusive to Elite Club members.');
    redirect('/pages/dashboard/');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Invalid request method.');
    redirect('/pages/sessions/list.php');
}

csrf_verify();

$trainerId = (int)($_POST['trainer_id'] ?? 0);
$date      = trim($_POST['booking_date'] ?? '');
$time      = trim($_POST['booking_time'] ?? '');
$notes     = trim($_POST['notes'] ?? '');

$today = date('Y-m-d');

if ($trainerId <= 0 || $date === '' || $time === '') {
    flash_set('error', 'Please fill in all required booking fields.');
    redirect('/pages/sessions/list.php');
}

if ($date < $today) {
    flash_set('error', 'You cannot book a session in the past.');
    redirect('/pages/sessions/list.php?trainer_id=' . $trainerId . '&date=' . $date);
}

try {
    $result = book_private_session($userId, $trainerId, $date, $time, $notes);
    
    if (!$result['success']) {
        if ($result['reason'] === 'conflict') {
            flash_set('error', 'This slot is already booked for this trainer. Please choose another time.');
        } elseif ($result['reason'] === 'user_conflict') {
            flash_set('error', 'You already have another private booking at this exact day and time.');
        } else {
            flash_set('error', 'This slot is no longer available.');
        }
        redirect('/pages/sessions/list.php?trainer_id=' . $trainerId . '&date=' . $date);
    }
    
    flash_set('success', 'Private session requested successfully! Awaiting trainer confirmation.');
} catch (Throwable $e) {
    flash_set('error', 'An error occurred while booking your session.');
}

redirect('/pages/sessions/list.php');
