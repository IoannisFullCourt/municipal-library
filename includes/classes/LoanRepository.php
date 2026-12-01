<?php
declare(strict_types=1);

/**
 * Database access for the loans table.
 *
 * Like a reservation, a loan or a return changes more than one table
 * (loans, reservations, books.status), so each change runs inside a
 * database transaction: either everything changes, or nothing does.
 */
class LoanRepository
{
    /** Loan periods (in days) that a librarian can choose. */
    public const LOAN_DAYS = [7, 14, 21, 28];

    /** @var PDO */
    private $pdo;

    /**
     * @param PDO $pdo Database connection.
     */
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * A librarian turns an active reservation into a loan (the member picks up
     * the book). The reservation becomes "completed" and the book "borrowed".
     *
     * @param int $reservationId Reservation id.
     * @param int $days          Loan period in days (one of LOAN_DAYS).
     * @return bool True if the loan was registered, false if the reservation is
     *              not active any more or the period is not allowed.
     */
    public function checkOut(int $reservationId, int $days): bool
    {
        if (!in_array($days, self::LOAN_DAYS, true)) {
            return false;
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "SELECT user_id, book_id FROM reservations
                 WHERE id = :id AND status = 'active' FOR UPDATE"
            );
            $stmt->execute(['id' => $reservationId]);
            $reservation = $stmt->fetch();

            if (!$reservation) {
                $this->pdo->rollBack();
                return false;
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO loans (user_id, book_id, due_date)
                 VALUES (:user_id, :book_id, DATE_ADD(CURDATE(), INTERVAL :days DAY))'
            );
            $stmt->execute([
                'user_id' => $reservation['user_id'],
                'book_id' => $reservation['book_id'],
                'days'    => $days,
            ]);

            $stmt = $this->pdo->prepare("UPDATE reservations SET status = 'completed' WHERE id = :id");
            $stmt->execute(['id' => $reservationId]);

            $stmt = $this->pdo->prepare("UPDATE books SET status = 'borrowed' WHERE id = :id");
            $stmt->execute(['id' => $reservation['book_id']]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * A librarian registers the return of a book. The loan gets a return date
     * and the book becomes "available" again for all members.
     *
     * @param int $loanId Loan id.
     * @return bool True if the return was registered, false if the loan does not
     *              exist or was already returned.
     */
    public function returnBook(int $loanId): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare('SELECT book_id FROM loans WHERE id = :id AND return_date IS NULL FOR UPDATE');
            $stmt->execute(['id' => $loanId]);
            $loan = $stmt->fetch();

            if (!$loan) {
                $this->pdo->rollBack();
                return false;
            }

            $stmt = $this->pdo->prepare('UPDATE loans SET return_date = CURDATE() WHERE id = :id');
            $stmt->execute(['id' => $loanId]);

            $stmt = $this->pdo->prepare("UPDATE books SET status = 'available' WHERE id = :id");
            $stmt->execute(['id' => $loan['book_id']]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * The books a member has now (not returned yet), the soonest due date first.
     *
     * @param int $userId Member id.
     * @return array<int, array> Rows: id, borrow_date, due_date, days_left, title, author, image_path.
     */
    public function listOpenForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.id, l.borrow_date, l.due_date, DATEDIFF(l.due_date, CURDATE()) AS days_left,
                    b.title, b.author, b.image_path
             FROM loans l
             JOIN books b ON b.id = l.book_id
             WHERE l.user_id = :user_id AND l.return_date IS NULL
             ORDER BY l.due_date ASC, l.id ASC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * The loan history of a member: the books he has already returned (newest first).
     *
     * @param int $userId Member id.
     * @return array<int, array> Rows: id, borrow_date, due_date, return_date, title, author, image_path.
     */
    public function listHistoryForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.id, l.borrow_date, l.due_date, l.return_date,
                    b.title, b.author, b.image_path
             FROM loans l
             JOIN books b ON b.id = l.book_id
             WHERE l.user_id = :user_id AND l.return_date IS NOT NULL
             ORDER BY l.return_date DESC, l.id DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * All books that are on loan now (for the librarian), the soonest due date first.
     *
     * @return array<int, array> Rows: id, borrow_date, due_date, days_left, username, title, author, image_path.
     */
    public function listOpen(): array
    {
        $stmt = $this->pdo->query(
            'SELECT l.id, l.borrow_date, l.due_date, DATEDIFF(l.due_date, CURDATE()) AS days_left,
                    u.username, b.title, b.author, b.image_path
             FROM loans l
             JOIN users u ON u.id = l.user_id
             JOIN books b ON b.id = l.book_id
             WHERE l.return_date IS NULL
             ORDER BY l.due_date ASC, l.id ASC'
        );

        return $stmt->fetchAll();
    }
}

