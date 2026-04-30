<?php
// includes/data/users.php
// User and authentication-related database queries.

declare(strict_types=1);

require_once __DIR__ . '/../../database/database.php';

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
