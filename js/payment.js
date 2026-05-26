document.addEventListener('DOMContentLoaded', () => {
    const planInput    = document.getElementById('plan-input');
    const planBadge    = document.getElementById('selected-plan-badge');
    const payBtn       = document.getElementById('pay-btn');
    const errorEl      = document.getElementById('payment-error');
    const cardNumber   = document.getElementById('card_number');
    const cardExpiry   = document.getElementById('card_expiry');
    const methodInput  = document.getElementById('payment-method-input');
    const fieldsCard   = document.getElementById('fields-card');
    const fieldsMbway  = document.getElementById('fields-mbway');

    // ─── Plan card selection ──────────────────────────────────────

    const containerEl = document.querySelector('main.container');
    const isGuest = containerEl && containerEl.dataset.guest === '1';

    if (isGuest) {
        document.querySelectorAll('[data-plan-card]').forEach(card => {
            card.style.cursor = 'pointer';
            card.addEventListener('click', () => {
                const plan = card.dataset.planCard;
                window.location.href = `/pages/auth/register.php?plan=${plan}`;
            });
        });
        return;
    }

    const formCard    = document.querySelector('[data-current-tier]');
    const currentTier = parseInt(formCard?.dataset.currentTier ?? '0', 10);
    const currentPlan = formCard?.dataset.currentPlan ?? '';
    const sectionPay  = document.getElementById('section-payment');
    const sectionDown = document.getElementById('section-downgrade');
    const formTitle   = document.getElementById('form-title');

    // Make the entire card clickable
    document.querySelectorAll('[data-plan-card]').forEach(card => {
        card.style.cursor = 'pointer';
        card.addEventListener('click', (e) => {
            if (e.target.closest('.btn')) return;
            const btn = card.querySelector('.plan-select-btn, .current-plan-select-btn');
            btn?.click();
        });
    });

    document.querySelectorAll('.plan-select-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const plan      = btn.dataset.plan;
            const card      = btn.closest('[data-plan-card]');
            const isAlreadySelected = card.classList.contains('card-selected');

            if (isAlreadySelected) {
                // Deselect plan
                planInput.value = '';
                document.getElementById('downgrade-plan-input').value = '';
                planBadge.textContent = '';
                
                card.classList.remove('card-selected');
                
                // Revert all buttons to default state
                document.querySelectorAll('.plan-select-btn').forEach(b => {
                    b.textContent = b.dataset.cta || 'Choose';
                    const isDefaultPrimary = (currentPlan === 'none' && b.dataset.plan === 'pro');
                    b.classList.toggle('btn-primary', isDefaultPrimary);
                    b.classList.toggle('btn-outline', !isDefaultPrimary);
                });

                const container = document.getElementById('payment-details-container');
                if (container) {
                    container.classList.add('hidden');
                }
                return;
            }

            exitChangeMethodMode();

            const label     = btn.dataset.label;
            const price     = btn.dataset.price;
            const planTier  = parseInt(card.dataset.planTier ?? '0', 10);
            const isDowngrade = planTier < currentTier;

            planInput.value = plan;
            document.getElementById('downgrade-plan-input').value = plan;
            planBadge.textContent = `${label} — ${price}/mo`;
            if (payBtn) payBtn.textContent = `Pay ${price}/mo`;

            sectionPay.classList.toggle('hidden',  isDowngrade);
            sectionDown.classList.toggle('hidden', !isDowngrade);
            formTitle.textContent = isDowngrade ? 'Confirm Downgrade' : 'Payment Details';

            document.querySelectorAll('[data-plan-card]').forEach(c => c.classList.remove('card-selected'));
            card.classList.add('card-selected');

            document.querySelectorAll('.plan-select-btn').forEach(b => {
                const isThis = b.dataset.plan === plan;
                b.textContent = isThis ? 'Selected' : (b.dataset.cta || 'Choose');
                b.classList.toggle('btn-primary', isThis);
                b.classList.toggle('btn-outline',  !isThis);
            });

            const curPlanBtn = document.querySelector('.current-plan-select-btn');
            if (curPlanBtn) {
                curPlanBtn.textContent = 'Choose';
                curPlanBtn.classList.remove('btn-primary');
                curPlanBtn.classList.add('btn-outline');
            }

            errorEl.classList.add('hidden');

            const container = document.getElementById('payment-details-container');
            if (container) {
                container.classList.remove('hidden');
                container.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    document.querySelector('.current-plan-select-btn')?.addEventListener('click', function () {
        const card = this.closest('[data-plan-card]');
        const isAlreadySelected = card.classList.contains('card-selected');

        if (isAlreadySelected) {
            // Deselect
            isCurrentPlanMode = false;
            removeInjectedFlags();
            card.classList.remove('card-selected');
            
            // Revert all buttons to default state
            document.querySelectorAll('.plan-select-btn').forEach(b => {
                b.textContent = b.dataset.cta || 'Choose';
                const isDefaultPrimary = (currentPlan === 'none' && b.dataset.plan === 'pro');
                b.classList.toggle('btn-primary', isDefaultPrimary);
                b.classList.toggle('btn-outline', !isDefaultPrimary);
            });

            this.textContent = this.dataset.cta || 'Choose';
            this.classList.remove('btn-primary');
            this.classList.add('btn-outline');

            const container = document.getElementById('payment-details-container');
            if (container) {
                container.classList.add('hidden');
            }
            return;
        }

        isCurrentPlanMode = true;
        removeInjectedFlags();
        injectFlag('change_method_only', 'injected-change-method-only');

        document.querySelectorAll('.plan-select-btn').forEach(b => {
            const tier = parseInt(b.closest('[data-plan-card]').dataset.planTier, 10);
            b.textContent = b.dataset.cta || 'Choose';
            b.classList.remove('btn-primary');
            b.classList.add('btn-outline');
        });

        this.textContent = 'Selected';
        this.classList.remove('btn-outline');
        this.classList.add('btn-primary');

        formTitle.textContent = 'Payment Details';
        planBadge.textContent = `${this.dataset.label} — ${this.dataset.price}/mo`;
        planBadge.classList.remove('hidden');
        sectionDown.classList.add('hidden');
        sectionPay.classList.remove('hidden');

        if (hasSaved) {
            if (savedMethodSection) savedMethodSection.classList.remove('hidden');
            if (newPaymentFields)   newPaymentFields.classList.add('hidden');
            if (useSavedInput)      useSavedInput.value = '1';
            if (payBtn)             payBtn.classList.add('hidden');
        } else {
            if (payBtn) { payBtn.classList.remove('hidden'); payBtn.textContent = 'Save Method'; }
        }

        document.querySelectorAll('[data-plan-card]').forEach(c => c.classList.remove('card-selected'));
        card.classList.add('card-selected');

        const container = document.getElementById('payment-details-container');
        if (container) {
            container.classList.remove('hidden');
        }

        formCard?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        errorEl.classList.add('hidden');
    });

    // ─── Change method mode ───────────────────────────────────────

    let isCurrentPlanMode = false;

    const useSavedInput      = document.getElementById('use-saved-input');
    const savedMethodSection = document.getElementById('saved-method-section');
    const newPaymentFields   = document.getElementById('new-payment-fields');
    const hasSaved           = savedMethodSection !== null;

    function injectFlag(name, id) {
        if (document.getElementById(id)) return;
        const el = document.createElement('input');
        el.type = 'hidden'; el.name = name; el.id = id; el.value = '1';
        document.getElementById('payment-form').appendChild(el);
    }

    function enterChangeMethodMode(mode) {
        // mode: 'downgrade' | 'standalone'
        removeInjectedFlags();

        if (mode === 'downgrade') {
            injectFlag('is_downgrade', 'injected-is-downgrade');
            formTitle.textContent = 'Downgrade + Change Method';
            if (payBtn) payBtn.textContent = 'Update Method';
        } else {
            injectFlag('change_method_only', 'injected-change-method-only');
            formTitle.textContent = 'Change Payment Method';
            planBadge.classList.add('hidden');
            if (payBtn) payBtn.textContent = 'Save Method';
        }

        sectionDown.classList.add('hidden');
        sectionPay.classList.remove('hidden');
        if (savedMethodSection) savedMethodSection.classList.add('hidden');
        if (newPaymentFields)   newPaymentFields.classList.remove('hidden');
        if (useSavedInput)      useSavedInput.value = '0';

        if (mode === 'standalone' && currentPlan) {
            document.querySelectorAll('[data-plan-card]').forEach(c => c.classList.remove('card-selected'));
            document.querySelector(`[data-plan-card="${currentPlan}"]`)?.classList.add('card-selected');
        }

        formCard?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        errorEl.classList.add('hidden');
    }

    function removeInjectedFlags() {
        document.getElementById('injected-is-downgrade')?.remove();
        document.getElementById('injected-change-method-only')?.remove();
    }

    function exitChangeMethodMode() {
        isCurrentPlanMode = false;
        removeInjectedFlags();
        planBadge.classList.remove('hidden');
        if (payBtn) payBtn.classList.remove('hidden');
        if (hasSaved) {
            if (savedMethodSection) savedMethodSection.classList.remove('hidden');
            if (newPaymentFields)   newPaymentFields.classList.add('hidden');
            if (useSavedInput)      useSavedInput.value = '1';
        }
    }

    document.getElementById('downgrade-change-method-btn')?.addEventListener('click', () => enterChangeMethodMode('downgrade'));
    document.getElementById('change-method-btn')?.addEventListener('click',           () => enterChangeMethodMode('standalone'));

    // ─── Saved method toggle ──────────────────────────────────────

    document.getElementById('use-different-btn')?.addEventListener('click', () => {
        if (savedMethodSection) savedMethodSection.classList.add('hidden');
        if (newPaymentFields)   newPaymentFields.classList.remove('hidden');
        if (useSavedInput)      useSavedInput.value = '0';
        if (isCurrentPlanMode && payBtn) {
            payBtn.classList.remove('hidden');
            payBtn.textContent = 'Save Method';
        }
    });

    document.getElementById('use-saved-btn')?.addEventListener('click', () => {
        removeInjectedFlags();
        if (savedMethodSection) savedMethodSection.classList.remove('hidden');
        if (newPaymentFields)   newPaymentFields.classList.add('hidden');
        if (useSavedInput)      useSavedInput.value = '1';

        if (isCurrentPlanMode) {
            injectFlag('change_method_only', 'injected-change-method-only');
            if (payBtn) payBtn.classList.add('hidden');
        } else {
            if (payBtn) {
                payBtn.classList.remove('hidden');
                payBtn.textContent = `Pay ${planBadge.textContent.split('—')[1]?.trim() ?? ''}`;
            }
        }
    });

    // ─── Payment method toggle ────────────────────────────────────

    document.querySelectorAll('.method-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const method = btn.dataset.method;
            methodInput.value = method;

            document.querySelectorAll('.method-btn').forEach(b => {
                b.classList.toggle('btn-primary', b.dataset.method === method);
                b.classList.toggle('btn-outline',  b.dataset.method !== method);
            });

            fieldsCard.classList.toggle('hidden',  method !== 'card');
            fieldsMbway.classList.toggle('hidden', method !== 'mbway');
        });
    });

    // ─── Card number formatting ───────────────────────────────────

    cardNumber.addEventListener('input', () => {
        const digits = cardNumber.value.replace(/\D/g, '').slice(0, 16);
        cardNumber.value = digits.replace(/(.{4})/g, '$1 ').trimEnd();
    });

    cardExpiry.addEventListener('input', () => {
        let val = cardExpiry.value.replace(/\D/g, '').slice(0, 4);
        if (val.length >= 3) val = val.slice(0, 2) + '/' + val.slice(2);
        cardExpiry.value = val;
    });

    // ─── Form validation ──────────────────────────────────────────

    function luhnCheck(number) {
        let sum = 0, isEven = false;
        for (let i = number.length - 1; i >= 0; i--) {
            let digit = parseInt(number[i], 10);
            if (isEven) { digit *= 2; if (digit > 9) digit -= 9; }
            sum += digit;
            isEven = !isEven;
        }
        return sum % 10 === 0;
    }

    function showError(msg) {
        errorEl.textContent = msg;
        errorEl.classList.remove('hidden');
        errorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function serializeForm(form) {
        const data = {};
        for (const [k, v] of new FormData(form).entries()) data[k] = v;
        return data;
    }

    document.getElementById('payment-form').addEventListener('submit', e => {
        e.preventDefault();
        errorEl.classList.add('hidden');

        if (!useSavedInput || useSavedInput.value !== '1') {
            const method = methodInput.value;

            if (method === 'card') {
                const name   = document.getElementById('card_name').value.trim();
                const number = cardNumber.value.replace(/\s/g, '');
                const expiry = cardExpiry.value;
                const cvv    = document.getElementById('card_cvv').value.trim();

                if (!name)                                      { showError('Cardholder name is required.'); return; }
                if (!/^\d{16}$/.test(number))                   { showError('Card number must be 16 digits.'); return; }
                if (!luhnCheck(number))                         { showError('Invalid card number.'); return; }
                if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(expiry)) { showError('Expiry must be in MM/YY format.'); return; }

                const [mm, yy] = expiry.split('/').map(Number);
                const now = new Date();
                if (yy < now.getFullYear() % 100 || (yy === now.getFullYear() % 100 && mm < now.getMonth() + 1)) {
                    showError('This card has expired.'); return;
                }

                if (!/^\d{3,4}$/.test(cvv)) { showError('CVV must be 3 or 4 digits.'); return; }
            } else {
                const phone = document.getElementById('mbway_phone').value.trim();
                if (!/^9\d{8}$/.test(phone)) { showError('Phone must be a valid Portuguese number (9XXXXXXXX).'); return; }
            }
        }

        sessionStorage.setItem('pending_payment', JSON.stringify(serializeForm(e.target)));
        window.location.href = '/pages/payment/processing.php';
    });

    // ─── Downgrade form ───────────────────────────────────────────

    document.getElementById('downgrade-form')?.addEventListener('submit', e => {
        e.preventDefault();
        sessionStorage.setItem('pending_payment', JSON.stringify(serializeForm(e.target)));
        window.location.href = '/pages/payment/processing.php';
    });
});
