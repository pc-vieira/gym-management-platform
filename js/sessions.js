(function () {
    'use strict';

    function escHtml(str) {
        const d = document.createElement('div');
        d.textContent = String(str ?? '');
        return d.innerHTML;
    }

    function showFlash(type, message) {
        document.getElementById('js-flash')?.remove();
        const el = document.createElement('div');
        el.id = 'js-flash';
        el.className = `flash flash--${type}`;
        el.setAttribute('role', 'alert');
        el.innerHTML = `<div class="container">${escHtml(message)}</div>`;
        document.querySelector('header.header').insertAdjacentElement('afterend', el);
        setTimeout(() => {
            el.style.transition = 'opacity 0.4s ease-out';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        }, 3500);
    }

    const STATUS_CLASSES = {
        confirmed: 'status-available',
        cancelled: 'status-maintenance',
        pending:   'status-waitlist',
        completed: 'status-in-use',
    };

    document.addEventListener('submit', function (e) {
        const form = e.target.closest('form[action="/actions/sessions/update.php"]');
        if (!form) return;

        const confirmMsg = form.dataset.confirm;
        if (confirmMsg && !confirm(confirmMsg)) {
            e.preventDefault();
            return;
        }

        e.preventDefault();

        const csrfToken = form.querySelector('[name="csrf_token"]').value;
        const bookingId = form.querySelector('[name="booking_id"]').value;
        const newStatus = form.querySelector('[name="status"]').value;

        fetch('/actions/sessions/update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new URLSearchParams({ csrf_token: csrfToken, booking_id: bookingId, status: newStatus }),
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { showFlash('error', data.message || 'Something went wrong.'); return; }

            const row = form.closest('tr');

            // Update data-status for table filter
            row.dataset.status = newStatus;

            // Update status badge
            const badge = row.querySelector('.status-badge');
            if (badge) {
                badge.className = `status-badge ${STATUS_CLASSES[newStatus] ?? ''}`;
                badge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
            }

            // Update action buttons
            const actionsEl = row.querySelector('.card-actions') ?? (() => {
                const tds = row.querySelectorAll('td');
                return tds[tds.length - 1] ?? null;
            })();

            if (actionsEl) {
                if (newStatus === 'confirmed') {
                    // Trainer confirmed a pending booking — show Cancel button
                    actionsEl.innerHTML = `
                        <form action="/actions/sessions/update.php" method="POST"
                              data-confirm="Cancel this booking?">
                            <input type="hidden" name="csrf_token" value="${escHtml(csrfToken)}">
                            <input type="hidden" name="booking_id" value="${escHtml(bookingId)}">
                            <input type="hidden" name="status" value="cancelled">
                            <button type="submit" class="btn btn-outline btn-sm">Cancel</button>
                        </form>`;
                } else {
                    actionsEl.innerHTML = '';
                }
            }

            showFlash('success', data.message);
        })
        .catch(() => showFlash('error', 'Something went wrong. Please try again.'));
    });

})();
