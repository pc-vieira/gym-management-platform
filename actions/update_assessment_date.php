<?php
// actions/update_assessment_date.php
// POST handler to update the date of a physical assessment (trainer only)

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/data.php';

require_login();

if (current_role() !== 'trainer') {
    flash_set('error', 'Unauthorized. Only trainers can modify assessments.');
    redirect('/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Invalid request method.');
    redirect('/physical_assessments.php');
}

csrf_verify();

$trainerId    = (int)current_user()['id'];
$assessmentId = (int)($_POST['assessment_id'] ?? 0);
$memberId     = (int)($_POST['member_id'] ?? 0);
$date         = trim($_POST['assessment_date'] ?? '');

if ($assessmentId <= 0 || $memberId <= 0 || $date === '') {
    flash_set('error', 'Invalid request parameters.');
    redirect('/physical_assessments.php?member_id=' . $memberId);
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    flash_set('error', 'Invalid date format. Use YYYY-MM-DD.');
    redirect('/physical_assessments.php?member_id=' . $memberId);
}

// Update the assessment date securely
$updated = update_assessment_date_for_trainer($assessmentId, $trainerId, $date);

if ($updated) {
    flash_set('success', 'Assessment date updated successfully.');
} else {
    flash_set('error', 'Unauthorized or assessment not found.');
}

redirect('/physical_assessments.php?member_id=' . $memberId);
