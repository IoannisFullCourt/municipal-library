<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Members only: a librarian who opens this page sees "Forbidden Action"
Auth::requireRole(Auth::ROLE_MEMBER);

$username = (string)($_SESSION['username'] ?? '');
$roleName = (string)($_SESSION['role_name'] ?? Auth::ROLE_MEMBER);

$pageTitle  = 'My Loans & Reservations - Municipal Library';
$pageStyles = ['login.css', 'dashboard.css'];
$navActive  = 'loans';

require __DIR__ . '/includes/header.php';
?>

        <div class="account-catalog-wrap">
            <div class="account-glass-panel">
                <span class="badge rounded-pill text-bg-success px-3 py-2 mb-2">Role: <?= e(strtoupper($roleName)) ?></span>
                <h1 class="h3 fw-bold text-white mb-2">My Loans &amp; Reservations</h1>
                <p class="form-hint mb-3">Signed in as <strong><?= e($username) ?></strong>.</p>
                <div class="p-3 rounded-3 text-white">
                    Placeholder view for Part B member reservation and loan management workflows.
                </div>
            </div>
        </div>

<?php require __DIR__ . '/includes/footer.php'; ?>