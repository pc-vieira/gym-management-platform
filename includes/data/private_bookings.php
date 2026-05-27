<?php
// includes/data/private_bookings.php
// Private sessions bookings query module

declare(strict_types=1);

require_once __DIR__ . '/../lib/db.php';

function get_member_private_bookings(int $memberId): array {
    $stmt = getDB()->prepare(
        "SELECT pb.*, u.full_name as trainer_name, u.username as trainer_username
         FROM PrivateBookings pb
         JOIN Users u ON pb.trainer_id = u.id
         WHERE pb.member_id = ?
         ORDER BY pb.booking_date DESC, pb.booking_time DESC"
    );
    $stmt->execute([$memberId]);
    return $stmt->fetchAll();
}

function get_trainer_private_bookings(int $trainerId): array {
    $stmt = getDB()->prepare(
        "SELECT pb.*, u.full_name as member_name, u.username as member_username
         FROM PrivateBookings pb
         JOIN Users u ON pb.member_id = u.id
         WHERE pb.trainer_id = ?
         ORDER BY pb.booking_date DESC, pb.booking_time DESC"
    );
    $stmt->execute([$trainerId]);
    return $stmt->fetchAll();
}

function get_trainer_booked_slots(int $trainerId, string $date): array {
    $stmt = getDB()->prepare(
        "SELECT booking_time FROM PrivateBookings
         WHERE trainer_id = ? AND booking_date = ? AND status != 'cancelled'"
    );
    $stmt->execute([$trainerId, $date]);
    return array_column($stmt->fetchAll(), 'booking_time');
}

function book_private_session(int $memberId, int $trainerId, string $date, string $time, ?string $notes): array {
    $db = getDB();
    
    // Check if slot is already booked for this trainer (not cancelled)
    $stmt = $db->prepare(
        "SELECT 1 FROM PrivateBookings 
         WHERE trainer_id = ? AND booking_date = ? AND booking_time = ? AND status != 'cancelled'
         LIMIT 1"
    );
    $stmt->execute([$trainerId, $date, $time]);
    if ($stmt->fetchColumn()) {
        return ['success' => false, 'reason' => 'conflict'];
    }
    
    // Check if member already has a session booked at this exact time (not cancelled)
    $stmt = $db->prepare(
        "SELECT 1 FROM PrivateBookings 
         WHERE member_id = ? AND booking_date = ? AND booking_time = ? AND status != 'cancelled'
         LIMIT 1"
    );
    $stmt->execute([$memberId, $date, $time]);
    if ($stmt->fetchColumn()) {
        return ['success' => false, 'reason' => 'user_conflict'];
    }

    $stmt = $db->prepare(
        "INSERT INTO PrivateBookings (member_id, trainer_id, booking_date, booking_time, notes, status)
         VALUES (?, ?, ?, ?, ?, 'pending')"
    );
    $stmt->execute([$memberId, $trainerId, $date, $time, $notes ? trim($notes) : null]);
    
    return ['success' => true];
}

function update_private_booking_status(int $bookingId, string $status): bool {
    $validStatuses = ['pending', 'confirmed', 'cancelled'];
    if (!in_array($status, $validStatuses, true)) {
        return false;
    }
    $stmt = getDB()->prepare("UPDATE PrivateBookings SET status = ? WHERE id = ?");
    return $stmt->execute([$status, $bookingId]);
}

/**
 * Cancel all future (today or later) non-cancelled bookings for a member
 * (e.g. when they lose elite status or cancel their plan entirely).
 */
function cancel_future_member_bookings(int $memberId): void {
    $db = getDB();
    $db->prepare(
        "UPDATE PrivateBookings
         SET status = 'cancelled'
         WHERE member_id = ?
           AND booking_date >= date('now')
           AND status != 'cancelled'"
    )->execute([$memberId]);
}

function cancel_expired_pending_bookings(): void {
    getDB()->prepare(
        "UPDATE PrivateBookings SET status = 'cancelled'
         WHERE status = 'pending' AND booking_date < date('now')"
    )->execute();
}
