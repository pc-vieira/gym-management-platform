<?php
// includes/data/reviews.php
// Class review query module

declare(strict_types=1);

require_once __DIR__ . '/../../database/database.php';

function get_class_reviews(int $classId): array {
    $stmt = getDB()->prepare(
        "SELECT cr.*, u.full_name, u.username, u.profile_picture 
         FROM ClassReviews cr
         JOIN Users u ON cr.member_id = u.id
         WHERE cr.class_id = ?
         ORDER BY cr.created_at DESC"
    );
    $stmt->execute([$classId]);
    return $stmt->fetchAll();
}

function get_class_rating_summary(int $classId): array {
    $stmt = getDB()->prepare(
        "SELECT AVG(rating) as avg_rating, COUNT(*) as review_count
         FROM ClassReviews
         WHERE class_id = ?"
    );
    $stmt->execute([$classId]);
    $row = $stmt->fetch();
    return [
        'avg_rating' => $row['avg_rating'] !== null ? (float)$row['avg_rating'] : 0.0,
        'review_count' => (int)($row['review_count'] ?? 0)
    ];
}

function add_class_review(int $memberId, int $classId, int $rating, string $comment): void {
    $stmt = getDB()->prepare(
        "INSERT INTO ClassReviews (member_id, class_id, rating, comment)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$memberId, $classId, $rating, trim($comment)]);
}

function member_can_review(int $memberId, int $classId): bool {
    // Member can review if they are enrolled (or waitlisted) in the class AND haven't reviewed yet
    $db = getDB();
    
    // Check if already reviewed
    $stmt = $db->prepare("SELECT 1 FROM ClassReviews WHERE member_id = ? AND class_id = ? LIMIT 1");
    $stmt->execute([$memberId, $classId]);
    if ($stmt->fetchColumn()) {
        return false;
    }
    
    // Check if enrolled (either active enrollment or waitlisted status)
    $stmt = $db->prepare("SELECT 1 FROM ClassEnrollments WHERE member_id = ? AND class_id = ? LIMIT 1");
    $stmt->execute([$memberId, $classId]);
    return (bool)$stmt->fetchColumn();
}
