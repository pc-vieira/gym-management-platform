<?php
// actions/update_profile.php

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/data.php';

require_login('/auth/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/profile.php');
}

// Check if file upload exceeded post_max_size (which clears $_POST and $_FILES)
if (empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > 0) {
    flash_set('error', 'The uploaded file is too large. Please select a smaller image.');
    redirect('/profile.php');
}

csrf_verify();

$user = current_user();
$userId = (int)$user['id'];

$username = trim($_POST['username'] ?? '');
$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');

if ($username === '' || $fullName === '' || $email === '') {
    flash_set('error', 'All fields are required.');
    redirect('/profile.php');
}

// Basic email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash_set('error', 'Invalid email address.');
    redirect('/profile.php');
}

// Handle optional photo upload
if (isset($_POST['remove_photo']) && $_POST['remove_photo'] === '1') {
    if (!empty($user['profile_picture'])) {
        $oldFile = __DIR__ . '/..' . $user['profile_picture'];
        if (file_exists($oldFile)) {
            unlink($oldFile);
        }
    }
    update_profile_picture($userId, '');
    $_SESSION['user']['profile_picture'] = '';
} elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['photo'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowedTypes, true)) {
        flash_set('error', 'Invalid file type. Only JPG, PNG, WEBP, and GIF are allowed.');
        redirect('/profile.php');
    }

    if ($file['size'] > $maxSize) {
        flash_set('error', 'File is too large. Maximum size is 5MB.');
        redirect('/profile.php');
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'user_' . $userId . '_' . time() . '.' . $ext;
    $uploadDir = __DIR__ . '/../uploads/profiles/';
    $uploadPath = $uploadDir . $filename;
    $publicPath = '/uploads/profiles/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        if (!empty($user['profile_picture'])) {
            $oldFile = __DIR__ . '/..' . $user['profile_picture'];
            if (file_exists($oldFile)) {
                unlink($oldFile);
            }
        }
        update_profile_picture($userId, $publicPath);
        $_SESSION['user']['profile_picture'] = $publicPath;
    } else {
        flash_set('error', 'An error occurred while saving the photo.');
        redirect('/profile.php');
    }
}

try {
    update_user_profile($userId, $username, $fullName, $email);
    
    // Update session
    $_SESSION['user']['username'] = $username;
    $_SESSION['user']['full_name'] = $fullName;
    $_SESSION['user']['email'] = $email;
    
    flash_set('success', 'Profile updated successfully!');
} catch (PDOException $e) {
    // Basic error handling for duplicate email/username
    if (strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
        flash_set('error', 'Username or email already in use.');
    } else {
        flash_set('error', 'An error occurred while updating your profile.');
    }
}

redirect('/profile.php');
