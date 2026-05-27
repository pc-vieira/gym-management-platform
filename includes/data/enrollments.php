<?php
// includes/data/enrollments.php
// Class booking, member schedule, and waitlist queries.

declare(strict_types=1);

require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/classes.php';

function get_enrollment_counts(): array {
    $counts = [];
    $rows = getDB()
        ->query("SELECT class_id, COUNT(*) AS cnt FROM ClassEnrollments WHERE status = 'enrolled' GROUP BY class_id")
        ->fetchAll();

    foreach ($rows as $row) {
        $counts[(int)$row['class_id']] = (int)$row['cnt'];
    }

    return $counts;
}

function get_member_enrollments(int $memberId): array {
    $stmt = getDB()->prepare('SELECT class_id, status FROM ClassEnrollments WHERE member_id = ?');
    $stmt->execute([$memberId]);

    $enrollments = [];
    foreach ($stmt->fetchAll() as $row) {
        $enrollments[(int)$row['class_id']] = $row['status'];
    }

    return $enrollments;
}

function get_member_enrollment_details(int $memberId): array {
    $stmt = getDB()->prepare(
        "SELECT ce.class_id,
                ce.status,
                CASE
                    WHEN ce.status = 'waitlist' THEN (
                        SELECT COUNT(*)
                        FROM ClassEnrollments earlier
                        WHERE earlier.class_id = ce.class_id
                          AND earlier.status = 'waitlist'
                          AND (
                              earlier.enrolled_at < ce.enrolled_at
                              OR (earlier.enrolled_at = ce.enrolled_at AND earlier.id <= ce.id)
                          )
                    )
                    ELSE NULL
                END AS waitlist_position
         FROM ClassEnrollments ce
         WHERE ce.member_id = :member_id"
    );
    $stmt->execute([':member_id' => $memberId]);

    $enrollments = [];
    foreach ($stmt->fetchAll() as $row) {
        $enrollments[(int)$row['class_id']] = [
            'status' => $row['status'],
            'waitlist_position' => $row['waitlist_position'] !== null
                ? (int)$row['waitlist_position']
                : null,
        ];
    }

    return $enrollments;
}

function get_member_waitlist_position(int $memberId, int $classId): ?int {
    $details = get_member_enrollment_details($memberId);
    return $details[$classId]['waitlist_position'] ?? null;
}

function get_member_schedule(int $memberId): array {
    $stmt = getDB()->prepare(
        "SELECT c.*,
                ce.status AS enroll_status,
                u.full_name AS trainer_name,
                CASE
                    WHEN ce.status = 'waitlist' THEN (
                        SELECT COUNT(*)
                        FROM ClassEnrollments earlier
                        WHERE earlier.class_id = ce.class_id
                          AND earlier.status = 'waitlist'
                          AND (
                              earlier.enrolled_at < ce.enrolled_at
                              OR (earlier.enrolled_at = ce.enrolled_at AND earlier.id <= ce.id)
                          )
                    )
                    ELSE NULL
                END AS waitlist_position
         FROM ClassEnrollments ce
         JOIN Classes c ON ce.class_id = c.id
         LEFT JOIN Users u ON c.trainer_id = u.id
         WHERE ce.member_id = :member_id AND c.is_active = 1
         ORDER BY " . weekday_order_sql('c.day_of_week') . ', c.start_time'
    );
    $stmt->execute([':member_id' => $memberId]);

    return $stmt->fetchAll();
}

function book_member_class(int $memberId, int $classId): array {
    $db = getDB();
    $transactionOpen = false;

    try {
        $db->exec('BEGIN IMMEDIATE TRANSACTION');
        $transactionOpen = true;

        $stmt = $db->prepare('SELECT id, capacity, is_active FROM Classes WHERE id = ? LIMIT 1');
        $stmt->execute([$classId]);
        $class = $stmt->fetch();

        if (!$class || !(bool)$class['is_active']) {
            $db->exec('ROLLBACK');
            $transactionOpen = false;
            return ['success' => false, 'reason' => 'unavailable'];
        }

        $stmt = $db->prepare('SELECT 1 FROM ClassEnrollments WHERE member_id = ? AND class_id = ? LIMIT 1');
        $stmt->execute([$memberId, $classId]);
        if ($stmt->fetchColumn()) {
            $db->exec('ROLLBACK');
            $transactionOpen = false;
            return ['success' => false, 'reason' => 'duplicate'];
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM ClassEnrollments WHERE class_id = ? AND status = 'enrolled'");
        $stmt->execute([$classId]);
        $enrolledCount = (int)$stmt->fetchColumn();
        $status = $enrolledCount < (int)$class['capacity'] ? 'enrolled' : 'waitlist';

        $stmt = $db->prepare('INSERT INTO ClassEnrollments (member_id, class_id, status) VALUES (?, ?, ?)');
        $stmt->execute([$memberId, $classId, $status]);

        $db->exec('COMMIT');
        $transactionOpen = false;

        return ['success' => true, 'status' => $status];
    } catch (Throwable $e) {
        if ($transactionOpen) {
            $db->exec('ROLLBACK');
        }

        throw $e;
    }
}

function get_class_roster(int $classId, string $status = 'enrolled'): array {
    $stmt = getDB()->prepare(
        "SELECT u.id, u.full_name, u.username, u.profile_picture, ce.enrolled_at
         FROM ClassEnrollments ce
         JOIN Users u ON ce.member_id = u.id
         WHERE ce.class_id = ? AND ce.status = ?
         ORDER BY ce.enrolled_at ASC, ce.id ASC"
    );
    $stmt->execute([$classId, $status]);
    return $stmt->fetchAll();
}

function get_class_enrollment_info(int $classId): array {
    $stmt = getDB()->prepare(
        "SELECT c.capacity,
                (SELECT COUNT(*) FROM ClassEnrollments WHERE class_id = c.id AND status = 'enrolled') AS enrolled
         FROM Classes c WHERE c.id = ? LIMIT 1"
    );
    $stmt->execute([$classId]);
    return $stmt->fetch() ?: ['capacity' => 0, 'enrolled' => 0];
}

/**
 * Cancel ALL class enrollments for a member (e.g. on plan cancellation).
 * For every class where they were 'enrolled', promotes the next waitlisted user.
 */
function cancel_all_member_enrollments(int $memberId): void {
    $db = getDB();
    $db->beginTransaction();
    try {
        // Grab every class where this member was actively enrolled (not waitlisted)
        $stmt = $db->prepare(
            "SELECT class_id FROM ClassEnrollments WHERE member_id = ? AND status = 'enrolled'"
        );
        $stmt->execute([$memberId]);
        $enrolledClassIds = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        // Delete all rows for this member
        $db->prepare('DELETE FROM ClassEnrollments WHERE member_id = ?')->execute([$memberId]);

        // Promote the next waitlisted user for each class they freed
        $promote = $db->prepare(
            "UPDATE ClassEnrollments SET status = 'enrolled'
             WHERE id = (
                 SELECT id FROM ClassEnrollments
                 WHERE class_id = ? AND status = 'waitlist'
                 ORDER BY enrolled_at ASC, id ASC
                 LIMIT 1
             )"
        );
        foreach ($enrolledClassIds as $classId) {
            $promote->execute([(int)$classId]);
        }

        $db->commit();
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

function cancel_member_enrollment_and_promote(int $memberId, int $classId): array {
    $db = getDB();
    $db->beginTransaction();

    try {
        $stmt = $db->prepare(
            'SELECT id, status
             FROM ClassEnrollments
             WHERE member_id = ? AND class_id = ?
             LIMIT 1'
        );
        $stmt->execute([$memberId, $classId]);
        $enrollment = $stmt->fetch();

        if (!$enrollment) {
            $db->rollBack();
            return ['cancelled' => false, 'promoted' => false];
        }

        $delete = $db->prepare('DELETE FROM ClassEnrollments WHERE id = ?');
        $delete->execute([(int)$enrollment['id']]);

        $promoted = false;
        if ($enrollment['status'] === 'enrolled') {
            $next = $db->prepare(
                "SELECT id
                 FROM ClassEnrollments
                 WHERE class_id = ? AND status = 'waitlist'
                 ORDER BY enrolled_at ASC, id ASC
                 LIMIT 1"
            );
            $next->execute([$classId]);
            $nextId = $next->fetchColumn();

            if ($nextId !== false) {
                $promote = $db->prepare("UPDATE ClassEnrollments SET status = 'enrolled' WHERE id = ?");
                $promote->execute([(int)$nextId]);
                $promoted = true;
            }
        }

        $db->commit();

        return ['cancelled' => true, 'promoted' => $promoted];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $e;
    }
}
