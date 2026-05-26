<?php
// api/reviews.php
// AJAX endpoint to get reviews for a specific class

declare(strict_types=1);

require_once __DIR__ . '/../includes/lib/session.php';
require_once __DIR__ . '/../includes/lib/sanitize.php';
require_once __DIR__ . '/../includes/data.php';

header('Content-Type: application/json');

$classId = positive_int_filter($_GET['class_id'] ?? 0);

if ($classId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid class ID.']);
    exit;
}

try {
    $reviews = get_class_reviews($classId);
    $summary = get_class_rating_summary($classId);
    
    $currentUser = current_user();
    $canReview = false;
    $myReview = null;
    if ($currentUser && $currentUser['role'] === 'member') {
        $canReview = member_can_review((int)$currentUser['id'], $classId);
        $myReview = get_member_class_review((int)$currentUser['id'], $classId);
    }
    
    $formattedReviews = [];
    foreach ($reviews as $rev) {
        $formattedReviews[] = [
            'id' => (int)$rev['id'],
            'rating' => (float)$rev['rating'],
            'comment' => $rev['comment'] ?? '',
            'created_at' => date('d M Y H:i', strtotime($rev['created_at'])),
            'full_name' => $rev['full_name'],
            'username' => $rev['username'],
            'profile_picture' => $rev['profile_picture'] ?? null,
        ];
    }
    
    echo json_encode([
        'success' => true,
        'class_id' => $classId,
        'reviews' => $formattedReviews,
        'avg_rating' => (float)$summary['avg_rating'],
        'review_count' => (int)$summary['review_count'],
        'can_review' => $canReview,
        'my_review' => $myReview,
        'csrf_token' => csrf_token()
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
}
