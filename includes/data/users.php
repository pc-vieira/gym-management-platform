<?php
// includes/data/users.php
// User and authentication-related database queries.

declare(strict_types=1);

require_once __DIR__ . '/../../database/database.php';

function find_active_user_by_identifier(string $identifier): ?array {
    $stmt = getDB()->prepare(
        'SELECT id, username, email, password_hash, full_name, role, plan, profile_picture,
                payment_method, payment_summary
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

function username_taken_by_other(int $userId, string $username): bool {
    $stmt = getDB()->prepare('SELECT 1 FROM Users WHERE username = :u AND id != :id LIMIT 1');
    $stmt->execute([':u' => $username, ':id' => $userId]);
    return (bool)$stmt->fetchColumn();
}

function email_taken_by_other(int $userId, string $email): bool {
    $stmt = getDB()->prepare('SELECT 1 FROM Users WHERE email = :e AND id != :id LIMIT 1');
    $stmt->execute([':e' => $email, ':id' => $userId]);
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

function update_profile_picture(int $userId, string $path): void {
    $stmt = getDB()->prepare('UPDATE Users SET profile_picture = :path WHERE id = :id');
    $stmt->execute([':path' => $path, ':id' => $userId]);
}

function update_user_profile(int $userId, string $username, string $fullName, string $email): void {
    $stmt = getDB()->prepare('UPDATE Users SET username = :u, full_name = :f, email = :e WHERE id = :id');
    $stmt->execute([
        ':u'  => $username,
        ':f'  => $fullName,
        ':e'  => $email,
        ':id' => $userId
    ]);
}

function update_user_plan(int $userId, string $plan): void {
    $stmt = getDB()->prepare('UPDATE Users SET plan = :plan WHERE id = :id');
    $stmt->execute([':plan' => $plan, ':id' => $userId]);
}

function update_user_password(int $userId, string $newHash): void {
    $stmt = getDB()->prepare('UPDATE Users SET password_hash = :hash WHERE id = :id');
    $stmt->execute([':hash' => $newHash, ':id' => $userId]);
}

function save_payment_method(int $userId, string $method, string $summary): void {
    $stmt = getDB()->prepare('UPDATE Users SET payment_method = :m, payment_summary = :s WHERE id = :id');
    $stmt->execute([':m' => $method, ':s' => $summary, ':id' => $userId]);
}
