<?php
// create_db.php
// Run once from the project root to initialise the SQLite database:
//   php create_db.php

declare(strict_types=1);

$dbPath  = __DIR__ . '/database/gym.db';
$sqlFile = __DIR__ . '/database/schema.sql';

if (!file_exists($sqlFile)) {
    die("Error: schema.sql not found at $sqlFile\n");
}

$sql = file_get_contents($sqlFile);

try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec($sql);
    echo "Database created successfully at: $dbPath\n";
} catch (PDOException $e) {
    die("Error creating database: " . $e->getMessage() . "\n");
}
