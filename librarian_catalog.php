<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Librarians only: a member who opens this page sees "Forbidden Action"
Auth::requireRole(Auth::ROLE_LIBRARIAN);

$username = (string)($_SESSION['username'] ?? '');
$roleName = (string)($_SESSION['role_name'] ?? Auth::ROLE_LIBRARIAN);

$pageTitle  = 'Catalog Management - Municipal Library';
$pageStyles = ['login.css', 'dashboard.css'];
$navActive  = 'catalog';

require __DIR__ . '/includes/header.php';
?>

        <div class="account-catalog-wrap">
            <div class="account-glass-panel">
                <span class="badge rounded-pill text-bg-warning px-3 py-2 mb-2">Role: <?= e(strtoupper($roleName)) ?></span>
                <h1 class="h3 fw-bold text-white mb-2">Catalog Management</h1>
                <p class="form-hint mb-3">Signed in as <strong><?= e($username) ?></strong>.</p>
                <div class="p-3 rounded-3 text-white">
                    Placeholder view for Part B librarian catalog, reservation, and loan administration workflows.
                </div>
            </div>
        </div>

<?php require __DIR__ . '/includes/footer.php'; ?>