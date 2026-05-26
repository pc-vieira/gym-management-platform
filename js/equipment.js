(function () {
    'use strict';

    // ─── Helpers ──────────────────────────────────────────────────

    function ucfirst(str) {
        return str ? str.charAt(0).toUpperCase() + str.slice(1) : '';
    }

    function escHtml(str) {
        const d = document.createElement('div');
        d.textContent = String(str ?? '');
        return d.innerHTML;
    }

    function statusLabel(status) {
        return { available: 'Available', 'in-use': 'In Use', maintenance: 'Maintenance' }[status] ?? ucfirst(status);
    }

    function statusClass(status) {
        return { available: 'status-available', 'in-use': 'status-in-use', maintenance: 'status-maintenance' }[status] ?? '';
    }

    function zoneIcon(zone) {
        if (zone.includes('Cardio'))     return '🏃';
        if (zone.includes('Strength'))   return '🏋️';
        if (zone.includes('Functional')) return '⚡';
        if (zone.includes('Recovery'))   return '🧘';
        return '🔧';
    }

    function hasActiveFilters(form) {
        return Array.from(new FormData(form).values()).some(value => String(value).trim() !== '');
    }

    // ─── Card / zone builders ─────────────────────────────────────

    function buildCard(item) {
        return `<li><article class="card"
    data-category="${escHtml(item.category)}"
    data-status="${escHtml(item.status)}">
  <div class="card-header">
    <div>
      <span class="badge">${escHtml(ucfirst(item.category))}</span>
      <h3 class="card-title">${escHtml(item.name)}</h3>
    </div>
    <span class="status-badge ${statusClass(item.status)}"
          aria-label="Status: ${escHtml(statusLabel(item.status))}">
      ${escHtml(statusLabel(item.status))}
    </span>
  </div>
  <p class="card-body">${escHtml(item.description)}</p>
</article></li>`;
    }

    function buildZone(zoneName, items) {
        const icon = zoneIcon(zoneName);
        return `<div class="equipment-zone">
  <h3 class="zone-title">
    <span class="zone-icon" aria-hidden="true">${icon}</span>
    ${escHtml(zoneName)}
  </h3>
  <ul class="grid" role="list">
    ${items.map(buildCard).join('')}
  </ul>
</div>`;
    }

    function groupByZone(equipment) {
        const zones = {};
        for (const item of equipment) {
            const z = item.zone || 'Other';
            (zones[z] ??= []).push(item);
        }
        return zones;
    }

    // ─── Filter: auto-fetch on change ─────────────────────────────

    const filterForm      = document.getElementById('equipment-filter-form');
    const equipmentRegion = document.getElementById('equipment-region');
    const clearFilters    = document.getElementById('equipment-clear-filters');

    if (!filterForm || !equipmentRegion) return;

    let timer = null;

    function scheduleFilter(delay) {
        clearTimeout(timer);
        timer = setTimeout(applyFilters, delay);
    }

    // selects and radios: apply quickly; text search: wait for typing to stop
    filterForm.addEventListener('change', () => scheduleFilter(150));
    filterForm.addEventListener('input',  (e) => {
        if (e.target.type === 'search' || e.target.type === 'text') {
            scheduleFilter(350);
        }
    });

    filterForm.querySelector('button[type="submit"]')?.remove();
    updateClearFilters();

    function applyFilters() {
        const params = new URLSearchParams(new FormData(filterForm));
        const query = params.toString();
        history.replaceState(null, '', query ? `?${query}` : location.pathname);
        updateClearFilters();

        fetch(`/api/equipment.php?${query}`)
            .then(r => r.json())
            .then(renderEquipment)
            .catch(() => { /* silent fail */ });
    }

    function updateClearFilters() {
        clearFilters?.classList.toggle('hidden', !hasActiveFilters(filterForm));
    }

    function renderEquipment(data) {
        if (!data.equipment.length) {
            equipmentRegion.innerHTML =
                '<p class="empty-state">No equipment matches your filters. <a href="/pages/equipment/list.php">Clear filters</a></p>';
            return;
        }

        const zones = groupByZone(data.equipment);
        equipmentRegion.innerHTML = Object.entries(zones)
            .map(([name, items]) => buildZone(name, items))
            .join('');
    }

})();
