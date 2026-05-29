// js/confirm-forms.js
// Global confirm dialog for any form with [data-confirm].
// Runs in the capture phase so it fires before page-specific submit handlers:
// cancelling here stops the propagation and the action never runs.

(function () {
    'use strict';

    document.addEventListener('submit', function (e) {
        const form = e.target.closest('form[data-confirm]');
        if (!form) return;

        const msg = form.dataset.confirm;
        if (msg && !confirm(msg)) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true);
})();
