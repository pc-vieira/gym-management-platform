function initAdminTableFilter(config) {
    'use strict';

    const { tableId, searchId, filters } = config;
    const tbody    = document.querySelector('#' + tableId + ' tbody');
    const emptyRow = document.getElementById(tableId + '-empty');
    if (!tbody) return;

    function applyFilters() {
        const term = searchId
            ? (document.getElementById(searchId)?.value ?? '').toLowerCase().trim()
            : '';

        const active = filters.map(f => ({
            attr:  f.attr,
            value: document.getElementById(f.id)?.value ?? ''
        }));

        let visible = 0;
        tbody.querySelectorAll('tr:not([id$="-empty"])').forEach(row => {
            const matchSearch  = !term || (row.dataset.search ?? '').includes(term);
            const matchFilters = active.every(f => !f.value || row.dataset[f.attr] === f.value);
            const show = matchSearch && matchFilters;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (emptyRow) emptyRow.style.display = visible === 0 ? '' : 'none';
    }

    if (searchId) {
        document.getElementById(searchId)?.addEventListener('input', applyFilters);
    }
    filters.forEach(f => {
        document.getElementById(f.id)?.addEventListener('change', applyFilters);
    });
}
