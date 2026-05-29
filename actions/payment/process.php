<?php
// actions/payment/process.php — Simulated payment processor (AJAX + fallback)

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';
require_once __DIR__ . '/../../includes/data.php';

require_login('/pages/auth/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/payment/');
}

$isAjax = isset($_POST['ajax']);

$fail = function (string $msg) use ($isAjax): never {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
    } else {
        flash_set('error', $msg);
        redirect('/pages/payment/');
    }
    exit;
};

csrf_verify();

function luhn_check(string $number): bool {
    $sum = 0; $isEven = false;
    for ($i = strlen($number) - 1; $i >= 0; $i--) {
        $digit = (int)$number[$i];
        if ($isEven) { $digit *= 2; if ($digit > 9) $digit -= 9; }
        $sum += $digit;
        $isEven = !$isEven;
    }
    return $sum % 10 === 0;
}

$user        = current_user();
$userId      = (int)$user['id'];
$currentPlan = $user['plan'] ?? 'none';

$plan             = $_POST['plan']             ?? '';
$paymentMethod    = $_POST['payment_method']    ?? 'card';
$changeMethodOnly = isset($_POST['change_method_only']) && $_POST['change_method_only'] === '1';

if (!$changeMethodOnly) {
    if (!in_array($plan, paid_user_plans(), true) || ($currentPlan !== 'none' && $plan === $currentPlan)) {
        $fail('Invalid plan selected.');
    }
}

$useSaved    = isset($_POST['use_saved']) && $_POST['use_saved'] === '1';
$isDowngrade = isset($_POST['is_downgrade']);

if ($useSaved && empty($user['payment_method'])) {
    $fail('No saved payment method on file. Please enter your payment details.');
}

if ($useSaved) {
    // No payment validation — using stored method
} elseif ($paymentMethod === 'mbway') {
    $phone = trim($_POST['mbway_phone'] ?? '');
    if (!preg_match('/^9\d{8}$/', $phone)) {
        $fail('Phone must be a valid Portuguese number (9XXXXXXXX).');
    }
    // Simulate decline whenever new payment details are entered
    if ($phone === '900000000') {
        $fail('Payment failed. Your MBWay request was declined.');
    }
} else {
    $cardNumber = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
    $cardName   = trim($_POST['card_name']   ?? '');
    $cardExpiry = trim($_POST['card_expiry'] ?? '');
    $cardCvv    = trim($_POST['card_cvv']    ?? '');

    if ($cardName === '')                                         { $fail('Cardholder name is required.'); }
    if (!preg_match('/^\d{16}$/', $cardNumber))                  { $fail('Card number must be 16 digits.'); }
    if (!luhn_check($cardNumber))                                 { $fail('Invalid card number.'); }
    if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $cardExpiry)) { $fail('Expiry must be in MM/YY format.'); }

    [$expMonth, $expYear] = explode('/', $cardExpiry);
    if ((int)$expYear + 2000 < (int)date('Y') ||
        ((int)$expYear + 2000 === (int)date('Y') && (int)$expMonth < (int)date('n'))) {
        $fail('This card has expired.');
    }

    if (!preg_match('/^\d{3,4}$/', $cardCvv)) { $fail('CVV must be 3 or 4 digits.'); }
    // Simulate decline whenever new payment details are entered
    if ($cardNumber === '4000000000000002') {
        $fail('Payment failed. Your card was declined.');
    }
}

if (!$changeMethodOnly) {
    update_user_plan($userId, $plan);
    $_SESSION['user']['plan'] = $plan;

    // Side-effects on downgrade
    $tiers = ['none' => 0, 'starter' => 1, 'pro' => 2, 'elite' => 3];
    if (($tiers[$currentPlan] ?? 0) > ($tiers[$plan] ?? 0)) {
        // Losing elite: cancel all future private bookings
        if (($tiers[$currentPlan] ?? 0) >= 3) {
            cancel_future_member_bookings($userId);
        }
    }
}

if (!$useSaved) {
    if ($paymentMethod === 'mbway') {
        $pmSummary = '9•••••' . substr($phone, -3);
    } else {
        $pmSummary = '•••• ' . substr($cardNumber, -4) . ' | ' . $cardExpiry;
    }
    save_payment_method($userId, $paymentMethod, $pmSummary);
    $_SESSION['user']['payment_method'] = $paymentMethod;
    $_SESSION['user']['payment_summary'] = $pmSummary;
}

if ($changeMethodOnly) {
    flash_set('success', 'Payment method updated.');
} else {
    $labels = ['starter' => 'Starter', 'pro' => 'Pro Member', 'elite' => 'Elite Club'];
    $msg    = $isDowngrade ? 'Plan changed to ' . $labels[$plan] . '.' : 'Plan upgraded to ' . $labels[$plan] . '!';
    flash_set('success', $msg);
}

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'redirect' => '/pages/users/profile.php']);
    exit;
}

redirect('/pages/users/profile.php');
