<?php
// payment.php — Membership plan selection and simulated payment

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';
require_once __DIR__ . '/includes/helpers.php';

require_role('member', '/index.php');

$pageTitle  = 'Choose a Plan | LTW Gym';
$activePage = 'payment';

$user         = current_user();
$currentPlan  = $user['plan'] ?? 'none';
$savedMethod  = $user['payment_method'] ?? null;
$savedSummary = $user['payment_summary'] ?? null;
$hasSaved     = $savedMethod !== null;

$plans = [
    'starter' => ['label' => 'Starter',    'price' => '€39', 'perks' => ['Basic Equipment Access', 'Standard Group Classes', 'Locker Room Access']],
    'pro'     => ['label' => 'Pro Member', 'price' => '€59', 'perks' => ['All Starter Benefits', 'Advanced Workshop Access', 'Personalised Goals Track']],
    'elite'   => ['label' => 'Elite Club', 'price' => '€99', 'perks' => ['Unlimited Access 24/7', 'Private Coaching Sessions', 'Premium Wellness Suite']],
];

$tiers = ['none' => 0, 'starter' => 1, 'pro' => 2, 'elite' => 3];

$selectedPlan = valid_filter($_GET['plan'] ?? '', ['starter', 'pro', 'elite']);
if ($selectedPlan === '') {
    foreach (array_keys($plans) as $key) {
        if (($tiers[$key] ?? 0) > ($tiers[$currentPlan] ?? 0)) {
            $selectedPlan = $key;
            break;
        }
    }
}
if ($selectedPlan === '') $selectedPlan = 'starter';

require __DIR__ . '/includes/header.php';
?>

<main class="container">
    <header class="page-header">
        <span class="badge">Membership</span>
        <h1>Choose your<br /><span>Plan</span></h1>
    </header>

    <!-- Plans grid -->
    <div class="grid mt-m">
        <?php foreach ($plans as $key => $plan):
            $isCurrent   = $key === $currentPlan;
            $isSelected  = $key === $selectedPlan;
            $isDowngrade = ($tiers[$key] ?? 0) < ($tiers[$currentPlan] ?? 0);
            $featured    = $currentPlan === 'none' ? $key === 'pro' : $isCurrent;
        ?>
            <article class="card card-centered <?= $featured ? 'card-featured' : '' ?> <?= $isSelected ? 'card-selected' : '' ?>"
                     data-plan-card="<?= $key ?>" data-plan-tier="<?= $tiers[$key] ?>">
                <h3 class="badge"><?= e($plan['label']) ?></h3>
                <p class="price-text"><?= e($plan['price']) ?><small>/mo</small></p>
                <ul>
                    <?php foreach ($plan['perks'] as $perk): ?>
                        <li><?= e($perk) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($isCurrent): ?>
                    <span class="status-badge status-available" style="display:block;text-align:center;margin-top:auto;">Current Plan</span>
                    <button type="button"
                            class="btn btn-outline btn-full current-plan-select-btn"
                            style="margin-top:.5rem;"
                            data-plan="<?= $key ?>"
                            data-label="<?= attr($plan['label']) ?>"
                            data-price="<?= attr($plan['price']) ?>">
                        Choose
                    </button>
                <?php else: ?>
                    <button type="button"
                            class="btn <?= $isSelected ? 'btn-primary' : 'btn-outline' ?> btn-full plan-select-btn"
                            data-plan="<?= $key ?>"
                            data-label="<?= attr($plan['label']) ?>"
                            data-price="<?= attr($plan['price']) ?>">
                        <?= $isSelected ? 'Selected' : 'Choose' ?>
                    </button>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($currentPlan !== 'none'): ?>
    <div class="mt-m" style="text-align:right;">
        <form action="/actions/cancel_plan.php" method="POST" style="display:inline;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline btn-sm"
                    onclick="return confirm('Cancel your current plan?')">
                Cancel Plan
            </button>
        </form>
    </div>
    <?php endif; ?>

    <?php $isInitialDowngrade = ($tiers[$selectedPlan] ?? 0) < ($tiers[$currentPlan] ?? 0); ?>

    <!-- Payment / confirmation card -->
    <div class="standalone-card-lg card mt-m"
         data-current-tier="<?= $tiers[$currentPlan] ?? 0 ?>"
         data-current-plan="<?= attr($currentPlan) ?>">
        <div class="card-header">
            <h2 class="card-title" id="form-title">
                <?= $isInitialDowngrade ? 'Confirm Downgrade' : 'Payment Details' ?>
            </h2>
            <span class="badge" id="selected-plan-badge">
                <?= e($plans[$selectedPlan]['label']) ?> — <?= e($plans[$selectedPlan]['price']) ?>/mo
            </span>
        </div>

        <p id="payment-error" class="form-error hidden" style="margin: 0 1.5rem;"></p>

        <!-- Downgrade confirmation (no payment needed) -->
        <div id="section-downgrade" class="<?= $isInitialDowngrade ? '' : 'hidden' ?>">
            <form action="/actions/process_payment.php" method="POST" id="downgrade-form">
                <?= csrf_field() ?>
                <input type="hidden" name="plan" id="downgrade-plan-input" value="<?= attr($selectedPlan) ?>">
                <input type="hidden" name="is_downgrade" value="1">
                <input type="hidden" name="use_saved" value="1">
                <?php if ($hasSaved): ?>
                <div class="card-body">
                    <p class="label">Saved Payment Method</p>
                    <p style="margin:0 0 .75rem;font-size:.9rem;"><?= e(ucfirst($savedMethod)) ?> — <strong><?= e($savedSummary) ?></strong></p>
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
            <form action="/actions/process_payment.php" method="POST" id="payment-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="plan" id="plan-input" value="<?= attr($selectedPlan) ?>">
                <input type="hidden" name="use_saved" id="use-saved-input" value="<?= $hasSaved ? '1' : '0' ?>">

                <?php if ($hasSaved): ?>
                <!-- Saved payment method -->
                <div id="saved-method-section" class="card-body">
                    <p class="label">Saved Payment Method</p>
                    <p style="margin:0 0 .75rem;font-size:.9rem;"><?= e(ucfirst($savedMethod)) ?> — <strong><?= e($savedSummary) ?></strong></p>
                    <button type="button" id="use-different-btn" class="btn btn-outline btn-sm">Change method</button>
                </div>
                <?php endif; ?>

                <!-- New payment fields (always in DOM; hidden when saved method is active) -->
                <div id="new-payment-fields"<?= $hasSaved ? ' class="hidden"' : '' ?>>
                    <?php if ($hasSaved): ?>
                    <div class="card-body" style="padding-bottom:0;">
                        <button type="button" id="use-saved-btn" class="btn btn-outline btn-sm">← Use saved method</button>
                    </div>
                    <?php endif; ?>
                    <div class="card-body">
                        <!-- Payment method toggle -->
                        <div class="input-group">
                            <p class="label">Payment Method</p>
                            <div style="display:flex;gap:.5rem;">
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
                            <div style="display:flex;gap:1rem;">
                                <div class="input-group" style="flex:1;">
                                    <label for="card_expiry" class="label">Expiry</label>
                                    <input type="text" id="card_expiry" name="card_expiry" class="input" autocomplete="cc-exp" placeholder="MM/YY" maxlength="5">
                                </div>
                                <div class="input-group" style="flex:1;">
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
                        Pay <?= e($plans[$selectedPlan]['price']) ?>/mo
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script src="/js/payment.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
