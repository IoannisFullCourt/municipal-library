<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Members only: a librarian who opens this page sees "Forbidden Action"
Auth::requireRole(Auth::ROLE_MEMBER);

$userId   = (int)$_SESSION['user_id'];
$username = (string)($_SESSION['username'] ?? '');
$roleName = (string)($_SESSION['role_name'] ?? Auth::ROLE_MEMBER);

// The member pressed "Cancel" on one of his reservations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $reservations = new ReservationRepository(Database::getConnection());

        // The member id comes from the session, so nobody can cancel another member's reservation
        if ($reservations->cancel($userId, (int)($_POST['reservation_id'] ?? 0))) {
            setMessage('success', 'Your reservation was cancelled. The book is available again.');
        } else {
            setMessage('danger', 'This reservation cannot be cancelled.');
        }
    } catch (PDOException $e) {
        setMessage('danger', 'A database error occurred. Nothing was changed.');
    } catch (RuntimeException $e) {
        setMessage('danger', 'Cannot connect to the database. Please try again later.');
    }

    // Redirect after POST: pressing F5 will not repeat the cancellation
    header('Location: member_loans.php');
    exit;
}

$errorMsg       = '';
$myReservations = [];
$myLoans        = [];
$myHistory      = [];

try {
    $pdo            = Database::getConnection();
    $myReservations = (new ReservationRepository($pdo))->listActiveForUser($userId);
    $loans          = new LoanRepository($pdo);
    $myLoans        = $loans->listOpenForUser($userId);
    $myHistory      = $loans->listHistoryForUser($userId);
} catch (PDOException $e) {
    $errorMsg = 'Unable to load your reservations and loans from the database.';
} catch (RuntimeException $e) {
    $errorMsg = 'Cannot connect to the database. Please try again later.';
}

$pageTitle  = 'My Loans & Reservations - Municipal Library';
$pageStyles = ['login.css', 'dashboard.css'];
$pageScripts = ['sync.js'];
$navActive  = 'loans';

require __DIR__ . '/includes/header.php';
?>

        <div class="account-catalog-wrap">
            <div class="account-glass-panel">
                <span class="badge rounded-pill text-bg-success px-3 py-2 mb-2">Role: <?= e(strtoupper($roleName)) ?></span>
                <h1 class="h3 fw-bold text-white mb-2">My Loans &amp; Reservations</h1>
                <p class="form-hint mb-0">Signed in as <strong><?= e($username) ?></strong>.</p>
            </div>

            <?php showMessage(); ?>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= e($errorMsg) ?></div>
            <?php endif; ?>
    
            <!-- My reservations -->
            <div class="account-glass-panel" data-live="reservations">
                <h2 class="h5 fw-bold text-white mb-3">My reservations <span class="badge text-bg-secondary"><?= count($myReservations) ?></span></h2>

                <?php if (empty($myReservations)): ?>
                    <p class="mb-0 text-white">You have no active reservations. <a href="dashboard.php" class="text-white">Browse the catalog</a>.</p>
                <?php else: ?>
                    <ul class="list-unstyled d-grid gap-3 mb-0">
                        <?php foreach ($myReservations as $reservation): ?>
                            <li class="d-flex flex-wrap align-items-center gap-3 p-3 rounded-3 border border-secondary bg-black bg-opacity-25">
                                <img src="<?= e($reservation['image_path']) ?>" alt="" width="56" height="82"
                                     class="rounded object-fit-contain">
                                <div class="flex-grow-1">
                                    <div class="fw-bold text-white"><?= e($reservation['title']) ?></div>
                                    <div class="text-white-50"><?= e($reservation['author']) ?></div>
                                  <div class="form-hint">
                                        Reservation <strong>#<?= (int)$reservation['id'] ?></strong>
                                        &middot; Reserved on <?= e(formatDate($reservation['reservation_date'])) ?>
                                    </div>
                                </div>
                                <!-- The browser asks "Are you sure?" before the form is sent -->
                                <form method="post" action="member_loans.php" class="m-0"
                                      onsubmit="return confirm('Cancel this reservation?');">
                                    <input type="hidden" name="reservation_id" value="<?= (int)$reservation['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger">Cancel reservation</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- My loans: books I have now, with the date I must return them -->
            <div class="account-glass-panel" data-live ="loans">
                <h2 class="h5 fw-bold text-white mb-3">My loans <span class="badge text-bg-secondary"><?= count($myLoans) ?></span></h2>

                <?php if (empty($myLoans)): ?>
                    <p class="mb-0 text-white">You have no books on loan now.</p>
                <?php else: ?>
                    <ul class="list-unstyled d-grid gap-3 mb-0">
                        <?php foreach ($myLoans as $loan): ?>
                            <li class="d-flex flex-wrap align-items-center gap-3 p-3 rounded-3 border border-secondary bg-black bg-opacity-25">
                                <img src="<?= e($loan['image_path']) ?>" alt="" width="56" height="82"
                                     class="rounded object-fit-contain">
                                <div class="flex-grow-1">
                                    <div class="fw-bold text-white"><?= e($loan['title']) ?></div>
                                    <div class="text-white-50"><?= e($loan['author']) ?></div>
                                    <div class="form-hint">
                                        Borrowed on <?= e(formatDate($loan['borrow_date'])) ?>.
                                        Return by <strong><?= e(formatDate($loan['due_date'])) ?></strong>
                                        <?= dueBadge((int)$loan['days_left']) ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Loan history: books I have already returned -->
            <div class="account-glass-panel" data-live="history">
                <h2 class="h5 fw-bold text-white mb-3">Loan history <span class="badge text-bg-secondary"><?= count($myHistory) ?></span></h2>

                <?php if (empty($myHistory)): ?>
                    <p class="mb-0 text-white">You have not returned any book yet.</p>
                <?php else: ?>
                    <ul class="list-unstyled d-grid gap-3 mb-0">
                        <?php foreach ($myHistory as $loan): ?>
                            <li class="d-flex flex-wrap align-items-center gap-3 p-3 rounded-3 border border-secondary bg-black bg-opacity-25">
                                <img src="<?= e($loan['image_path']) ?>" alt="" width="56" height="82"
                                     class="rounded object-fit-contain">
                                <div class="flex-grow-1">
                                    <div class="fw-bold text-white"><?= e($loan['title']) ?></div>
                                    <div class="text-white-50"><?= e($loan['author']) ?></div>
                                    <div class="form-hint">
                                        Borrowed on <?= e(formatDate($loan['borrow_date'])) ?>.
                                        Returned on <strong><?= e(formatDate($loan['return_date'])) ?></strong>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

<?php require __DIR__ . '/includes/footer.php'; ?>
