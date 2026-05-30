<?php
// actions/reviews/add.php
// POST handler to add/update class reviews

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/data.php';

$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

$fail = function (string $msg) use ($isAjax): never {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
    } else {
        flash_set('error', $msg);
        $redirectTo = $_POST['redirect_to'] ?? '/pages/classes/list.php';
        redirect(str_starts_with($redirectTo, '/') && !str_starts_with($redirectTo, '//') ? $redirectTo : '/pages/classes/list.php');
    }
    exit;
};

if (!is_logged_in()) { $fail('Please log in.'); }
if (current_role() !== 'member') { $fail('Only members can review classes.'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $fail('Invalid request method.'); }

csrf_verify();

$classId = (int)($_POST['class_id'] ?? 0);
$rating  = (float)($_POST['rating'] ?? 0.0);
$comment = trim($_POST['comment'] ?? '');
$userId  = (int)current_user()['id'];

$redirectTo = $_POST['redirect_to'] ?? '/pages/classes/list.php';
if (!str_starts_with($redirectTo, '/') || str_starts_with($redirectTo, '//')) {
    $redirectTo = '/pages/classes/list.php';
}

if ($classId <= 0 || $rating < 0.5 || $rating > 5.0) {
    $fail('Please select a valid rating (0.5 to 5 stars).');
}

if (!member_can_review($userId, $classId)) {
    $fail('You cannot review this class. You must be enrolled and you can only review each class once.');
}

try {
    add_class_review($userId, $classId, $rating, $comment);
} catch (Throwable $e) {
    $fail('An error occurred while saving your review.');
}

if ($isAjax) {
    $user    = current_user();
    $review  = get_member_class_review($userId, $classId);
    $summary = get_class_rating_summary($classId);
    header('Content-Type: application/json');
    echo json_encode([
        'success'      => true,
        'message'      => 'Thank you for your feedback!',
        'review'       => [
            'id'              => (int)$review['id'],
            'rating'          => (float)$review['rating'],
            'comment'         => $review['comment'] ?? '',
            'created_at'      => date('d M Y', strtotime($review['created_at'])),
            'full_name'       => $user['full_name'],
            'username'        => $user['username'],
            'profile_picture' => $user['profile_picture'] ?? null,
        ],
        'avg_rating'   => (float)$summary['avg_rating'],
        'review_count' => (int)$summary['review_count'],
        'csrf_token'   => csrf_token(),
    ]);
    exit;
}

flash_set('success', 'Thank you for your feedback!');
redirect($redirectTo);
