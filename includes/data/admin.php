<?php
// includes/data/admin.php
// Admin overview queries.

declare(strict_types=1);

require_once __DIR__ . '/../../database/database.php';

function get_admin_stats(): array {
    $db = getDB();

    return [
        'members'   => $db->query("SELECT COUNT(*) FROM Users WHERE role = 'member'")->fetchColumn(),
        'trainers'  => $db->query("SELECT COUNT(*) FROM Users WHERE role = 'trainer'")->fetchColumn(),
        'classes'   => $db->query("SELECT COUNT(*) FROM Classes WHERE is_active = 1")->fetchColumn(),
        'equipment' => $db->query("SELECT COUNT(*) FROM Equipment")->fetchColumn(),
    ];
}
