<?php
// includes/data.php
// Database queries grouped by application concept.

declare(strict_types=1);

require_once __DIR__ . '/../database/database.php';

function find_active_user_by_identifier(string $identifier): ?array {
    $stmt = getDB()->prepare(
        'SELECT id, username, email, password_hash, full_name, role
         FROM Users
         WHERE (username = :id OR email = :id) AND is_active = 1
         LIMIT 1'
    );
    $stmt->execute([':id' => $identifier]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function username_or_email_exists(string $username, string $email): bool {
    $stmt = getDB()->prepare('SELECT 1 FROM Users WHERE username = :u OR email = :e LIMIT 1');
    $stmt->execute([':u' => $username, ':e' => $email]);
    return (bool)$stmt->fetchColumn();
}

function create_member_user(string $fullName, string $username, string $email, string $passwordHash): void {
    $stmt = getDB()->prepare(
        'INSERT INTO Users (full_name, username, email, password_hash, role)
         VALUES (:name, :username, :email, :hash, "member")'
    );
    $stmt->execute([
        ':name'     => $fullName,
        ':username' => $username,
        ':email'    => $email,
        ':hash'     => $passwordHash,
    ]);
}

function get_trainers(): array {
    return getDB()
        ->query("SELECT id, full_name FROM Users WHERE role = 'trainer' AND is_active = 1 ORDER BY full_name")
        ->fetchAll();
}

function get_active_classes(array $filters = []): array {
    $sql = "SELECT c.*, u.full_name AS trainer_name
            FROM Classes c
            LEFT JOIN Users u ON c.trainer_id = u.id
            WHERE c.is_active = 1";
    $params = [];

    if (($filters['type'] ?? '') !== '') {
        $sql .= ' AND c.category = :type';
        $params[':type'] = $filters['type'];
    }
    if (($filters['trainer_id'] ?? 0) > 0) {
        $sql .= ' AND c.trainer_id = :trainer';
        $params[':trainer'] = $filters['trainer_id'];
    }
    if (($filters['day'] ?? '') !== '') {
        $sql .= ' AND c.day_of_week = :day';
        $params[':day'] = $filters['day'];
    }
    if (($filters['level'] ?? '') !== '') {
        $sql .= ' AND c.level = :level';
        $params[':level'] = $filters['level'];
    }

    $sql .= ' ORDER BY c.day_of_week, c.start_time';

    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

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
    $stmt = getDB()->prepare("SELECT class_id, status FROM ClassEnrollments WHERE member_id = ?");
    $stmt->execute([$memberId]);

    $enrollments = [];
    foreach ($stmt->fetchAll() as $row) {
        $enrollments[(int)$row['class_id']] = $row['status'];
    }

    return $enrollments;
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
         ORDER BY c.day_of_week, c.start_time"
    );
    $stmt->execute([':member_id' => $memberId]);
    return $stmt->fetchAll();
}

function get_trainer_classes(int $trainerId): array {
    $stmt = getDB()->prepare(
        "SELECT c.*,
                (SELECT COUNT(*) FROM ClassEnrollments ce WHERE ce.class_id = c.id AND ce.status = 'enrolled') AS enrolled_count,
                (SELECT COUNT(*) FROM ClassEnrollments ce WHERE ce.class_id = c.id AND ce.status = 'waitlist') AS waitlist_count
         FROM Classes c
         WHERE c.trainer_id = :trainer_id AND c.is_active = 1
         ORDER BY c.day_of_week, c.start_time"
    );
    $stmt->execute([':trainer_id' => $trainerId]);
    return $stmt->fetchAll();
}

function get_admin_stats(): array {
    $db = getDB();

    return [
        'members'   => $db->query("SELECT COUNT(*) FROM Users WHERE role = 'member'")->fetchColumn(),
        'trainers'  => $db->query("SELECT COUNT(*) FROM Users WHERE role = 'trainer'")->fetchColumn(),
        'classes'   => $db->query("SELECT COUNT(*) FROM Classes WHERE is_active = 1")->fetchColumn(),
        'equipment' => $db->query("SELECT COUNT(*) FROM Equipment")->fetchColumn(),
    ];
}

function get_equipment(array $filters = []): array {
    $sql = 'SELECT id, name, description, category, status, equipment_code, zone FROM Equipment WHERE 1=1';
    $params = [];

    if (($filters['category'] ?? '') !== '') {
        $sql .= ' AND category = :category';
        $params[':category'] = $filters['category'];
    }
    if (($filters['status'] ?? '') !== '') {
        $sql .= ' AND status = :status';
        $params[':status'] = $filters['status'];
    }
    if (($filters['search'] ?? '') !== '') {
        $sql .= ' AND (name LIKE :search OR description LIKE :search)';
        $params[':search'] = '%' . $filters['search'] . '%';
    }

    $sql .= ' ORDER BY zone, equipment_code';

    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_equipment_stats(): array {
    return getDB()
        ->query(
            "SELECT
                SUM(status = 'available')   AS available,
                SUM(status = 'in-use')      AS in_use,
                SUM(status = 'maintenance') AS maintenance
             FROM Equipment"
        )
        ->fetch();
}

function group_equipment_by_zone(array $equipment): array {
    $zones = [];
    foreach ($equipment as $item) {
        $zone = $item['zone'] ?? 'Other';
        $zones[$zone][] = $item;
    }

    return $zones;
}

function get_active_class_for_booking(int $classId): ?array {
    $stmt = getDB()->prepare("SELECT id, capacity, is_active FROM Classes WHERE id = ?");
    $stmt->execute([$classId]);
    $class = $stmt->fetch();

    return $class ?: null;
}

function member_has_class_enrollment(int $memberId, int $classId): bool {
    $stmt = getDB()->prepare("SELECT 1 FROM ClassEnrollments WHERE member_id = ? AND class_id = ?");
    $stmt->execute([$memberId, $classId]);
    return (bool)$stmt->fetchColumn();
}

function count_enrolled_members(int $classId): int {
    $stmt = getDB()->prepare("SELECT COUNT(*) FROM ClassEnrollments WHERE class_id = ? AND status = 'enrolled'");
    $stmt->execute([$classId]);
    return (int)$stmt->fetchColumn();
}

function create_class_enrollment(int $memberId, int $classId, string $status): void {
    $stmt = getDB()->prepare("INSERT INTO ClassEnrollments (member_id, class_id, status) VALUES (?, ?, ?)");
    $stmt->execute([$memberId, $classId, $status]);
}

function delete_member_enrollment(int $memberId, int $classId): int {
    $stmt = getDB()->prepare("DELETE FROM ClassEnrollments WHERE member_id = ? AND class_id = ?");
    $stmt->execute([$memberId, $classId]);
    return $stmt->rowCount();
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
