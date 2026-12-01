<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Librarians only: a member who opens this page (or sends a form to it) sees "Forbidden Action"
Auth::requireRole(Auth::ROLE_LIBRARIAN);

$username = (string)($_SESSION['username'] ?? '');
$roleName = (string)($_SESSION['role_name'] ?? Auth::ROLE_LIBRARIAN);

// The librarian pressed "Register loan" or "Register return"
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    try {
        $loans = new LoanRepository(Database::getConnection());

        if ($action === 'checkout') {
            if ($loans->checkOut((int)($_POST['reservation_id'] ?? 0), (int)($_POST['days'] ?? 0))) {
                setMessage('success', 'Loan registered. The reservation is now a loan.');
            } else {
                setMessage('danger', 'The loan was not registered: the reservation is not active or the period is not valid.');
            }
        } elseif ($action === 'return') {
            if ($loans->returnBook((int)($_POST['loan_id'] ?? 0))) {
                setMessage('success', 'Return registered. The book is available again for the members.');
            } else {
                setMessage('danger', 'This loan was already returned.');
            }
        } else {
            setMessage('danger', 'Unknown action.');
        }
    } catch (PDOException $e) {
        setMessage('danger', 'A database error occurred. Nothing was changed.');
    } catch (RuntimeException $e) {
        setMessage('danger', 'Cannot connect to the database. Please try again later.');
    }

    // Redirect after POST: pressing F5 will not repeat the action
    header('Location: librarian_loans.php');
    exit;
}

$errorMsg     = '';
$reservations = [];
$openLoans    = [];

try {
    $pdo          = Database::getConnection();
    $reservations = (new ReservationRepository($pdo))->listActive();
    $openLoans    = (new LoanRepository($pdo))->listOpen();
} catch (PDOException $e) {
    $errorMsg = 'Unable to load the reservations and loans from the database.';
} catch (RuntimeException $e) {
    $errorMsg = 'Cannot connect to the database. Please try again later.';
}

$pageTitle  = 'Reservations & Loans - Municipal Library';
$pageStyles = ['login.css', 'dashboard.css'];
$pageScripts = ['sync.js'];
$navActive  = 'circulation';

require __DIR__ . '/includes/header.php';
?>

        <div class="account-catalog-wrap">
            <div class="account-glass-panel">
                <span class="badge rounded-pill text-bg-warning px-3 py-2 mb-2">Role: <?= e(strtoupper($roleName)) ?></span>
                <h1 class="h3 fw-bold text-white mb-2">Reservations &amp; Loans</h1>
                <p class="form-hint mb-0">Signed in as <strong><?= e($username) ?></strong>.</p>
            </div>

            <?php showMessage(); ?>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= e($errorMsg) ?></div>
            <?php endif; ?>

            <!-- Reservations waiting: the member comes to the desk, the librarian registers the loan -->
            <div class="account-glass-panel" data-live="reservations">
                <h2 class="h5 fw-bold text-white mb-3">Member reservations <span class="badge text-bg-secondary"><?= count($reservations) ?></span></h2>

                <?php if (empty($reservations)): ?>
                    <p class="mb-0 text-white">There are no active reservations.</p>
                <?php else: ?>
                    <ul class="list-unstyled d-grid gap-3 mb-0">
                        <?php foreach ($reservations as $reservation): ?>
                            <li class="d-flex flex-wrap align-items-center gap-3 p-3 rounded-3 border border-secondary bg-black bg-opacity-25">
                                <img src="<?= e($reservation['image_path']) ?>" alt="" width="56" height="82"
                                     class="rounded object-fit-contain">
                                <div class="flex-grow-1">
                                    <div class="fw-bold text-white"><?= e($reservation['title']) ?></div>
                                    <div class="text-white-50"><?= e($reservation['author']) ?></div>
                                    <div class="form-hint">
                                        Reservation <strong>#<?= (int)$reservation['id'] ?></strong>
                                        &middot; Reserved by <strong><?= e($reservation['username']) ?></strong>
                                        on <?= e(formatDate($reservation['reservation_date'])) ?>
                                    </div>
                                </div>
                                <form method="post" action="librarian_loans.php" class="d-flex flex-wrap gap-2 m-0">
                                    <input type="hidden" name="action" value="checkout">
                                    <input type="hidden" name="reservation_id" value="<?= (int)$reservation['id'] ?>">
                                    <select name="days" class="form-select w-auto" aria-label="Loan period">
                                        <?php foreach (LoanRepository::LOAN_DAYS as $days): ?>
                                            <option value="<?= $days ?>" <?= $days === 14 ? 'selected' : '' ?>><?= $days ?> days</option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-light">Register loan</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Books on loan: the librarian registers the return -->
            <div class="account-glass-panel" data-live="onloan">
                <h2 class="h5 fw-bold text-white mb-3">Books on loan <span class="badge text-bg-secondary"><?= count($openLoans) ?></span></h2>

                <?php if (empty($openLoans)): ?>
                    <p class="mb-0 text-white">No book is on loan now.</p>
                <?php else: ?>
                    <ul class="list-unstyled d-grid gap-3 mb-0">
                        <?php foreach ($openLoans as $loan): ?>
                            <li class="d-flex flex-wrap align-items-center gap-3 p-3 rounded-3 border border-secondary bg-black bg-opacity-25">
                                <img src="<?= e($loan['image_path']) ?>" alt="" width="56" height="82"
                                     class="rounded object-fit-contain">
                                <div class="flex-grow-1">
                                    <div class="fw-bold text-white"><?= e($loan['title']) ?></div>
                                    <div class="text-white-50"><?= e($loan['author']) ?></div>
                                    <div class="form-hint">
                                        Borrowed by <strong><?= e($loan['username']) ?></strong>.
                                        Return by <?= e(formatDate($loan['due_date'])) ?>
                                        <?= dueBadge((int)$loan['days_left']) ?>
                                    </div>
                                </div>
                                <!-- The browser asks "Are you sure?" before the form is sent -->
                                <form method="post" action="librarian_loans.php" class="m-0"
                                      onsubmit="return confirm('Register the return of this book?');">
                                    <input type="hidden" name="action" value="return">
                                    <input type="hidden" name="loan_id" value="<?= (int)$loan['id'] ?>">
                                    <button type="submit" class="btn btn-light">Register return</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

<?php require __DIR__ . '/includes/footer.php'; ?>
