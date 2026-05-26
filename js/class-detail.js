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

    function spotsHtml(enrolled, capacity) {
        const ratio = `${enrolled} / ${capacity}`;
        if (enrolled >= capacity)     return `Spots: <strong class="text-danger">${ratio}</strong> &mdash; Full`;
        if (capacity - enrolled <= 3) return `Spots: <strong class="text-primary">${ratio}</strong> &mdash; Almost full`;
        return `Spots: <strong>${ratio}</strong>`;
    }

    // ─── Review delete ────────────────────────────────────────────

    document.querySelectorAll('.review-delete-form').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!confirm(this.dataset.confirm || 'Remove this review?')) return;

            fetch(this.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new URLSearchParams(new FormData(this)),
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) { showFlash('error', data.message || 'Something went wrong.'); return; }

                const item = this.closest('.review-item');
                item?.remove();

                const list = document.querySelector('.review-list');
                if (list && !list.querySelector('.review-item')) {
                    const p = document.createElement('p');
                    p.className = 'card-body text-muted';
                    p.textContent = 'No reviews yet. Be the first to share your experience!';
                    list.replaceWith(p);
                }

                showFlash('success', 'Review removed.');
            })
            .catch(() => showFlash('error', 'Something went wrong. Please try again.'));
        });
    });

    // ─── Enrollment / cancel ──────────────────────────────────────

    const enrollArea = document.getElementById('detail-enroll-area');

    if (enrollArea) {
        enrollArea.addEventListener('submit', function (e) {
            const form = e.target.closest('form[data-action]');
            if (!form) return;
            e.preventDefault();

            const action    = form.dataset.action;
            const classId   = form.dataset.classId;
            const csrfToken = form.querySelector('[name="csrf_token"]').value;

            fetch('/api/enrollment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action, class_id: classId, csrf_token: csrfToken }),
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) { showFlash('error', data.message); return; }

                if (action === 'enroll') {
                    const label = data.status === 'waitlist' ? 'Waitlisted' : 'Enrolled';
                    const bc    = data.status === 'waitlist' ? 'status-waitlist' : 'status-available';
                    const posHtml = (data.status === 'waitlist' && data.waitlist_position)
                        ? `<span class="text-muted text-sm">Position #${data.waitlist_position}</span>` : '';

                    enrollArea.innerHTML = `
                        <div class="btn-row mt-m">
                            <span class="status-badge ${bc}">${escHtml(label)}</span>
                            ${posHtml}
                            <form action="/actions/enrollments/cancel.php" method="POST" class="inline-form"
                                  data-action="cancel" data-class-id="${escHtml(classId)}">
                                <input type="hidden" name="csrf_token" value="${escHtml(csrfToken)}">
                                <input type="hidden" name="class_id" value="${escHtml(classId)}">
                                <button type="submit" class="btn btn-outline btn-sm">Cancel</button>
                            </form>
                        </div>`;
                } else {
                    const btnLabel = data.is_full ? 'Waitlist' : 'Book';
                    const btnClass = data.is_full ? 'btn btn-outline btn-waitlist btn-sm' : 'btn btn-outline btn-sm';

                    enrollArea.innerHTML = `
                        <div class="mt-m">
                            <form action="/actions/enrollments/enroll.php" method="POST" class="inline-form"
                                  data-action="enroll" data-class-id="${escHtml(classId)}">
                                <input type="hidden" name="csrf_token" value="${escHtml(csrfToken)}">
                                <input type="hidden" name="class_id" value="${escHtml(classId)}">
                                <button type="submit" class="${escHtml(btnClass)}">${escHtml(btnLabel)}</button>
                            </form>
                        </div>`;
                }

                const spotsDd = document.querySelector('[data-meta="spots"] dd');
                if (spotsDd) spotsDd.innerHTML = spotsHtml(data.enrolled_count, data.capacity);

                showFlash('success', data.message);
            })
            .catch(() => showFlash('error', 'Something went wrong. Please try again.'));
        });
    }

})();
