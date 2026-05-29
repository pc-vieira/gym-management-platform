<?php
// includes/data/reviews.php
// Class review query module

declare(strict_types=1);

require_once __DIR__ . '/../lib/db.php';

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

function add_class_review(int $memberId, int $classId, float $rating, string $comment): void {
    $stmt = getDB()->prepare(
        "INSERT INTO ClassReviews (member_id, class_id, rating, comment)
         VALUES (?, ?, ?, ?)
         ON CONFLICT(class_id, member_id) 
         DO UPDATE SET rating = excluded.rating, comment = excluded.comment, created_at = datetime('now')"
    );
    $stmt->execute([$memberId, $classId, $rating, trim($comment)]);
}

function get_member_class_review(int $memberId, int $classId): ?array {
    $stmt = getDB()->prepare(
        "SELECT id, rating, comment, created_at FROM ClassReviews
         WHERE member_id = ? AND class_id = ?
         LIMIT 1"
    );
    $stmt->execute([$memberId, $classId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_rating_summaries(array $classIds): array {
    if (empty($classIds)) return [];
    $placeholders = implode(',', array_fill(0, count($classIds), '?'));
    $stmt = getDB()->prepare(
        "SELECT class_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
         FROM ClassReviews WHERE class_id IN ($placeholders) GROUP BY class_id"
    );
    $stmt->execute(array_values($classIds));
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[(int)$row['class_id']] = [
            'avg_rating'   => (float)$row['avg_rating'],
            'review_count' => (int)$row['review_count'],
        ];
    }
    return $result;
}

function get_member_reviews_for_classes(int $memberId, array $classIds): array {
    if (empty($classIds)) return [];
    $placeholders = implode(',', array_fill(0, count($classIds), '?'));
    $stmt = getDB()->prepare(
        "SELECT class_id, rating, comment FROM ClassReviews
         WHERE member_id = ? AND class_id IN ($placeholders)"
    );
    $stmt->execute(array_merge([$memberId], array_values($classIds)));
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[(int)$row['class_id']] = $row;
    }
    return $result;
}

function delete_member_review(int $memberId, int $classId): void {
    $stmt = getDB()->prepare("DELETE FROM ClassReviews WHERE member_id = ? AND class_id = ?");
    $stmt->execute([$memberId, $classId]);
}

function member_can_review(int $memberId, int $classId): bool {
    $db = getDB();
    // New review: must be currently enrolled
    $stmt = $db->prepare("SELECT 1 FROM ClassEnrollments WHERE member_id = ? AND class_id = ? AND status = 'enrolled' LIMIT 1");
    $stmt->execute([$memberId, $classId]);
    if ($stmt->fetchColumn()) return true;
    // Edit existing review: allowed even after cancelling enrollment
    $stmt = $db->prepare("SELECT 1 FROM ClassReviews WHERE member_id = ? AND class_id = ? LIMIT 1");
    $stmt->execute([$memberId, $classId]);
    return (bool)$stmt->fetchColumn();
}

