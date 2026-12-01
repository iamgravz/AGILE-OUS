/* Applications list: on a desktop, a click anywhere on a row opens that application, like clicking the name. */
(function () {
    'use strict';

    document.addEventListener('click', (event) => {
        const row = event.target.closest('.application-row');

        // New-tab clicks and other buttons or links in the row keep their own behaviour.
        if (!row || event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0 || event.target.closest('a, button, input, select, label')) {
            return;
        }

        const link = row.querySelector('[data-row-link]');

        if (link) {
            window.location.href = link.href;
        }
    });
})();
