/**
 * Client-side form validation for the register and login pages.
 * The registration codes are NOT checked here (they are verified only on the
 * server), so they are never exposed in the browser.
 */

// ---- Register form -------------------------------------------------------
(function () {
    const form = document.getElementById('registerForm');
    const errorBox = document.getElementById('jsErrorBox');

    if (!form || !errorBox) {
        return;
    }

    const validRoles = ['member', 'librarian'];

    form.addEventListener('submit', function (event) {
        const username = document.getElementById('username').value.trim();
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const role = document.getElementById('role').value;
        const inviteCode = document.getElementById('invite_code').value.trim();

        const issues = [];

        if (username.length < 3 || username.length > 50 || !/^[a-zA-Z0-9_.-]+$/.test(username)) {
            issues.push('Username must be 3–50 characters (letters, numbers, _, ., -).');
        }

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            issues.push('Please enter a valid email address.');
        }

        if (password.length < 6) {
            issues.push('Password must be at least 6 characters long.');
        }

        if (validRoles.indexOf(role) === -1) {
            issues.push('Please select a valid role.');
        }

        if (inviteCode === '') {
            issues.push('Please enter the registration code.');
        }

        if (issues.length > 0) {
            event.preventDefault();
            errorBox.innerHTML = '<ul class="mb-0"><li>' + issues.join('</li><li>') + '</li></ul>';
            errorBox.classList.remove('d-none');
            errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else {
            errorBox.classList.add('d-none');
            errorBox.innerHTML = '';
        }
    });
})();

// ---- Login form ----------------------------------------------------------
(function () {
    const loginForm = document.getElementById('loginForm');
    const loginErrorBox = document.getElementById('loginErrorBox');

    if (!loginForm || !loginErrorBox) {
        return;
    }

    loginForm.addEventListener('submit', function (event) {
        const loginEmail = document.getElementById('login_email').value.trim();
        const password = document.getElementById('password').value;
        const issues = [];

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(loginEmail)) {
            issues.push('Please enter a valid email address.');
        }

        if (password === '') {
            issues.push('Please enter your password.');
        }

        if (issues.length > 0) {
            event.preventDefault();
            loginErrorBox.innerHTML = '<ul class="mb-0"><li>' + issues.join('</li><li>') + '</li></ul>';
            loginErrorBox.classList.remove('d-none');
            loginErrorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else {
            loginErrorBox.classList.add('d-none');
            loginErrorBox.innerHTML = '';
        }
    });
})();