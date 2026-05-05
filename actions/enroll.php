<?php
// actions/enroll.php — POST handler for class enrollment

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/data.php';

require_login();
if (current_role() !== 'member') {
    flash_set('error', 'Only members can book classes.');
    redirect('/classes.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Invalid request method.');
    redirect('/classes.php');
}

csrf_verify();

$class_id = (int)($_POST['class_id'] ?? 0);
$user_id  = current_user()['id'];

$redirect = $_POST['redirect_to'] ?? '/dashboard.php';
if (!str_starts_with($redirect, '/')) {
    $redirect = '/dashboard.php';
}

if ($class_id <= 0) {
    flash_set('error', 'Invalid class selected.');
    redirect($redirect);
}

try {
    $result = book_member_class((int)$user_id, $class_id);

    if (!$result['success']) {
        if ($result['reason'] === 'duplicate') {
            flash_set('error', 'You are already enrolled or waitlisted for this class.');
        } else {
            flash_set('error', 'This class is no longer available.');
        }

        redirect($redirect);
    }

    flash_set('success', $result['status'] === 'enrolled'
        ? 'Successfully booked the class!'
        : 'Class is full. You have been added to the waitlist.'
    );
} catch (Throwable $e) {
    flash_set('error', 'An error occurred while booking the class.');
}

redirect($redirect);
