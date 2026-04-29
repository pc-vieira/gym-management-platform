<?php
// database/database.php
// Central PDO connection — include this in every PHP page that needs the DB

declare(strict_types=1);

define('DB_PATH', __DIR__ . '/gym.db');

function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO('sqlite:' . DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE,            PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON;');
        } catch (PDOException $e) {
            // In production, log this instead of echoing
            die('Database connection failed: ' . $e->getMessage());
        }
    }

    return $pdo;
}
