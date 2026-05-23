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

        return `<li><article class="card class-card"${enrollAttr}>
  <header class="card-header">
    <div>
      <span class="badge">${escHtml(ucfirst(cls.category))}</span>
      <h3 class="card-title">${escHtml(cls.name)}</h3>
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
    ${actionHtml}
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

        const footer = card.querySelector('.card-footer');
        footer.querySelector('form')?.remove();
        footer.insertAdjacentHTML('beforeend', buildCancelForm(classId, csrfToken));

        updateSpots(card, data.enrolled_count, data.capacity);
        removeCardIfFilteredOut(card, data.status);
    }

    function handleCancelled(card, classId, data, csrfToken) {
        card.querySelector('.card-header .status-badge')?.remove();
        card.removeAttribute('data-enrollment-status');
        syncWaitlistMeta(card, null);

        const footer = card.querySelector('.card-footer');
        footer.querySelector('form')?.remove();
        footer.insertAdjacentHTML('beforeend', buildEnrollForm(classId, data.is_full, csrfToken));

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
