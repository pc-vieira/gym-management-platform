(function () {
    'use strict';

    // ─── Helpers ──────────────────────────────────────────────────

    const DAY_LABELS = {
        mon: 'Monday', tue: 'Tuesday', wed: 'Wednesday',
        thu: 'Thursday', fri: 'Friday', sat: 'Saturday', sun: 'Sunday',
    };

    function ucfirst(str) {
        return str ? str.charAt(0).toUpperCase() + str.slice(1) : '';
    }

    function formatTime(time) {
        const [h, m] = time.split(':').map(Number);
        const period = h >= 12 ? 'PM' : 'AM';
        const hour = h % 12 || 12;
        return `${hour}:${m.toString().padStart(2, '0')} ${period}`;
    }

    function escHtml(str) {
        const d = document.createElement('div');
        d.textContent = String(str ?? '');
        return d.innerHTML;
    }

    function spotsInner(enrolled, capacity) {
        const ratio = `${enrolled} / ${capacity}`;
        if (enrolled >= capacity)      return `<strong class="text-danger">${ratio}</strong> &mdash; Full`;
        if (capacity - enrolled <= 3)  return `<strong class="text-primary">${ratio}</strong> &mdash; Almost full`;
        return `<strong>${ratio}</strong>`;
    }

    function hasActiveFilters(form) {
        return Array.from(new FormData(form).values()).some(value => String(value).trim() !== '');
    }

    function waitlistPositionMeta(position) {
        const pos = Math.max(1, Number(position || 1));
        return `<div class="meta-item" data-meta="waitlist-position">
            <dt class="sr-only">Waitlist position</dt>
            <dd>Waitlist position: <strong>${pos}</strong></dd>
        </div>`;
    }

    // ─── Card builders ────────────────────────────────────────────

    function buildEnrollForm(classId, isFull, csrfToken) {
        const label = isFull ? 'Join Waitlist' : 'Book';
        const cls   = isFull ? 'btn btn-outline btn-waitlist btn-sm' : 'btn btn-outline btn-sm';
        return `<form action="/actions/enroll.php" method="POST" class="inline-form"
                     data-action="enroll" data-class-id="${classId}">
            <input type="hidden" name="csrf_token" value="${escHtml(csrfToken)}">
            <input type="hidden" name="class_id" value="${classId}">
            <button type="submit" class="${cls}">${label}</button>
        </form>`;
    }

    function buildCancelForm(classId, csrfToken) {
        return `<form action="/actions/cancel_enrollment.php" method="POST" class="inline-form"
                     data-action="cancel" data-class-id="${classId}">
            <input type="hidden" name="csrf_token" value="${escHtml(csrfToken)}">
            <input type="hidden" name="class_id" value="${classId}">
            <button type="submit" class="btn btn-outline btn-sm">Cancel</button>
        </form>`;
    }

    function buildStarRatingHtml(rating) {
        let html = `<div class="star-rating" aria-label="Rating: ${Number(rating).toFixed(1)} out of 5 stars">`;
        for (let i = 1; i <= 5; i++) {
            if (rating >= i) {
                html += '<span class="star star--full">★</span>';
            } else if (rating > (i - 1) && rating < i) {
                const percent = Math.round((rating - (i - 1)) * 100);
                html += `<span class="star star--half"><span style="width: ${percent}%;">★</span>☆</span>`;
            } else {
                html += '<span class="star star--empty">☆</span>';
            }
        }
        html += '</div>';
        return html;
    }


    function buildCard(cls, csrfToken, isLoggedIn, isMember, memberHasPlan) {
        let enrollStatus = '';
        let statusBadge  = '';
        let actionHtml   = '';

        if (!isLoggedIn) {
            actionHtml = '<a href="/auth/login.php" class="btn btn-outline btn-sm">Book</a>';
        } else if (cls.is_own_class) {
            statusBadge = '<span class="status-badge status-available">Your Class</span>';
            actionHtml  = `<a href="/roster.php?class_id=${cls.id}&from=classes" class="btn btn-outline btn-sm">View Roster</a>`;
        } else if (isMember && cls.my_status) {
            const label = cls.my_status === 'waitlist' ? 'Waitlisted' : 'Enrolled';
            const bc    = cls.my_status === 'waitlist'  ? 'status-waitlist' : 'status-available';
            statusBadge  = `<span class="status-badge ${bc}">${label}</span>`;
            enrollStatus = cls.my_status;
            actionHtml   = buildCancelForm(cls.id, csrfToken);
        } else if (isMember && memberHasPlan) {
            actionHtml   = buildEnrollForm(cls.id, cls.is_full, csrfToken);
            enrollStatus = cls.is_full ? 'waitlist-available' : '';
        } else if (isMember) {
            actionHtml = '<a href="/payment.php" class="btn btn-outline btn-sm">Get a Plan</a>';
        }

        const enrollAttr = enrollStatus ? ` data-enrollment-status="${enrollStatus}"` : '';

        const trainerName = escHtml(cls.trainer_name ?? 'TBA');
        const trainerHtml = cls.trainer_id
            ? `<a class="trainer-link" href="/trainer.php?id=${cls.trainer_id}">${trainerName}</a>`
            : trainerName;

        let ratingHtml = '';
        if (cls.review_count > 0) {
            ratingHtml = `<div class="class-rating-wrapper" data-class-id="${cls.id}">
                ${buildStarRatingHtml(cls.avg_rating)}
                <span class="rating-value">${Number(cls.avg_rating).toFixed(1)}</span>
                <a href="#" class="view-reviews-link" data-class-id="${cls.id}">
                    ${cls.review_count} ${cls.review_count === 1 ? 'review' : 'reviews'}
                </a>
            </div>`;
        }


        let reviewBtn = '';
        if (isMember && cls.can_review && enrollStatus === 'enrolled') {
            const btnLabel = cls.has_reviewed ? 'Edit Review' : 'Review';
            reviewBtn = `<button type="button" class="btn btn-outline btn-sm write-review-btn" data-class-id="${cls.id}" data-class-name="${escHtml(cls.name)}">${btnLabel}</button>`;
        }


        return `<li><article class="card class-card"${enrollAttr}>
  <header class="card-header">
    <div>
      <span class="badge">${escHtml(ucfirst(cls.category))}</span>
      <h3 class="card-title">${escHtml(cls.name)}</h3>
      ${ratingHtml}
    </div>
    ${statusBadge}
  </header>
  <dl class="class-meta">
    <div class="meta-item"><dt class="sr-only">Trainer</dt><dd>Trainer: <strong>${trainerHtml}</strong></dd></div>
    <div class="meta-item"><dt class="sr-only">Level</dt><dd>Level: <strong>${escHtml(ucfirst(cls.level))}</strong></dd></div>
    <div class="meta-item"><dt class="sr-only">Duration</dt><dd>Duration: <strong>${escHtml(cls.duration_min)} min</strong></dd></div>
    <div class="meta-item" data-meta="spots"><dt class="sr-only">Spots</dt><dd>Spots: ${spotsInner(cls.enrolled, cls.capacity)}</dd></div>
    ${cls.my_status === 'waitlist' ? waitlistPositionMeta(cls.waitlist_position) : ''}
  </dl>
  <p class="card-body">${escHtml(cls.description)}</p>
  <footer class="card-footer">
    <div class="schedule-info">
      <span class="day-label">${escHtml(DAY_LABELS[cls.day_of_week] ?? cls.day_of_week)}</span>
      <time datetime="${escHtml(cls.start_time)}">${escHtml(formatTime(cls.start_time))}</time>
    </div>
    <div class="card-actions" style="display: flex; gap: var(--space-xs); align-items: center;">
      ${reviewBtn}
      ${actionHtml}
    </div>
  </footer>
</article></li>`;
    }


    // ─── Filter: auto-fetch on change ─────────────────────────────

    const filterForm  = document.getElementById('class-filter-form');
    const classRegion = document.getElementById('classes-region');
    const clearFilters = document.getElementById('class-clear-filters');

    if (filterForm && classRegion) {
        let timer = null;

        filterForm.addEventListener('change', () => {
            clearTimeout(timer);
            timer = setTimeout(applyFilters, 200);
        });

        // Filters apply on change — submit button no longer needed
        filterForm.querySelector('button[type="submit"]')?.remove();
        updateClearFilters();

        function applyFilters() {
            const params = new URLSearchParams(new FormData(filterForm));
            const query = params.toString();
            history.replaceState(null, '', query ? `?${query}` : location.pathname);
            updateClearFilters();

            fetch(`/api/classes.php?${query}`)
                .then(r => r.json())
                .then(renderGrid)
                .catch(() => { /* silent fail — page still works without JS */ });
        }

        function updateClearFilters() {
            clearFilters?.classList.toggle('hidden', !hasActiveFilters(filterForm));
        }

        function renderGrid(data) {
            if (!data.classes.length) {
                classRegion.innerHTML =
                    '<p class="empty-state">No classes match your filters. <a href="/classes.php">Clear filters</a></p>';
                return;
            }
            classRegion.innerHTML = `<ul class="grid" role="list">${
                data.classes.map(c => buildCard(c, data.csrf_token, data.is_logged_in, data.is_member, data.member_has_plan)).join('')
            }</ul>`;
        }
    }

    // ─── Enrollment: intercept form submits ───────────────────────

    if (classRegion) {
        classRegion.addEventListener('submit', function (e) {
            const form = e.target.closest('form[data-action]');
            if (!form) return;
            e.preventDefault();

            const action    = form.dataset.action;
            const classId   = form.dataset.classId;
            const csrfToken = form.querySelector('[name="csrf_token"]').value;
            const card      = form.closest('article.class-card');

            fetch('/api/enrollment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action, class_id: classId, csrf_token: csrfToken }),
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) { showFlash('error', data.message); return; }
                if (action === 'enroll') {
                    handleEnrolled(card, classId, data, csrfToken);
                } else {
                    handleCancelled(card, classId, data, csrfToken);
                }
                showFlash('success', data.message);
            })
            .catch(() => showFlash('error', 'Something went wrong. Please try again.'));
        });
    }

    function handleEnrolled(card, classId, data, csrfToken) {
        const header = card.querySelector('.card-header');
        header.querySelector('.status-badge')?.remove();

        const label = data.status === 'waitlist' ? 'Waitlisted' : 'Enrolled';
        const bc    = data.status === 'waitlist'  ? 'status-waitlist' : 'status-available';
        header.querySelector('div').insertAdjacentHTML('afterend',
            `<span class="status-badge ${bc}">${label}</span>`);

        card.dataset.enrollmentStatus = data.status;
        syncWaitlistMeta(card, data.waitlist_position);

        const actions = card.querySelector('.card-actions');
        if (actions) {
            actions.innerHTML = '';
            const className = card.querySelector('h3.card-title')?.textContent || '';
            // Member is enrolled, so they can write a review. Render the review button immediately if they are not waitlisted.
            if (data.status === 'enrolled') {
                actions.insertAdjacentHTML('beforeend', 
                    `<button type="button" class="btn btn-outline btn-sm write-review-btn" data-class-id="${classId}" data-class-name="${escHtml(className)}">Review</button>`
                );
            }
            actions.insertAdjacentHTML('beforeend', buildCancelForm(classId, csrfToken));
        }

        updateSpots(card, data.enrolled_count, data.capacity);
        removeCardIfFilteredOut(card, data.status);
    }

    function handleCancelled(card, classId, data, csrfToken) {
        card.querySelector('.card-header .status-badge')?.remove();
        card.removeAttribute('data-enrollment-status');
        syncWaitlistMeta(card, null);

        const actions = card.querySelector('.card-actions');
        if (actions) {
            actions.innerHTML = '';
            actions.insertAdjacentHTML('beforeend', buildEnrollForm(classId, data.is_full, csrfToken));
        }

        updateSpots(card, data.enrolled_count, data.capacity);
        removeCardIfFilteredOut(card, null);
    }


    function updateSpots(card, enrolled, capacity) {
        const spots = card.querySelector('[data-meta="spots"]');
        if (spots) spots.querySelector('dd').innerHTML = `Spots: ${spotsInner(enrolled, capacity)}`;
    }

    function syncWaitlistMeta(card, position) {
        card.querySelector('[data-meta="waitlist-position"]')?.remove();
        if (!position) return;
        card.querySelector('.class-meta')?.insertAdjacentHTML('beforeend', waitlistPositionMeta(position));
    }

    function removeCardIfFilteredOut(card, status) {
        if (!filterForm || !classRegion) return;

        const activeEnrollment = new FormData(filterForm).get('enrollment');
        if (!activeEnrollment || status === activeEnrollment) return;

        card.closest('li')?.remove();

        if (!classRegion.querySelector('.class-card')) {
            classRegion.innerHTML =
                '<p class="empty-state">No classes match your filters. <a href="/classes.php">Clear filters</a></p>';
        }
    }

    // ─── Reviews & Modals ─────────────────────────────────────────

    const reviewsViewModal = document.getElementById('reviews-view-modal');
    const reviewsListContainer = document.getElementById('reviews-list-container');
    const addReviewModal = document.getElementById('add-review-modal');
    const addReviewForm = document.getElementById('add-review-form');
    const reviewClassIdInput = document.getElementById('review-class-id');
    const modalWriteTitle = document.getElementById('modal-write-title');

    // Close buttons event listener
    document.querySelectorAll('.modal-close-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            closeModals();
        });
    });

    // Close on overlay click
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                closeModals();
            }
        });
    });

    function closeModals() {
        document.querySelectorAll('.modal-overlay').forEach(el => {
            el.classList.add('hidden');
            el.setAttribute('aria-hidden', 'true');
        });
    }

    function openModal(modal) {
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
    }

    // Delegate clicks on class region
    if (classRegion) {
        classRegion.addEventListener('click', function(e) {
            // View reviews link
            const reviewsLink = e.target.closest('.view-reviews-link');
            if (reviewsLink) {
                e.preventDefault();
                const classId = reviewsLink.dataset.classId;
                fetchReviews(classId);
                return;
            }

            // Write review button
            const writeBtn = e.target.closest('.write-review-btn');
            if (writeBtn) {
                e.preventDefault();
                const classId = writeBtn.dataset.classId;
                const className = writeBtn.dataset.className;
                
                if (reviewClassIdInput) reviewClassIdInput.value = classId;
                if (modalWriteTitle) modalWriteTitle.innerHTML = `Write a Review for <br/><span>${escHtml(className)}</span>`;
                
                // Clear form
                if (addReviewForm) {
                    addReviewForm.reset();
                    addReviewForm.querySelectorAll('input[type="radio"]').forEach(r => r.checked = false);
                    const commentText = addReviewForm.querySelector('textarea[name="comment"]');
                    if (commentText) commentText.value = '';
                }
                
                // Fetch review from server to prefill for editing
                fetch(`/api/reviews.php?class_id=${classId}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success && data.my_review) {
                            if (modalWriteTitle) modalWriteTitle.innerHTML = `Update Review for <br/><span>${escHtml(className)}</span>`;
                            const ratingVal = parseFloat(data.my_review.rating);
                            const radio = addReviewForm.querySelector(`input[name="rating"][value="${ratingVal}"]`) || 
                                          addReviewForm.querySelector(`input[name="rating"][value="${ratingVal.toFixed(1)}"]`);
                            if (radio) radio.checked = true;
                            const commentText = addReviewForm.querySelector('textarea[name="comment"]');
                            if (commentText) commentText.value = data.my_review.comment || '';
                        }
                        openModal(addReviewModal);
                    })
                    .catch(() => {
                        openModal(addReviewModal);
                    });
                return;
            }
        });
    }


    function fetchReviews(classId) {
        if (!reviewsListContainer) return;
        reviewsListContainer.innerHTML = '<p class="text-muted">Loading reviews...</p>';
        openModal(reviewsViewModal);

        fetch(`/api/reviews.php?class_id=${classId}`)
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    reviewsListContainer.innerHTML = `<p class="text-danger">${escHtml(data.message)}</p>`;
                    return;
                }

                if (data.reviews.length === 0) {
                    reviewsListContainer.innerHTML = '<p class="text-muted">No reviews for this class yet.</p>';
                    return;
                }

                let html = '<ul class="reviews-list" role="list">';
                data.reviews.forEach(rev => {
                    const initial = escHtml(String(rev.username || 'M').substring(0, 1).toUpperCase());
                    const profilePhotoHtml = rev.profile_picture 
                        ? `<img src="${escHtml(rev.profile_picture)}" alt="" />`
                        : `<span class="profile-photo-placeholder">${initial}</span>`;

                    html += `<li class="review-item card card-centered" style="margin-bottom: var(--space-s); text-align: left;">
                        <div class="review-header" style="display: flex; align-items: center; gap: var(--space-xs); border-bottom: 1px solid var(--border); padding-bottom: var(--space-xs); margin-bottom: var(--space-xs); width: 100%;">
                            <div class="profile-photo profile-photo--sm" aria-hidden="true" style="margin: 0;">
                                ${profilePhotoHtml}
                            </div>
                            <div class="review-user-info" style="flex: 1;">
                                <span class="review-user-name" style="display: block; font-weight: 600; font-size: 0.95rem;">${escHtml(rev.full_name)}</span>
                                <span class="review-user-username text-muted" style="display: block; font-size: 0.8rem;">@${escHtml(rev.username)}</span>
                            </div>
                            <div class="review-meta" style="text-align: right;">
                                ${buildStarRatingHtml(rev.rating)}
                                <time class="review-date text-muted" style="font-size: 0.8rem; display: block;">${escHtml(rev.created_at)}</time>
                            </div>
                        </div>
                        ${rev.comment ? `<p class="review-comment mt-xs" style="color: var(--text); line-height: 1.5; font-size: 0.9rem;">${escHtml(rev.comment)}</p>` : ''}
                    </li>`;
                });
                html += '</ul>';

                // If user is logged in, member, and hasn't reviewed, show add review link in modal too
                if (data.can_review) {
                    const className = document.querySelector(`.class-card[data-enrollment-status] h3`)?.textContent || 'this class';
                    html += `<div class="modal-footer-actions mt-m">
                        <button type="button" class="btn btn-primary btn-full write-review-btn" 
                                data-class-id="${classId}" data-class-name="${escHtml(className)}">
                            Write a Review
                        </button>
                    </div>`;
                }

                reviewsListContainer.innerHTML = html;

                // Bind the newly created write review button inside the modal
                const modalWriteBtn = reviewsListContainer.querySelector('.write-review-btn');
                if (modalWriteBtn) {
                    modalWriteBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        closeModals();
                        if (reviewClassIdInput) reviewClassIdInput.value = classId;
                        if (modalWriteTitle) modalWriteTitle.innerHTML = `Write a Review for <br/><span>${escHtml(className)}</span>`;
                        if (addReviewForm) {
                            addReviewForm.reset();
                        }
                        openModal(addReviewModal);
                    });
                }
            })
            .catch(() => {
                reviewsListContainer.innerHTML = '<p class="text-danger">Failed to load reviews. Please try again.</p>';
            });
    }

    // ─── Flash message ────────────────────────────────────────────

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

})();
