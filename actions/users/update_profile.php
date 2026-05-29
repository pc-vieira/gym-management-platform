<?php
// actions/users/update_profile.php — Self-service profile update (AJAX + fallback)

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/data.php';

require_login('/pages/auth/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/users/profile.php');
}

$isAjax = isset($_POST['ajax']);

$fail = function (string $msg, string $field = 'profile') use ($isAjax): never {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg, 'field' => $field]);
    } else {
        flash_set('error', $msg);
        redirect('/pages/users/profile.php');
    }
    exit;
};

// Check if file upload exceeded post_max_size (which clears $_POST and $_FILES)
if (empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > 0) {
    $fail('The uploaded file is too large. Please select a smaller image.');
}

csrf_verify();

$user   = current_user();
$userId = (int)$user['id'];

$username = trim($_POST['username'] ?? '');
$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$bio      = trim($_POST['bio'] ?? '');
$specializations = is_array($_POST['specializations'] ?? null) ? $_POST['specializations'] : [];
$certifications  = is_array($_POST['certifications'] ?? null)  ? $_POST['certifications']  : [];

if ($username === '' || $fullName === '' || $email === '') {
    $fail('All fields are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $fail('Invalid email address.');
}

$isTrainer = ($user['role'] ?? '') === 'trainer';
if ($isTrainer && $bio === '') {
    $fail('Bio is required.');
}

// Handle optional photo upload
if (isset($_POST['remove_photo']) && $_POST['remove_photo'] === '1') {
    if (!empty($user['profile_picture'])) {
        $oldFile = __DIR__ . '/../..' . $user['profile_picture'];
        if (file_exists($oldFile)) unlink($oldFile);
    }
    update_profile_picture($userId, '');
    $_SESSION['user']['profile_picture'] = '';
} elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $file    = $_FILES['photo'];
    $maxSize = 5 * 1024 * 1024;

    if ($file['size'] > $maxSize) {
        $fail('File is too large. Maximum size is 5MB.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        $fail('Invalid upload.');
    }

    // Detect the real type by reading the file header, not the client-supplied MIME or extension.
    $extByType = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false || !isset($extByType[$imageInfo[2]])) {
        $fail('Invalid file type. Only JPG, PNG, and WEBP are allowed.');
    }

    $ext        = $extByType[$imageInfo[2]];
    $filename   = 'user_' . $userId . '_' . time() . '.' . $ext;
    $uploadDir  = __DIR__ . '/../../uploads/profiles/';
    $publicPath = '/uploads/profiles/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        if (!empty($user['profile_picture'])) {
            $oldFile = __DIR__ . '/../..' . $user['profile_picture'];
            if (file_exists($oldFile)) unlink($oldFile);
        }
        update_profile_picture($userId, $publicPath);
        $_SESSION['user']['profile_picture'] = $publicPath;
    } else {
        $fail('An error occurred while saving the photo.');
    }
}

// Optional password change
$currentPassword  = $_POST['current_password'] ?? '';
$newPassword      = $_POST['new_password'] ?? '';
$confirmPassword  = $_POST['confirm_password'] ?? '';
$changingPassword = $currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '';

if ($changingPassword) {
    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $fail('Fill in all three password fields to change your password.', 'password');
    }

    $fullUser = find_active_user_by_identifier($user['username']);
    if (!$fullUser || !password_verify($currentPassword, $fullUser['password_hash'])) {
        $fail('Current password is incorrect.', 'password');
    }

    if ($newPassword === $currentPassword) {
        $fail('New password must be different from the current one.', 'password');
    }

    if (strlen($newPassword) < 8) {
        $fail('New password must be at least 8 characters.', 'password');
    }

    if ($newPassword !== $confirmPassword) {
        $fail('New passwords do not match.', 'password');
    }
}

if (username_taken_by_other($userId, $username)) {
    $fail('This username is already taken.', 'username');
}
if (email_taken_by_other($userId, $email)) {
    $fail('This email is already in use.', 'email');
}

try {
    update_user_profile($userId, $username, $fullName, $email);

    if ($isTrainer) {
        update_trainer_bio($userId, $bio);
        set_trainer_attributes($userId, 'specialization', $specializations);
        set_trainer_attributes($userId, 'certification', $certifications);

        $_SESSION['user']['bio'] = $bio;
    }

    if ($changingPassword) {
        update_user_password($userId, password_hash($newPassword, PASSWORD_DEFAULT));
    }

    $_SESSION['user']['username'] = $username;
    $_SESSION['user']['full_name'] = $fullName;
    $_SESSION['user']['email']     = $email;

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully!']);
        exit;
    }

    flash_set('success', 'Profile updated successfully!');
} catch (PDOException $e) {
    $fail('An error occurred while updating your profile.');
}

redirect('/pages/users/profile.php');
