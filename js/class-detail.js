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

    // ─── Review form show/hide (delegated for dynamically-added buttons) ──

    document.addEventListener('click', function (e) {
        const showBtn = e.target.closest('#write-review-btn, #edit-review-btn');
        if (showBtn) {
            const form = document.getElementById('review-form');
            if (!form) return;
            form.hidden = false;
            showBtn.hidden = true;
            form.scrollIntoView({ behavior: 'smooth' });
            return;
        }
        if (e.target.closest('#cancel-review-btn')) {
            const form = document.getElementById('review-form');
            if (form) form.hidden = true;
            document.getElementById('write-review-btn')?.removeAttribute('hidden');
            document.getElementById('edit-review-btn')?.removeAttribute('hidden');
        }
    });

    // ─── Review delete (delegated — works for dynamically-added items too) ──

    const reviewsSection = document.getElementById('reviews');
    if (reviewsSection) {
        reviewsSection.addEventListener('submit', function (e) {
            const form = e.target.closest('.review-delete-form');
            if (!form) return;
            e.preventDefault();

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new URLSearchParams(new FormData(form)),
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) { showFlash('error', data.message || 'Something went wrong.'); return; }

                form.closest('.review-item')?.remove();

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
    }

    // ─── Review submit (add / edit) ───────────────────────────────

    const reviewForm = document.getElementById('review-submit-form');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function (e) {
            e.preventDefault();

            fetch(this.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(this),
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) { showFlash('error', data.message || 'Something went wrong.'); return; }

                // Update CSRF token so the form can be re-submitted (edit → edit again)
                const csrfInput = this.querySelector('[name="csrf_token"]');
                if (csrfInput && data.csrf_token) csrfInput.value = data.csrf_token;

                const rev = data.review;

                // Build the new/updated review item HTML
                const photoHtml = rev.profile_picture
                    ? `<img src="${escHtml(rev.profile_picture)}" alt="">`
                    : `<span class="profile-photo-placeholder">${escHtml(rev.full_name.charAt(0).toUpperCase())}</span>`;

                // Render stars client-side — must mirror render_star_rating() in components.php
                let starsHtml = `<div class="star-rating" aria-label="Rating: ${rev.rating.toFixed(1)} out of 5 stars">`;
                for (let i = 1; i <= 5; i++) {
                    if (rev.rating >= i) {
                        starsHtml += '<span class="star star--full">★</span>';
                    } else if (rev.rating > (i - 1) && rev.rating < i) {
                        const percent = Math.round((rev.rating - (i - 1)) * 100);
                        starsHtml += `<span class="star star--half"><span style="width: ${percent}%;">★</span>☆</span>`;
                    } else {
                        starsHtml += '<span class="star star--empty">☆</span>';
                    }
                }
                starsHtml += '</div>';

                const deleteFormHtml = `
                    <form action="/actions/reviews/delete.php" method="POST" class="inline-form review-delete-form"
                          data-confirm="Remove your review? This cannot be undone.">
                        <input type="hidden" name="csrf_token" value="${escHtml(data.csrf_token)}">
                        <input type="hidden" name="class_id" value="${escHtml(String(rev.id ? '' : ''))}"
                               data-class-placeholder>
                        <button type="submit" class="btn btn-sm btn-danger">Remove</button>
                    </form>`;

                const commentHtml = rev.comment
                    ? `<p class="review-comment">${escHtml(rev.comment).replace(/\n/g, '<br>')}</p>`
                    : '';

                const existingItem = document.querySelector('.review-item[data-review-id]') ||
                                     document.querySelector(`.review-item`);

                // Check if this is an edit (my review already in list) or a new one
                const myItem = document.querySelector('.review-item .btn[id="edit-review-btn"]')?.closest('.review-item') ||
                               document.querySelector('.review-item .review-delete-form:not([data-member-id])');

                const newItemHtml = `
                <li class="review-item">
                    <div class="review-header">
                        <div class="profile-photo profile-photo--sm" aria-hidden="true">${photoHtml}</div>
                        <div>
                            <strong>${escHtml(rev.full_name)}</strong>
                            <span class="text-muted"> · ${escHtml(rev.created_at)}</span>
                        </div>
                        ${starsHtml}
                        <div class="review-actions">
                            <button type="button" class="btn btn-outline btn-sm" id="edit-review-btn">Edit</button>
                            <form action="/actions/reviews/delete.php" method="POST" class="inline-form review-delete-form"
                                  data-confirm="Remove your review? This cannot be undone.">
                                <input type="hidden" name="csrf_token" value="${escHtml(data.csrf_token)}">
                                <input type="hidden" name="class_id" value="${escHtml(reviewForm.querySelector('[name=class_id]').value)}">
                                <button type="submit" class="btn btn-sm btn-danger">Remove</button>
                            </form>
                        </div>
                    </div>
                    ${commentHtml}
                </li>`;

                const reviewList = document.querySelector('.review-list');
                const noReviewsMsg = document.querySelector('#reviews .card-body.text-muted');

                if (myItem) {
                    // Replace existing review item
                    myItem.outerHTML = newItemHtml;
                } else {
                    // Insert as first item in list (or create list)
                    if (noReviewsMsg) {
                        const ul = document.createElement('ul');
                        ul.className = 'review-list';
                        ul.setAttribute('role', 'list');
                        ul.innerHTML = newItemHtml;
                        noReviewsMsg.replaceWith(ul);
                    } else if (reviewList) {
                        reviewList.insertAdjacentHTML('afterbegin', newItemHtml);
                    }
                    // Hide "Write a Review" button, it's now "Edit"
                    document.getElementById('write-review-btn')?.remove();
                }

                // (delete is handled via delegation on #reviews — no re-attach needed)

                // Update avg rating in header
                const ratingSpan = document.querySelector('#reviews-heading .text-muted');
                if (data.review_count > 0) {
                    const avgText = `— ${parseFloat(data.avg_rating).toFixed(1)} avg`;
                    if (ratingSpan) ratingSpan.textContent = avgText;
                    else document.getElementById('reviews-heading')?.insertAdjacentHTML(
                        'beforeend', `<span class="text-muted text-sm"> ${avgText}</span>`);
                }

                // Hide the form
                document.getElementById('review-form').hidden = true;

                showFlash('success', data.message || 'Thank you for your feedback!');
            })
            .catch(() => showFlash('error', 'Something went wrong. Please try again.'));
        });
    }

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
