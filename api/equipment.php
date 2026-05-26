<?php
// api/equipment.php — Ajax endpoint for filtered equipment list

declare(strict_types=1);

require_once __DIR__ . '/../includes/lib/session.php';
require_once __DIR__ . '/../includes/lib/sanitize.php';
require_once __DIR__ . '/../includes/data.php';

header('Content-Type: application/json');

$validCategories = ['cardio', 'strength', 'functional', 'recovery'];
$validStatuses   = ['available', 'in-use', 'maintenance'];

$filters = [
    'category' => valid_filter($_GET['category'] ?? '', $validCategories),
    'status'   => valid_filter($_GET['status'] ?? '', $validStatuses),
    'search'   => trim($_GET['search'] ?? ''),
];

$equipment = get_equipment($filters);

echo json_encode(['equipment' => $equipment]);
