<?php
// api/enrollment.php — Ajax endpoint for class enrollment and cancellation

declare(strict_types=1);

require_once __DIR__ . '/../includes/lib/session.php';
require_once __DIR__ . '/../includes/data.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!is_logged_in() || current_role() !== 'member') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden.']);
    exit;
}

// Manual CSRF check — csrf_verify() calls die() which would output non-JSON
$submitted = $_POST['csrf_token'] ?? '';
if (!hash_equals(csrf_token(), $submitted)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request token.']);
    exit;
}

// Rate limiting: max 15 actions per 60 seconds
$now = time();
$_SESSION['enroll_attempts'] = array_filter(
    $_SESSION['enroll_attempts'] ?? [],
    fn(int $t) => $now - $t < 60
);
if (count($_SESSION['enroll_attempts']) >= 15) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many requests. Please wait a moment.']);
    exit;
}
$_SESSION['enroll_attempts'][] = $now;

$currentUser = current_user();
$planTiers   = ['none' => 0, 'starter' => 1, 'pro' => 2, 'elite' => 3];
if (($planTiers[$currentUser['plan'] ?? 'none'] ?? 0) < 1) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'A membership plan is required to book classes.']);
    exit;
}

$action  = $_POST['action'] ?? '';
$classId = (int)($_POST['class_id'] ?? 0);
$userId  = (int)$currentUser['id'];

if ($classId <= 0 || !in_array($action, ['enroll', 'cancel'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

try {
    if ($action === 'enroll') {
        $result = book_member_class($userId, $classId);

        if (!$result['success']) {
            $msg = $result['reason'] === 'duplicate'
                ? 'You are already enrolled or waitlisted.'
                : 'This class is no longer available.';
            echo json_encode(['success' => false, 'message' => $msg]);
            exit;
        }

        $info = get_class_enrollment_info($classId);
        echo json_encode([
            'success'        => true,
            'status'         => $result['status'],
            'waitlist_position' => $result['status'] === 'waitlist'
                ? get_member_waitlist_position($userId, $classId)
                : null,
            'enrolled_count' => (int)$info['enrolled'],
            'capacity'       => (int)$info['capacity'],
            'is_full'        => (int)$info['enrolled'] >= (int)$info['capacity'],
            'message'        => $result['status'] === 'enrolled'
                ? 'Successfully booked the class!'
                : "Class is full — you've been added to the waitlist.",
        ]);
    } else {
        $result = cancel_member_enrollment_and_promote($userId, $classId);

        if (!$result['cancelled']) {
            echo json_encode(['success' => false, 'message' => 'Enrollment not found.']);
            exit;
        }

        $info = get_class_enrollment_info($classId);
        echo json_encode([
            'success'        => true,
            'promoted'       => $result['promoted'],
            'enrolled_count' => (int)$info['enrolled'],
            'capacity'       => (int)$info['capacity'],
            'is_full'        => (int)$info['enrolled'] >= (int)$info['capacity'],
            'message'        => 'Your enrollment was cancelled.',
        ]);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
}
