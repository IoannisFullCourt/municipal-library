<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Only logged-in users may see the dashboard (others go to login.php)
Auth::requireLogin();

$userId      = (int)$_SESSION['user_id'];
$username    = (string)($_SESSION['username'] ?? '');
$email       = (string)($_SESSION['email'] ?? '');
$roleName    = (string)($_SESSION['role_name'] ?? Auth::ROLE_MEMBER);
$isLibrarian = Auth::hasRole(Auth::ROLE_LIBRARIAN);

// A member pressed "Reserve" on a book (the form below sends a POST request here)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Members only: a librarian who sends this request sees "Forbidden Action"
    Auth::requireRole(Auth::ROLE_MEMBER);

    try {
        $reservations = new ReservationRepository(Database::getConnection());

        if ($reservations->create($userId, (int)($_POST['book_id'] ?? 0))) {
            setMessage('success', 'The book is reserved for you. You can see it in "My Loans & Reservations".');
        } else {
            setMessage('danger', 'Sorry, this book is not available any more.');
        }
    } catch (PDOException $e) {
        setMessage('danger', 'A database error occurred. Nothing was changed.');
    } catch (RuntimeException $e) {
        setMessage('danger', 'Cannot connect to the database. Please try again later.');
    }

    // Redirect after POST: pressing F5 will not repeat the reservation.
    // The search text and the category are kept.
    $back = http_build_query($_GET);
    header('Location: dashboard.php' . ($back !== '' ? '?' . $back : ''));
    exit;
}

$searchQuery = trim((string)($_GET['q'] ?? ''));
$selectedCat = trim((string)($_GET['category'] ?? 'all'));

$feedbackMsg    = '';
$books          = [];
$categories     = [];
$availableCount = 0;

try {
    $bookRepo   = new BookRepository(Database::getConnection());
    $categories = $bookRepo->getCategories();
    $books      = $bookRepo->search($searchQuery, $selectedCat);

    foreach ($books as $b) {
        if ((string)$b['status'] === 'available') {
            $availableCount++;
        }
    }
} catch (PDOException $e) {
    $feedbackMsg = 'Unable to load books from the database.';
} catch (RuntimeException $e) {
    $feedbackMsg = 'Cannot connect to the database. Please try again later.';
}

/** Extra query string that keeps the search text when the category changes. */
$qParam = $searchQuery !== '' ? '&q=' . urlencode($searchQuery) : '';

$pageTitle   = 'Dashboard - Municipal Library';
$pageStyles  = ['login.css', 'dashboard.css'];
$pageScripts = ['dashboard.js' , 'sync.js'];
$navActive   = 'dashboard';

require __DIR__ . '/includes/header.php';
?>

        <div class="account-catalog-wrap">
            <!-- User account summary -->
            <div class="account-glass-panel">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h1 class="h3 fw-bold mb-1 text-white">Dashboard</h1>
                        <p class="form-hint mb-0">Signed in as <strong><?= e($username) ?></strong></p>
                    </div>
                    <span class="badge rounded-pill px-3 py-2 <?= $isLibrarian ? 'text-bg-warning' : 'text-bg-success' ?>">
                        Role: <?= e(strtoupper($roleName)) ?>
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-sm-4">
                        <div class="p-3 rounded-3">
                            <div class="form-hint">User ID</div>
                            <div class="text-white fw-semibold">#<?= $userId ?></div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-4">
                        <div class="p-3 rounded-3">
                            <div class="form-hint">Email</div>
                            <div class="text-white fw-semibold text-break"><?= e($email) ?></div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-4">
                        <div class="p-3 rounded-3">
                            <div class="form-hint">Role Section</div>
                            <div class="text-white fw-semibold">
                                <?php if ($isLibrarian): ?>
                                    <a href="librarian_catalog.php" class="text-decoration-none">Open Catalog Management</a>
                                <?php else: ?>
                                    <a href="member_loans.php" class="text-decoration-none">Open My Loans &amp; Reservations</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status & icon switcher bar -->
            <div class="icon-strip-box">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="pill-badge-glass">
                        <span id="userStatusIcon">👤</span>
                        <strong><?= e($username) ?></strong>
                        <span class="opacity-75">(<?= e(strtoupper($roleName)) ?>)</span>
                    </span>
                    <span class="pill-badge-glass">
                        <span id="bookCatalogIcon">📖</span>
                        <span data-live="count">Available: <strong><?= $availableCount ?></strong> / <?= count($books) ?></span>
                    </span>
                </div>

                <button type="button" id="changeIconBtn" class="btn-outline-custom py-2 px-3">Change Icon</button>
            </div>

            <?php showMessage(); ?>

            <?php if ($feedbackMsg !== ''): ?>
                <div class="alert alert-danger mb-4" role="alert"><?= e($feedbackMsg) ?></div>
            <?php endif; ?>

            <!-- Catalog search & book list -->
            <div class="account-glass-panel">
                <h2 class="h5 fw-bold text-white mb-3">Book Catalog</h2>

                <form id="searchForm" method="GET" action="dashboard.php" class="search-form-row" autocomplete="off">
                    <input type="hidden" name="category" value="<?= e($selectedCat) ?>">
                    <input type="search" id="searchInput" name="q" class="form-control flex-grow-1"
                           placeholder="Search by title, author, category, or ISBN..."
                           value="<?= e($searchQuery) ?>" autocomplete="off" spellcheck="false">
                    <button type="submit" class="btn-primary-custom border-0 px-4">Search</button>
                    <?php if ($searchQuery !== ''): ?>
                        <a href="dashboard.php?category=<?= urlencode($selectedCat) ?>" class="btn-outline-custom px-4">Clear</a>
                    <?php endif; ?>
                </form>

                <div class="cat-filter-row">
                    <a href="dashboard.php?category=all<?= $qParam ?>"
                       class="cat-pill-link <?= ($selectedCat === '' || $selectedCat === 'all') ? 'active' : '' ?>">All Books</a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="dashboard.php?category=<?= urlencode((string)$cat) ?><?= $qParam ?>"
                           class="cat-pill-link <?= $selectedCat === $cat ? 'active' : '' ?>"><?= e($cat) ?></a>
                    <?php endforeach; ?>
                </div>
                <!-- data-live: sync.js refreshes this part by itself (see assets/js/sync.js) -->
               <div data-live = "books">
                <?php if (empty($books)): ?>
                    <div class="p-4 rounded-3 text-center text-white">No books found.</div>
                <?php else: ?>
                    <div class="books-4col">
                        <?php foreach ($books as $book): ?>
                            <?php $status = (string)$book['status']; ?>
                            <article class="book-card-glass">
                                <div>
                                    <img src="<?= e($book['image_path']) ?>" alt="<?= e($book['title']) ?>"
                                         class="book-img-box book-cover-fit">
                                    <h3 class="book-title-txt"><?= e($book['title']) ?></h3>
                                    <div class="book-author-txt"><?= e($book['author']) ?></div>
                                    <div class="book-cat-txt"><?= e($book['category']) ?></div>
                                </div>

                                <div class="pt-2 d-flex align-items-center justify-content-between gap-2">
                                    <?php if ($status === 'available'): ?>
                                        <span class="badge text-bg-success">Available</span>
                                        <?php if (!$isLibrarian): ?>
                                            <!-- Only members see the Reserve button -->
                                            <form method="post" action="dashboard.php?<?= e(http_build_query($_GET)) ?>" class="m-0">
                                                <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
                                                <button type="submit" class="btn-primary-custom border-0 px-3 py-2">Reserve</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php elseif ($status === 'reserved'): ?>
                                        <span class="badge text-bg-warning">Reserved</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">Borrowed</span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                </div>
            </div>
        </div>

<?php require __DIR__ . '/includes/footer.php'; ?>