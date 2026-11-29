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
// The chosen icon is remembered in the browser, so it survives searching,
// changing page and coming back to the dashboard.
(function () {
    const userIcons = ['👤', '🧑‍💻', '🎓', '⭐'];
    const bookIcons = ['📖', '📚', '📕', '📘'];
    const STORAGE_KEY = 'libraryIconIndex';

    const btn = document.getElementById('changeIconBtn');
    const userEl = document.getElementById('userStatusIcon');
    const bookEl = document.getElementById('bookCatalogIcon');

    if (!btn || !userEl || !bookEl) {
        return;
    }

    // Storage can be blocked (private mode), so every access is guarded.
    function loadIndex() {
        try {
            const saved = parseInt(window.localStorage.getItem(STORAGE_KEY), 10);
            return saved >= 0 && saved < userIcons.length ? saved : 0;
        } catch (e) {
            return 0;
        }
    }

    function saveIndex(value) {
        try {
            window.localStorage.setItem(STORAGE_KEY, String(value));
        } catch (e) {
            // ignore: the icon simply is not remembered
        }
    }

    function showIcons(value) {
        userEl.textContent = userIcons[value];
        bookEl.textContent = bookIcons[value];
    }

    let idx = loadIndex();
    showIcons(idx);

    btn.addEventListener('click', function () {
        idx = (idx + 1) % userIcons.length;
        showIcons(idx);
        saveIndex(idx);
    });
})();
