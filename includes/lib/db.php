<?php
// includes/lib/db.php
// Central PDO connection — required by all data modules

declare(strict_types=1);

define('DB_PATH', __DIR__ . '/../../database/gym.db');

function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO('sqlite:' . DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE,            PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON;');
        } catch (PDOException $e) {
            // Log the detail server-side; never leak DB internals to the client.
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('A database error occurred. Please try again later.');
        }
    }

    return $pdo;
}
