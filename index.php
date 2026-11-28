<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$isUserLoggedIn = Auth::isLoggedIn();

/** Featured books shown in the home page carousel: [image, title]. */
$featuredBooks = [
    ['book1.png', 'United States Coins'],
    ['book2.png', 'The Laws of Human Nature'],
    ['book3.png', 'The Diary of a CEO'],
    ['book4.png', 'Americanah'],
    ['book5.png', 'Clear Thinking'],
    ['book6.png', 'The Psychology of Money'],
];

$pageTitle     = 'Municipal Library - Home';
$pageStyles    = ['index.css'];
$pageScripts   = ['map.js', 'carousel.js'];
$useLeaflet    = true;
$navActive     = 'home';
$showAboutLink = true;

require __DIR__ . '/includes/header.php';
?>

        <!-- Split hero section -->
        <section class="hero-split-section">
            <div class="hero-left-content">
                <h1>Municipal Library<br>Portal</h1>
                <p>Access community reading resources, account registration, and role-based library services on any device.</p>
                <div class="hero-buttons">
                    <?php if ($isUserLoggedIn): ?>
                        <a href="dashboard.php" class="btn-primary-custom">Open Dashboard &rarr;</a>
                        <a href="logout.php" class="btn-outline-custom">Log Out</a>
                    <?php else: ?>
                        <a href="register.php" class="btn-primary-custom">Register &rarr;</a>
                        <a href="login.php" class="btn-outline-custom">Sign In</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Auto-rotating carousel of featured books -->
            <div class="hero-right-glass-panel" id="booksCarousel">
                <?php foreach ($featuredBooks as $i => $featured): ?>
                    <div class="carousel-book-card<?= $i === 0 ? ' active' : '' ?>">
                        <img src="assets/images/<?= e($featured[0]) ?>" alt="<?= e($featured[1]) ?>">
                        <div class="carousel-book-info">
                            <h4><?= e(strtoupper($featured[1])) ?></h4>
                            <p>Featured Collection</p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- About us section -->
        <section id="about-us" class="about-integrated-row">
            <div class="about-integrated-text">
                <h2>About the Municipal Library</h2>
                <h3>Community, Knowledge &amp; Digital Access</h3>
                <p>
                    The Municipal Library supports local readers, students, and researchers with organized collections, study spaces, and online account management.
                </p>
                <h3>Roles &amp; Circulation Rules</h3>
                <p>
                    The system defines two roles—Member and Librarian—enforcing role-based access control across restricted sections.
                </p>
                <p>
                    Each book record represents a single physical copy; a book with an active reservation or loan is not available for a new reservation until returned.
                </p>
                <h3>Responsive Access</h3>
                <p>
                    The interface adapts cleanly across desktop, tablet, and mobile screens so navigation and library details remain clear on every device.
                </p>
            </div>

            <div class="about-integrated-media">
                <img src="assets/images/AboutUs.png" alt="Municipal Library reading hall">
            </div>
        </section>

        <!-- Visit & map section -->
        <section class="info-map-section">
            <h2>Visit Our Library</h2>
            <p><strong>Address:</strong> Central Municipal Square, City Center</p>
            <p><strong>Opening Hours:</strong> Monday - Friday: 08:00 - 20:00</p>
            <p class="form-hint">Quiet study spaces, free Wi-Fi, and print/digital collections for registered members.</p>
            <div id="map"></div>
        </section>

<?php require __DIR__ . '/includes/footer.php'; ?>