<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';

require_role('member', '/index.php');

$pageTitle  = 'Processing Payment | LTW Gym';
$activePage = '';

require __DIR__ . '/includes/header.php';
?>

<main class="standalone-page">
    <div class="standalone-card-lg card" style="text-align:center;">
        <div class="standalone-card-header">
            <span class="badge" id="proc-badge">Payment</span>
            <h1 id="proc-heading">Payment <span>Processing</span></h1>
        </div>
        <div class="card-body">

            <div id="state-processing">
                <div class="processing-spinner" style="margin-bottom:1rem;"></div>
                <p class="text-muted" id="processing-msg">Contacting your bank...</p>
            </div>

            <div id="state-success" class="hidden">
                <p style="font-size:2.5rem;color:var(--success);line-height:1;margin-bottom:.75rem;">✓</p>
                <p style="font-weight:700;margin-bottom:.25rem;" id="success-detail">Plan updated!</p>
                <p class="text-muted" style="font-size:.85rem;">Redirecting to your profile...</p>
            </div>

            <div id="state-error" class="hidden">
                <p style="font-size:2.5rem;color:var(--danger);line-height:1;margin-bottom:.75rem;">✗</p>
                <p style="font-weight:700;color:var(--danger);margin-bottom:1rem;" id="error-msg-el"></p>
                <a href="/payment.php" class="btn btn-outline btn-sm">Try again</a>
            </div>

        </div>
    </div>
</main>

<script>
(async () => {
    const pending = sessionStorage.getItem('pending_payment');
    if (!pending) { window.location.replace('/payment.php'); return; }
    sessionStorage.removeItem('pending_payment');

    const paymentData = JSON.parse(pending);

    const isChangeMethod = paymentData.change_method_only === '1';
    const isDowngrade    = paymentData.is_downgrade === '1';

    if (isChangeMethod) {
        document.getElementById('proc-badge').textContent       = 'Payment Method';
        document.getElementById('proc-heading').innerHTML       = 'Updating <span>Method</span>';
        document.getElementById('success-detail').textContent   = 'Payment method saved!';
    } else if (isDowngrade) {
        document.getElementById('proc-badge').textContent       = 'Plan Change';
        document.getElementById('proc-heading').innerHTML       = 'Changing <span>Plan</span>';
        document.getElementById('success-detail').textContent   = 'Plan changed!';
    }

    const formData = new FormData();
    for (const [k, v] of Object.entries(paymentData)) formData.append(k, v);
    formData.append('ajax', '1');

    const messages = isChangeMethod
        ? ['Saving your payment method...']
        : isDowngrade
        ? ['Processing your request...', 'Updating your plan...']
        : ['Contacting your bank...', 'Verifying payment details...', 'Confirming your plan...'];

    let msgIdx = 0;
    const msgEl  = document.getElementById('processing-msg');
    const ticker = setInterval(() => {
        msgIdx++;
        if (msgIdx < messages.length) msgEl.textContent = messages[msgIdx];
        else clearInterval(ticker);
    }, 900);

    const startTime = Date.now();

    let data;
    try {
        const r = await fetch('/actions/process_payment.php', { method: 'POST', body: formData });
        data = await r.json();
    } catch {
        data = { success: false, message: 'Something went wrong. Please try again.' };
    }

    // Ensure the spinner is visible for at least 2.7 s
    const elapsed   = Date.now() - startTime;
    const remaining = Math.max(0, 2700 - elapsed);

    setTimeout(() => {
        clearInterval(ticker);
        document.getElementById('state-processing').classList.add('hidden');

        if (data.success) {
            document.getElementById('state-success').classList.remove('hidden');
            setTimeout(() => window.location.href = data.redirect ?? '/profile.php', 2000);
        } else {
            document.getElementById('state-error').classList.remove('hidden');
            document.getElementById('error-msg-el').textContent = data.message;
        }
    }, remaining);
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
