<?php
// actions/assessments/add.php — POST handler to add or update physical assessments

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/data.php';

require_login();

if (current_role() !== 'trainer') {
    flash_set('error', 'Unauthorized. Only trainers can add assessments.');
    redirect('/pages/dashboard/');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Invalid request method.');
    redirect('/pages/assessments/list.php');
}

csrf_verify();

$trainerId = (int)current_user()['id'];
$memberId  = (int)($_POST['member_id'] ?? 0);
$assessmentId = (int)($_POST['assessment_id'] ?? 0);
$date      = trim($_POST['assessment_date'] ?? '');
$weight    = (float)($_POST['weight'] ?? 0.0);
$bodyFat   = (float)($_POST['body_fat_percent'] ?? 0.0);
$muscle    = (float)($_POST['muscle_mass'] ?? 0.0);
$height    = (float)($_POST['height'] ?? 0.0);
$notes     = trim($_POST['notes'] ?? '');

if ($date === '') {
    $date = date('Y-m-d');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    flash_set('error', 'Invalid date format. Use YYYY-MM-DD.');
    redirect('/pages/assessments/list.php?member_id=' . $memberId);
}
if ($date > date('Y-m-d')) {
    flash_set('error', 'Assessment date cannot be in the future.');
    redirect('/pages/assessments/list.php?member_id=' . $memberId);
}

if ($memberId <= 0 || $weight <= 0 || $bodyFat <= 0 || $muscle <= 0 || $height <= 0) {
    flash_set('error', 'Please fill all numeric fields with valid positive values.');
    redirect('/pages/assessments/list.php?member_id=' . $memberId);
}

// Check authorization (must be one of the trainer's members)
$members = get_trainer_members($trainerId);
$authorized = false;
foreach ($members as $m) {
    if ((int)$m['id'] === $memberId) {
        $authorized = true;
        break;
    }
}

if (!$authorized) {
    flash_set('error', 'Unauthorized. This member is not in any of your classes.');
    redirect('/pages/assessments/list.php');
}

try {
    if ($assessmentId > 0) {
        $updated = update_physical_assessment_for_trainer($assessmentId, $trainerId, $date, $weight, $bodyFat, $muscle, $height, $notes);
        if ($updated) {
            flash_set('success', 'Physical assessment updated successfully.');
        } else {
            flash_set('error', 'Unauthorized or assessment not found.');
        }
    } else {
        add_physical_assessment($memberId, $trainerId, $date, $weight, $bodyFat, $muscle, $height, $notes);
        flash_set('success', 'Physical assessment recorded successfully.');
    }
} catch (Throwable $e) {
    flash_set('error', 'An error occurred while saving the assessment.');
}

redirect('/pages/assessments/list.php?member_id=' . $memberId);
