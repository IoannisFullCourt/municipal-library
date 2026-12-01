/**
 * Live refresh (Part B, data synchronisation).
 *
 * Every 10 seconds the page quietly asks the server for itself again and
 * replaces ONLY the parts marked with data-live="name". The rest of the page
 * (menu, search box, messages) is not touched.
 *
 * Example: the librarian registers a return -> a few seconds later the member
 * sees the book as "Available" without pressing F5.
 */
(function () {
    const INTERVAL_MS = 10000; // 10 seconds

    // Marked parts of THIS page, found once: <div data-live="books">
    const regions = document.querySelectorAll('[data-live]');

    if (regions.length === 0) {
        return;
    }

    /** True if the user is typing in, or has opened, a field inside this region. */
    function isUserBusyIn(region) {
        const active = document.activeElement;

        return region.contains(active) && active.matches('input, select, textarea');
    }

    /** Asks the server for the page again and updates the marked parts that changed. */
    function refresh() {
        if (document.hidden) {
            return; // the tab is not visible: no need to ask
        }

        fetch(window.location.href, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (response) {
                if (response.redirected) {
                    // The session ended: reload, the server will show the login page.
                    window.location.reload();
                    return null;
                }

                return response.ok ? response.text() : null;
            })
            .then(function (html) {
                if (html === null) {
                    return;
                }

                // Read the new page text without showing it
                const fresh = new DOMParser().parseFromString(html, 'text/html');

                regions.forEach(function (region) {
                    const newer = fresh.querySelector('[data-live="' + region.getAttribute('data-live') + '"]');

                    // Change the screen only if the data really changed and nobody is using a field here
                    if (newer && newer.innerHTML !== region.innerHTML && !isUserBusyIn(region)) {
                        region.innerHTML = newer.innerHTML;
                    }
                });
            })
            .catch(function () {
                // No internet for a moment: try again at the next turn
            });
    }

    setInterval(refresh, INTERVAL_MS);

    // When the user comes back to the tab, update at once
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            refresh();
        }
    });
})();
