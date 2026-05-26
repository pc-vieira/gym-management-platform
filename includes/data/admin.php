<?php
// includes/data/admin.php
// Admin overview queries.

declare(strict_types=1);

require_once __DIR__ . '/../lib/db.php';

function get_admin_stats(): array {
    $db = getDB();
    return [
        'members'   => $db->query("SELECT COUNT(*) FROM Users WHERE role = 'member'")->fetchColumn(),
        'trainers'  => $db->query("SELECT COUNT(*) FROM Users WHERE role = 'trainer'")->fetchColumn(),
        'classes'   => $db->query("SELECT COUNT(*) FROM Classes WHERE is_active = 1")->fetchColumn(),
        'equipment' => $db->query("SELECT COUNT(*) FROM Equipment")->fetchColumn(),
    ];
}
 
// Users

function admin_get_all_users(): array {
    return getDB()
        ->query("SELECT id, full_name, username, email, role, plan, is_active, created_at FROM Users ORDER BY role, full_name")
        ->fetchAll();
}
 
function admin_get_user(int $id): ?array {
    $stmt = getDB()->prepare("SELECT id, full_name, username, email, role, plan, is_active, bio, created_at, profile_picture FROM Users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}
 
function admin_create_user(string $fullName, string $username, string $email, string $passwordHash, string $role, string $plan = 'none'): int {
    $db   = getDB();
    $stmt = $db->prepare(
        'INSERT INTO Users (full_name, username, email, password_hash, role, plan) VALUES (:name, :username, :email, :hash, :role, :plan)'
    );
    $stmt->execute([
        ':name'     => $fullName,
        ':username' => $username,
        ':email'    => $email,
        ':hash'     => $passwordHash,
        ':role'     => $role,
        ':plan'     => $plan,
    ]);
    return (int)$db->lastInsertId();
}
 
function admin_update_user(int $id, string $fullName, string $username, string $email, string $role, string $plan, int $isActive): void {
    $stmt = getDB()->prepare(
        'UPDATE Users SET full_name = :name, username = :username, email = :email, role = :role, plan = :plan, is_active = :active WHERE id = :id'
    );
    $stmt->execute([
        ':name'     => $fullName,
        ':username' => $username,
        ':email'    => $email,
        ':role'     => $role,
        ':plan'     => $plan,
        ':active'   => $isActive,
        ':id'       => $id,
    ]);
}
 
function admin_delete_user(int $id): void {
    $stmt = getDB()->prepare('DELETE FROM Users WHERE id = :id');
    $stmt->execute([':id' => $id]);
}

function admin_set_user_active(int $id, int $isActive): void {
    $stmt = getDB()->prepare('UPDATE Users SET is_active = :active WHERE id = :id');
    $stmt->execute([':active' => $isActive, ':id' => $id]);
}
 
function admin_count_admins(): int {
    return (int)getDB()->query("SELECT COUNT(*) FROM Users WHERE role = 'admin'")->fetchColumn();
}

function admin_promote_to_admin(int $id): void {
    $stmt = getDB()->prepare("UPDATE Users SET role = 'admin' WHERE id = :id");
    $stmt->execute([':id' => $id]);
}
 
function admin_username_taken_by_other(int $id, string $username): bool {
    $stmt = getDB()->prepare('SELECT 1 FROM Users WHERE username = :u AND id != :id LIMIT 1');
    $stmt->execute([':u' => $username, ':id' => $id]);
    return (bool)$stmt->fetchColumn();
}
 
function admin_email_taken_by_other(int $id, string $email): bool {
    $stmt = getDB()->prepare('SELECT 1 FROM Users WHERE email = :e AND id != :id LIMIT 1');
    $stmt->execute([':e' => $email, ':id' => $id]);
    return (bool)$stmt->fetchColumn();
}
 
function admin_username_exists(string $username): bool {
    $stmt = getDB()->prepare('SELECT 1 FROM Users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    return (bool)$stmt->fetchColumn();
}
 
function admin_email_exists(string $email): bool {
    $stmt = getDB()->prepare('SELECT 1 FROM Users WHERE email = :e LIMIT 1');
    $stmt->execute([':e' => $email]);
    return (bool)$stmt->fetchColumn();
}
 
// Classes 
 
function admin_get_all_classes(): array {
    return getDB()
        ->query("SELECT c.*, u.full_name AS trainer_name,
                 (SELECT COUNT(*) FROM ClassEnrollments ce WHERE ce.class_id = c.id AND ce.status = 'enrolled') AS enrolled_count
                 FROM Classes c LEFT JOIN Users u ON c.trainer_id = u.id
                 ORDER BY CASE c.day_of_week WHEN 'mon' THEN 1 WHEN 'tue' THEN 2 WHEN 'wed' THEN 3 WHEN 'thu' THEN 4 WHEN 'fri' THEN 5 WHEN 'sat' THEN 6 WHEN 'sun' THEN 7 END, c.start_time")
        ->fetchAll();
}
 
function admin_get_class(int $id): ?array {
    $stmt = getDB()->prepare("SELECT * FROM Classes WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}
 
function admin_create_class(string $name, string $description, string $category, string $level, ?int $trainerId, string $dayOfWeek, string $startTime, int $durationMin, int $capacity): void {
    $stmt = getDB()->prepare(
        'INSERT INTO Classes (name, description, category, level, trainer_id, day_of_week, start_time, duration_min, capacity)
         VALUES (:name, :desc, :cat, :level, :trainer, :day, :time, :dur, :cap)'
    );
    $stmt->execute([
        ':name'    => $name,
        ':desc'    => $description,
        ':cat'     => $category,
        ':level'   => $level,
        ':trainer' => $trainerId,
        ':day'     => $dayOfWeek,
        ':time'    => $startTime,
        ':dur'     => $durationMin,
        ':cap'     => $capacity,
    ]);
}
 
function admin_update_class(int $id, string $name, string $description, string $category, string $level, ?int $trainerId, string $dayOfWeek, string $startTime, int $durationMin, int $capacity, int $isActive): void {
    $stmt = getDB()->prepare(
        'UPDATE Classes SET name = :name, description = :desc, category = :cat, level = :level,
         trainer_id = :trainer, day_of_week = :day, start_time = :time, duration_min = :dur,
         capacity = :cap, is_active = :active WHERE id = :id'
    );
    $stmt->execute([
        ':name'    => $name,
        ':desc'    => $description,
        ':cat'     => $category,
        ':level'   => $level,
        ':trainer' => $trainerId,
        ':day'     => $dayOfWeek,
        ':time'    => $startTime,
        ':dur'     => $durationMin,
        ':cap'     => $capacity,
        ':active'  => $isActive,
        ':id'      => $id,
    ]);
}
 
function admin_set_class_active(int $id, int $isActive): void {
    $db = getDB();
    $db->prepare('UPDATE Classes SET is_active = :active WHERE id = :id')
       ->execute([':active' => $isActive, ':id' => $id]);
    if (!$isActive) {
        $db->prepare('DELETE FROM ClassEnrollments WHERE class_id = :id')
           ->execute([':id' => $id]);
    }
}

/**
 * Returns the first class that would overlap with the given slot for a trainer.
 * Two classes overlap when their time intervals [start, start+duration) intersect.
 * Pass $excludeId > 0 when editing to ignore the class being updated.
 */
function trainer_schedule_conflict(int $trainerId, string $dayOfWeek, string $startTime, int $durationMin, int $excludeId = 0): ?array {
    $stmt = getDB()->prepare(
        "SELECT name, start_time, duration_min, day_of_week FROM Classes
         WHERE trainer_id  = :trainer
           AND day_of_week = :day
           AND is_active   = 1
           AND id         != :exclude
           AND time(:new_start) < time(start_time, '+' || duration_min || ' minutes')
           AND time(start_time) < time(:new_start, '+' || :new_dur || ' minutes')
         LIMIT 1"
    );
    $stmt->execute([
        ':trainer'   => $trainerId,
        ':day'       => $dayOfWeek,
        ':new_start' => $startTime,
        ':new_dur'   => $durationMin,
        ':exclude'   => $excludeId,
    ]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function admin_delete_class(int $id): void {
    $stmt = getDB()->prepare('DELETE FROM Classes WHERE id = :id');
    $stmt->execute([':id' => $id]);
}
 
// Equipment
 
function admin_get_all_equipment(): array {
    return getDB()
        ->query('SELECT * FROM Equipment ORDER BY zone, equipment_code')
        ->fetchAll();
}
 
function admin_get_equipment(int $id): ?array {
    $stmt = getDB()->prepare('SELECT * FROM Equipment WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}
 
function admin_create_equipment(string $name, string $description, string $category, string $status, string $equipmentCode, string $zone): void {
    $stmt = getDB()->prepare(
        'INSERT INTO Equipment (name, description, category, status, equipment_code, zone)
         VALUES (:name, :desc, :cat, :status, :code, :zone)'
    );
    $stmt->execute([
        ':name'   => $name,
        ':desc'   => $description,
        ':cat'    => $category,
        ':status' => $status,
        ':code'   => $equipmentCode,
        ':zone'   => $zone,
    ]);
}
 
function admin_update_equipment(int $id, string $name, string $description, string $category, string $status, string $equipmentCode, string $zone): void {
    $stmt = getDB()->prepare(
        'UPDATE Equipment SET name = :name, description = :desc, category = :cat,
         status = :status, equipment_code = :code, zone = :zone WHERE id = :id'
    );
    $stmt->execute([
        ':name'   => $name,
        ':desc'   => $description,
        ':cat'    => $category,
        ':status' => $status,
        ':code'   => $equipmentCode,
        ':zone'   => $zone,
        ':id'     => $id,
    ]);
}
 
function admin_delete_equipment(int $id): void {
    $stmt = getDB()->prepare('DELETE FROM Equipment WHERE id = :id');
    $stmt->execute([':id' => $id]);
}
 
function admin_equipment_code_taken_by_other(int $id, string $code): bool {
    $stmt = getDB()->prepare('SELECT 1 FROM Equipment WHERE equipment_code = :code AND id != :id LIMIT 1');
    $stmt->execute([':code' => $code, ':id' => $id]);
    return (bool)$stmt->fetchColumn();
}
 
function admin_equipment_code_exists(string $code): bool {
    $stmt = getDB()->prepare('SELECT 1 FROM Equipment WHERE equipment_code = :code LIMIT 1');
    $stmt->execute([':code' => $code]);
    return (bool)$stmt->fetchColumn();
}
 