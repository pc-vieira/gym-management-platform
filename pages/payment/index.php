<?php
// payment.php — Membership plan selection and simulated payment

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';

if (is_logged_in() && current_role() !== 'member') {
    redirect('/index.php?error=unauthorized');
}

$pageTitle  = 'Choose a Plan | LTW Gym';
$activePage = 'payment';

$user         = current_user();
$currentPlan  = $user ? ($user['plan'] ?? 'none') : 'none';
$savedMethod  = $user ? ($user['payment_method'] ?? null) : null;
$savedSummary = $user ? ($user['payment_summary'] ?? null) : null;
$hasSaved     = $savedMethod !== null;

$plans = [
    'starter' => ['label' => 'Starter',    'price' => '€39', 'perks' => ['Basic Equipment Access', 'Standard Group Classes', 'Locker Room Access'],           'cta' => 'Choose Plan'],
    'pro'     => ['label' => 'Pro Member', 'price' => '€59', 'perks' => ['All Starter Benefits', 'Advanced Workshop Access', 'Personalised Goals Track'],      'cta' => 'Most Popular'],
    'elite'   => ['label' => 'Elite Club', 'price' => '€99', 'perks' => ['Unlimited Access 24/7', 'Private Coaching Sessions', 'Premium Wellness Suite'],      'cta' => 'Go Elite'],
];

$tiers = ['none' => 0, 'starter' => 1, 'pro' => 2, 'elite' => 3];

$selectedPlan = valid_filter($_GET['plan'] ?? '', ['starter', 'pro', 'elite']);

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="container" <?= !is_logged_in() ? 'data-guest="1"' : '' ?>>
    <header class="page-header">
        <span class="badge">Membership</span>
        <h1>Choose your<br /><span>Plan</span></h1>
    </header>

    <!-- Plans grid -->
    <ul class="grid mt-m" role="list">
        <?php foreach ($plans as $key => $plan):
            $isCurrent   = $key === $currentPlan;
            $isSelected  = $key === $selectedPlan;
            $isDowngrade = ($tiers[$key] ?? 0) < ($tiers[$currentPlan] ?? 0);
            $featured    = $currentPlan === 'none' ? $key === 'pro' : $isCurrent;
            $btnClass    = $isSelected ? 'btn-primary' : ($featured ? 'btn-primary' : 'btn-outline');
        ?>
            <li>
                <article class="card card-centered <?= $featured ? 'card-featured' : '' ?> <?= $isSelected ? 'card-selected' : '' ?>"
                         data-plan-card="<?= $key ?>" data-plan-tier="<?= $tiers[$key] ?>">
                    <h3 class="card-title"><?= e($plan['label']) ?></h3>
                    <p class="price-text"><?= e($plan['price']) ?><small>/mo</small></p>
                    <ul>
                        <?php foreach ($plan['perks'] as $perk): ?>
                            <li><?= e($perk) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($isCurrent): ?>
                        <span class="status-badge status-available card-plan-status">Current Plan</span>
                        <button type="button"
                                class="btn btn-outline btn-full mt-xs current-plan-select-btn"
                                data-plan="<?= $key ?>"
                                data-label="<?= attr($plan['label']) ?>"
                                data-price="<?= attr($plan['price']) ?>"
                                data-cta="Choose">
                            Choose
                        </button>
                    <?php else: ?>
                        <button type="button"
                                class="btn <?= $btnClass ?> btn-full plan-select-btn"
                                data-plan="<?= $key ?>"
                                data-label="<?= attr($plan['label']) ?>"
                                data-price="<?= attr($plan['price']) ?>"
                                data-cta="<?= attr($plan['cta']) ?>">
                            <?= $isSelected ? 'Selected' : e($plan['cta']) ?>
                        </button>
                    <?php endif; ?>
                </article>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($currentPlan !== 'none'): ?>
    <form action="/actions/payment/cancel_plan.php" method="POST" class="text-right mt-m">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline btn-sm"
                onclick="return confirm('Cancel your current plan?')">
            Cancel Plan
        </button>
    </form>
    <?php endif; ?>

    <?php $isInitialDowngrade = $selectedPlan !== '' && ($tiers[$selectedPlan] ?? 0) < ($tiers[$currentPlan] ?? 0); ?>

    <?php if (is_logged_in()): ?>
    <!-- Payment / confirmation card -->
    <div id="payment-details-container" class="standalone-card-lg card mt-m <?= ($selectedPlan === '') ? 'hidden' : '' ?>"
         data-current-tier="<?= $tiers[$currentPlan] ?? 0 ?>"
         data-current-plan="<?= attr($currentPlan) ?>">
        <div class="card-header">
            <h2 class="card-title" id="form-title">
                <?= $isInitialDowngrade ? 'Confirm Downgrade' : 'Payment Details' ?>
            </h2>
            <span class="badge" id="selected-plan-badge">
                <?= $selectedPlan !== '' ? e($plans[$selectedPlan]['label']) . ' — ' . e($plans[$selectedPlan]['price']) . '/mo' : '' ?>
            </span>
        </div>

        <p id="payment-error" class="form-error card-inset-error hidden"></p>

        <!-- Downgrade confirmation (no payment needed) -->
        <div id="section-downgrade" class="<?= $isInitialDowngrade ? '' : 'hidden' ?>">
            <form action="/actions/payment/process.php" method="POST" id="downgrade-form">
                <?= csrf_field() ?>
                <input type="hidden" name="plan" id="downgrade-plan-input" value="<?= attr($selectedPlan) ?>">
                <input type="hidden" name="is_downgrade" value="1">
                <input type="hidden" name="use_saved" value="1">
                <?php if ($hasSaved): ?>
                <div class="card-body">
                    <span class="label">Saved Payment Method</span>
                    <p class="text-muted"><?= e(ucfirst($savedMethod)) ?> — <strong><?= e($savedSummary) ?></strong></p>
                    <button type="button" id="downgrade-change-method-btn" class="btn btn-outline btn-sm">Change method</button>
                </div>
                <?php endif; ?>
                <div class="card-body">
                    <p class="text-muted">You're switching to a lower plan. No payment is needed — your new plan takes effect immediately.</p>
                </div>
                <div class="card-body">
                    <button type="submit" class="btn btn-primary btn-sm" id="confirm-downgrade-btn">Confirm Downgrade</button>
                </div>
            </form>
        </div>

        <!-- Payment form (upgrades / new plan) -->
        <div id="section-payment" class="<?= $isInitialDowngrade ? 'hidden' : '' ?>">
            <form action="/actions/payment/process.php" method="POST" id="payment-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="plan" id="plan-input" value="<?= attr($selectedPlan) ?>">
                <input type="hidden" name="use_saved" id="use-saved-input" value="<?= $hasSaved ? '1' : '0' ?>">

                <?php if ($hasSaved): ?>
                <!-- Saved payment method -->
                <div id="saved-method-section" class="card-body">
                    <span class="label">Saved Payment Method</span>
                    <p class="text-muted"><?= e(ucfirst($savedMethod)) ?> — <strong><?= e($savedSummary) ?></strong></p>
                    <button type="button" id="use-different-btn" class="btn btn-outline btn-sm">Change method</button>
                </div>
                <?php endif; ?>

                <!-- New payment fields (always in DOM; hidden when saved method is active) -->
                <div id="new-payment-fields"<?= $hasSaved ? ' class="hidden"' : '' ?>>
                    <?php if ($hasSaved): ?>
                    <div class="card-body">
                        <button type="button" id="use-saved-btn" class="btn btn-outline btn-sm">← Use saved method</button>
                    </div>
                    <?php endif; ?>
                    <div class="card-body">
                        <!-- Payment method toggle -->
                        <div class="input-group">
                            <span class="label">Payment Method</span>
                            <div class="btn-row">
                                <button type="button" class="btn btn-primary btn-sm method-btn" data-method="card">Credit / Debit Card</button>
                                <button type="button" class="btn btn-outline btn-sm method-btn" data-method="mbway">MBWay</button>
                            </div>
                            <input type="hidden" name="payment_method" id="payment-method-input" value="card">
                        </div>

                        <!-- Card fields -->
                        <div id="fields-card">
                            <div class="input-group">
                                <label for="card_name" class="label">Cardholder Name</label>
                                <input type="text" id="card_name" name="card_name" class="input" autocomplete="cc-name" placeholder="Name on card">
                            </div>
                            <div class="input-group">
                                <label for="card_number" class="label">Card Number</label>
                                <input type="text" id="card_number" name="card_number" class="input" autocomplete="cc-number" placeholder="0000 0000 0000 0000" maxlength="19">
                                <small class="text-muted">Test fail: 4000 0000 0000 0002</small>
                            </div>
                            <div class="expiry-cvv-row">
                                <div class="input-group">
                                    <label for="card_expiry" class="label">Expiry</label>
                                    <input type="text" id="card_expiry" name="card_expiry" class="input" autocomplete="cc-exp" placeholder="MM/YY" maxlength="5">
                                </div>
                                <div class="input-group">
                                    <label for="card_cvv" class="label">CVV</label>
                                    <input type="text" id="card_cvv" name="card_cvv" class="input" autocomplete="cc-csc" placeholder="123" maxlength="4">
                                </div>
                            </div>
                        </div>

                        <!-- MBWay fields -->
                        <div id="fields-mbway" class="hidden">
                            <div class="input-group">
                                <label for="mbway_phone" class="label">Phone Number</label>
                                <input type="tel" id="mbway_phone" name="mbway_phone" class="input" placeholder="9XXXXXXXX" maxlength="9">
                                <small class="text-muted">Portuguese number starting with 9 (9 digits). Test fail: 900000000</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <button type="submit" class="btn btn-primary btn-sm" id="pay-btn">
                        Pay <?= $selectedPlan !== '' ? e($plans[$selectedPlan]['price']) . '/mo' : '' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</main>

<script src="/js/payment.js"></script>
<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>
