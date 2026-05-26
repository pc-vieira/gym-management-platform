// schedule.js — Week navigation AJAX for schedule grids

(function () {
    const nav = document.querySelector('.week-nav[data-week]');
    if (!nav) return;

    const scheduleRegion = document.getElementById('schedule-region');
    const labelEl        = nav.querySelector('.week-nav-label');
    if (!scheduleRegion || !labelEl) return;

    let currentWeek = parseInt(nav.dataset.week ?? '0', 10);
    const trainerId = nav.dataset.trainerId ?? '';

    nav.querySelectorAll('[data-delta]').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            navigate(currentWeek + parseInt(btn.dataset.delta, 10));
        });
    });

    function navigate(week) {
        const url = new URL('/api/schedule.php', location.origin);
        url.searchParams.set('week', week);
        if (trainerId) url.searchParams.set('trainer_id', trainerId);

        fetch(url)
            .then(r => r.json())
            .then(data => {
                currentWeek = week;
                nav.dataset.week = week;

                labelEl.textContent = data.weekLabel;

                if (data.empty || !data.html) {
                    scheduleRegion.innerHTML = '<p class="text-muted">No sessions this week.</p>';
                } else {
                    scheduleRegion.innerHTML = data.html;
                }

                // Update URL without reload
                const pageUrl = new URL(location.href);
                pageUrl.searchParams.set('week', week);
                history.pushState({ week }, '', pageUrl.toString());
            })
            .catch(() => {
                // Fallback: follow the original href
                const delta = week - currentWeek;
                const fallback = nav.querySelector(`[data-delta="${delta}"]`);
                if (fallback?.href) location.href = fallback.href;
            });
    }

    // Handle browser back/forward
    window.addEventListener('popstate', e => {
        const week = e.state?.week ?? 0;
        navigate(week);
    });
})();