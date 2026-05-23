<?php
// actions/update_private.php
// POST handler to confirm or cancel private bookings

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/data.php';

require_login();

$user = current_user();
$userId = (int)$user['id'];
$role = current_role();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Invalid request method.');
    redirect('/private_sessions.php');
}

csrf_verify();

$bookingId = (int)($_POST['booking_id'] ?? 0);
$newStatus = trim($_POST['status'] ?? '');

if ($bookingId <= 0 || !in_array($newStatus, ['confirmed', 'cancelled'], true)) {
    flash_set('error', 'Invalid request parameters.');
    redirect('/private_sessions.php');
}

try {
    $db = getDB();
    $stmt = $db->prepare("SELECT member_id, trainer_id, status FROM PrivateBookings WHERE id = ? LIMIT 1");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        flash_set('error', 'Booking not found.');
        redirect('/private_sessions.php');
    }

    $isOwner = false;
    if ($role === 'admin') {
        $isOwner = true;
    } elseif ($role === 'trainer' && (int)$booking['trainer_id'] === $userId) {
        $isOwner = true;
    } elseif ($role === 'member' && (int)$booking['member_id'] === $userId) {
        // Members can only cancel their own bookings
        if ($newStatus === 'cancelled') {
            $isOwner = true;
        }
    }

    if (!$isOwner) {
        flash_set('error', 'Unauthorized access to this booking.');
        redirect('/private_sessions.php');
    }

    // Prevent changing cancelled bookings
    if ($booking['status'] === 'cancelled') {
        flash_set('error', 'This booking has already been cancelled.');
        redirect('/private_sessions.php');
    }

    update_private_booking_status($bookingId, $newStatus);
    
    if ($newStatus === 'confirmed') {
        flash_set('success', 'Private session confirmed successfully!');
    } else {
        flash_set('success', 'Private session was cancelled.');
    }
} catch (Throwable $e) {
    flash_set('error', 'An error occurred while updating the booking status.');
}

redirect('/private_sessions.php');
