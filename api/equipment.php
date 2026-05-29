<?php
// api/equipment.php — Ajax endpoint for filtered equipment list

declare(strict_types=1);

require_once __DIR__ . '/../includes/lib/session.php';
require_once __DIR__ . '/../includes/lib/sanitize.php';
require_once __DIR__ . '/../includes/lib/helpers.php';
require_once __DIR__ . '/../includes/data.php';

header('Content-Type: application/json');

$filters = [
    'category' => valid_filter($_GET['category'] ?? '', equipment_categories()),
    'status'   => valid_filter($_GET['status'] ?? '', equipment_statuses()),
    'search'   => trim($_GET['search'] ?? ''),
];

$equipment = get_equipment($filters);

echo json_encode(['equipment' => $equipment]);
