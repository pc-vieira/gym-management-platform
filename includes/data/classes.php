<?php
// includes/data/classes.php
// Class schedule and trainer dashboard queries.

declare(strict_types=1);

require_once __DIR__ . '/../lib/db.php';

function weekday_order_sql(string $column): string {
    return "CASE $column
        WHEN 'mon' THEN 1
        WHEN 'tue' THEN 2
        WHEN 'wed' THEN 3
        WHEN 'thu' THEN 4
        WHEN 'fri' THEN 5
        WHEN 'sat' THEN 6
        WHEN 'sun' THEN 7
        ELSE 8
    END";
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
    switch ($filters['time'] ?? '') {
        case 'morning':   $sql .= " AND c.start_time < '12:00'";  break;
        case 'afternoon': $sql .= " AND c.start_time >= '12:00' AND c.start_time < '17:00'"; break;
        case 'evening':   $sql .= " AND c.start_time >= '17:00'"; break;
    }

    $sql .= ' ORDER BY ' . weekday_order_sql('c.day_of_week') . ', c.start_time';

    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function get_class_for_trainer(int $classId, int $trainerId): ?array {
    $stmt = getDB()->prepare(
        'SELECT * FROM Classes WHERE id = ? AND trainer_id = ? AND is_active = 1 LIMIT 1'
    );
    $stmt->execute([$classId, $trainerId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_class_with_trainer(int $id): ?array {
    $stmt = getDB()->prepare(
        "SELECT c.*, u.full_name AS trainer_name, u.id AS trainer_user_id, u.profile_picture AS trainer_picture
         FROM Classes c LEFT JOIN Users u ON c.trainer_id = u.id
         WHERE c.id = :id LIMIT 1"
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_trainer_classes(int $trainerId): array {
    $stmt = getDB()->prepare(
        "SELECT c.*, 
                (SELECT COUNT(*) FROM ClassEnrollments ce WHERE ce.class_id = c.id AND ce.status = 'enrolled') AS enrolled_count,
                (SELECT COUNT(*) FROM ClassEnrollments ce WHERE ce.class_id = c.id AND ce.status = 'waitlist') AS waitlist_count
         FROM Classes c
         LEFT JOIN Users u ON c.trainer_id = u.id
         WHERE c.trainer_id = :trainer_id AND c.is_active = 1
         ORDER BY " . weekday_order_sql('c.day_of_week') . ', c.start_time'
    );
    $stmt->execute([':trainer_id' => $trainerId]);

    return $stmt->fetchAll();
}
