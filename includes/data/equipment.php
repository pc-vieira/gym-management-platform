<?php
// includes/data/equipment.php
// Equipment listing, filtering, and grouping queries.

declare(strict_types=1);

require_once __DIR__ . '/../../database/database.php';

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
