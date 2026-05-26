<?php
// actions/update_private.php
// POST handler to confirm or cancel private bookings

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/data.php';

require_login();

$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

$user = current_user();
$userId = (int)$user['id'];
$role = current_role();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) { header('Content-Type: application/json'); http_response_code(405); echo json_encode(['success' => false, 'message' => 'Invalid method.']); exit; }
    flash_set('error', 'Invalid request method.');
    redirect('/pages/sessions/list.php');
}

$submitted = $_POST['csrf_token'] ?? '';
if (!hash_equals(csrf_token(), $submitted)) {
    if ($isAjax) { header('Content-Type: application/json'); http_response_code(403); echo json_encode(['success' => false, 'message' => 'Invalid request token.']); exit; }
    http_response_code(403);
    die('Invalid CSRF token. Please go back and try again.');
}

$bookingId = (int)($_POST['booking_id'] ?? 0);
$newStatus = trim($_POST['status'] ?? '');

if ($bookingId <= 0 || !in_array($newStatus, ['confirmed', 'cancelled'], true)) {
    flash_set('error', 'Invalid request parameters.');
    redirect('/pages/sessions/list.php');
}

try {
    $db = getDB();
    $stmt = $db->prepare("SELECT member_id, trainer_id, status FROM PrivateBookings WHERE id = ? LIMIT 1");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        flash_set('error', 'Booking not found.');
        redirect('/pages/sessions/list.php');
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
        redirect('/pages/sessions/list.php');
    }

    // Prevent changing cancelled bookings
    if ($booking['status'] === 'cancelled') {
        flash_set('error', 'This booking has already been cancelled.');
        redirect('/pages/sessions/list.php');
    }

    update_private_booking_status($bookingId, $newStatus);

    $message = $newStatus === 'confirmed' ? 'Private session confirmed!' : 'Private session cancelled.';

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'status' => $newStatus, 'message' => $message]);
        exit;
    }

    flash_set('success', $message);
} catch (Throwable $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'An error occurred.']);
        exit;
    }
    flash_set('error', 'An error occurred while updating the booking status.');
}

redirect('/pages/sessions/list.php');
