/**
 * Dashboard behaviour: back/forward cache reload, search box clearing and
 * the "Change Icon" button.
 */

// Reload when the page is restored from the browser back/forward cache,
// so a logged-out user never sees a stale dashboard.
window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
        window.location.reload();
    }
});

// Search box: when the user clears it with the "x" button, reload the
// catalog without a search term instead of keeping the old results.
(function () {
    const input = document.getElementById('searchInput');
    const form = document.getElementById('searchForm');

    if (input && form) {
        input.addEventListener('search', function () {
            if (input.value.trim() === '') {
                form.submit();
            }
        });
    }
})();

// "Change Icon" button: cycles the user and book icons in the status bar.
(function () {
    const userIcons = ['👤', '🧑‍💻', '🎓', '⭐'];
    const bookIcons = ['📖', '📚', '📕', '📘'];
    let idx = 0;

    const btn = document.getElementById('changeIconBtn');
    const userEl = document.getElementById('userStatusIcon');
    const bookEl = document.getElementById('bookCatalogIcon');

    if (btn && userEl && bookEl) {
        btn.addEventListener('click', function () {
            idx = (idx + 1) % userIcons.length;
            userEl.textContent = userIcons[idx];
            bookEl.textContent = bookIcons[idx];
        });
    }
})();