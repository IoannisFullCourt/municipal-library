<?php
/**
 * Shared navigation bar with a different menu per user state:
 *   - visitor   : Home (+ About Us on the home page)
 *   - member    : Dashboard, My Loans & Reservations, Log Out
 *   - librarian : Dashboard, Catalog Management, Reservations & Loans, Log Out
 */
$navActive     = $navActive ?? '';
$showAboutLink = $showAboutLink ?? false;
$navLoggedIn   = Auth::isLoggedIn();
$navLibrarian  = Auth::hasRole(Auth::ROLE_LIBRARIAN);
?>
<nav class="navbar-custom">
    <a class="logo" href="<?= $navLoggedIn ? 'dashboard.php' : 'index.php' ?>">🏛️ Municipal Library</a>
    <div class="nav-links">
        <?php if ($navLoggedIn): ?>
            <a href="dashboard.php" class="<?= $navActive === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <?php if ($navLibrarian): ?>
                <a href="librarian_catalog.php" class="<?= $navActive === 'catalog' ? 'active' : '' ?>">Catalog Management</a>
                <a href="librarian_loans.php" class="<?= $navActive === 'circulation' ? 'active' : '' ?>">Reservations &amp; Loans</a>
            <?php else: ?>
                <a href="member_loans.php" class="<?= $navActive === 'loans' ? 'active' : '' ?>">My Loans &amp; Reservations</a>
            <?php endif; ?>
            <a href="logout.php">Log Out</a>
        <?php else: ?>
            <a href="index.php" class="<?= $navActive === 'home' ? 'active' : '' ?>">Home</a>
            <?php if ($showAboutLink): ?>
                <a href="#about-us">About Us</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</nav>
