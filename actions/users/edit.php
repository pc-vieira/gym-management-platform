<?php
// actions/admin_edit_user.php — Admin saves edits made on user.php?edit=1

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';
require_once __DIR__ . '/../../includes/data.php';

require_role('admin', '/pages/dashboard/');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/users/manage.php');
}

csrf_verify();

$userId = positive_int_filter($_POST['user_id'] ?? 0);
if ($userId <= 0) {
    flash_set('error', 'Invalid user.');
    redirect('/pages/admin/users/manage.php');
}

$user = admin_get_user($userId);
if (!$user) {
    flash_set('error', 'User not found.');
    redirect('/pages/admin/users/manage.php');
}

$fullName        = trim($_POST['full_name'] ?? '');
$username        = trim($_POST['username']  ?? '');
$email           = trim($_POST['email']     ?? '');
$role            = valid_filter($_POST['role'] ?? '', ['member', 'trainer', 'admin']);
$isActive        = isset($_POST['is_active']) ? 1 : 0;
$password        = $_POST['password']         ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';

$plan = $role === 'member'
    ? valid_filter($_POST['plan'] ?? '', ['none', 'starter', 'pro', 'elite'])
    : 'none';

$trainerBio      = trim($_POST['bio'] ?? '');
$specializations = array_values(array_filter(array_map('trim', (array)($_POST['specializations'] ?? []))));
$certifications  = array_values(array_filter(array_map('trim', (array)($_POST['certifications']  ?? []))));

$errors = [];

if ($fullName === '') $errors[] = 'Full name is required.';
if ($username === '') $errors[] = 'Username is required.';
if ($email    === '') $errors[] = 'Email is required.';
elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
if ($role     === '') $errors[] = 'Invalid role.';
if ($password !== '' && strlen($password) < 8)    $errors[] = 'Password must be at least 8 characters.';
if ($password !== '' && $password !== $passwordConfirm) $errors[] = 'Passwords do not match.';

if (empty($errors)) {
    if (admin_username_taken_by_other($userId, $username)) $errors[] = 'Username already in use.';
    if (admin_email_taken_by_other($userId, $email))       $errors[] = 'Email already in use.';

    $currentUser = current_user();
    if ($currentUser && (int)$currentUser['id'] === $userId && $role !== 'admin') {
        $errors[] = 'You cannot remove your own admin role.';
    } elseif ($user['role'] === 'admin' && $role !== 'admin' && admin_count_admins() <= 1) {
        $errors[] = 'Cannot demote the last admin account.';
    }
}

if (!empty($errors)) {
    flash_set('error', implode(' ', $errors));
    redirect('/pages/users/public.php?id=' . $userId . '&edit=1');
}

$oldRole = $user['role'];
$oldPlan = $user['plan'] ?? 'none';
$tiers   = ['none' => 0, 'starter' => 1, 'pro' => 2, 'elite' => 3];

admin_update_user($userId, $fullName, $username, $email, $role, $plan, $isActive);

// ── Side-effects on role / plan changes ──────────────────────────────────
if ($oldRole === 'member' && $role !== 'member') {
    // User lost member status: remove all class enrollments (promotes waitlist) + future bookings
    cancel_all_member_enrollments($userId);
    cancel_future_member_bookings($userId);
} elseif ($role === 'member' && ($tiers[$oldPlan] ?? 0) > ($tiers[$plan] ?? 0)) {
    // Plan downgraded while still a member
    if (($tiers[$oldPlan] ?? 0) >= 3) {
        // Was elite: cancel all future private sessions
        cancel_future_member_bookings($userId);
    }
    if ($plan === 'none') {
        // Lost plan entirely: cancel class enrollments too
        cancel_all_member_enrollments($userId);
    }
}

if (!empty($_POST['remove_photo'])) {
    remove_profile_picture($userId);
}

if ($password !== '') {
    update_user_password($userId, password_hash($password, PASSWORD_DEFAULT));
}

if ($role === 'trainer') {
    update_trainer_bio($userId, $trainerBio);
    set_trainer_attributes($userId, 'specialization', $specializations);
    set_trainer_attributes($userId, 'certification',  $certifications);
}

flash_set('success', 'Profile updated successfully.');
redirect('/pages/users/public.php?id=' . $userId);
