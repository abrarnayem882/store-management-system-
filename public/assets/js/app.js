/* Shared client-side utilities. */
(function () {
    'use strict';

    // Auto-hide flash messages after 5 seconds.
    document.querySelectorAll('.flash').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .4s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 400);
        }, 5000);
    });

    // Confirm delete dialogs are handled via inline onsubmit, nothing else
    // needed here for the base app. POS page loads pos.js separately.
})();
