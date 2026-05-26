<?php
// includes/data/assessments.php
// Physical assessments queries

declare(strict_types=1);

require_once __DIR__ . '/../lib/db.php';

function get_member_assessments(int $memberId): array {
    $stmt = getDB()->prepare(
        "SELECT pa.*, u.full_name as trainer_name
         FROM PhysicalAssessments pa
         LEFT JOIN Users u ON pa.trainer_id = u.id
         WHERE pa.member_id = ?
         ORDER BY pa.assessment_date DESC, pa.id DESC"
    );
    $stmt->execute([$memberId]);
    return $stmt->fetchAll();
}

function add_physical_assessment(int $memberId, int $trainerId, string $date, float $weight, float $bodyFat, float $muscleMass, float $height, ?string $notes): void {
    $stmt = getDB()->prepare(
        "INSERT INTO PhysicalAssessments (member_id, trainer_id, assessment_date, weight, body_fat_percent, muscle_mass, height, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$memberId, $trainerId, $date, $weight, $bodyFat, $muscleMass, $height, $notes ? trim($notes) : null]);
}

function update_assessment_date_for_trainer(int $assessmentId, int $trainerId, string $date): bool {
    $stmt = getDB()->prepare(
        "UPDATE PhysicalAssessments
         SET assessment_date = ?
         WHERE id = ? AND member_id IN (
             SELECT DISTINCT u.id
             FROM ClassEnrollments ce
             JOIN Classes c ON ce.class_id = c.id
             JOIN Users u ON ce.member_id = u.id
             WHERE c.trainer_id = ?
         )"
    );
    $stmt->execute([$date, $assessmentId, $trainerId]);
    return $stmt->rowCount() > 0;
}

function update_physical_assessment_for_trainer(int $assessmentId, int $trainerId, string $date, float $weight, float $bodyFat, float $muscleMass, float $height, ?string $notes): bool {
    $stmt = getDB()->prepare(
        "UPDATE PhysicalAssessments
         SET assessment_date = ?, weight = ?, body_fat_percent = ?, muscle_mass = ?, height = ?, notes = ?
         WHERE id = ? AND member_id IN (
             SELECT DISTINCT u.id
             FROM ClassEnrollments ce
             JOIN Classes c ON ce.class_id = c.id
             JOIN Users u ON ce.member_id = u.id
             WHERE c.trainer_id = ?
         )"
    );
    $stmt->execute([$date, $weight, $bodyFat, $muscleMass, $height, $notes ? trim($notes) : null, $assessmentId, $trainerId]);
    return $stmt->rowCount() > 0;
}

function get_trainer_members(int $trainerId): array {
    $stmt = getDB()->prepare(
        "SELECT DISTINCT u.id, u.full_name, u.username, u.profile_picture, u.email
         FROM ClassEnrollments ce
         JOIN Classes c ON ce.class_id = c.id
         JOIN Users u ON ce.member_id = u.id
         WHERE c.trainer_id = ? AND u.role = 'member'
         ORDER BY u.full_name"
    );
    $stmt->execute([$trainerId]);
    return $stmt->fetchAll();
}

