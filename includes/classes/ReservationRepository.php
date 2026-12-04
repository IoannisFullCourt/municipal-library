<?php
declare(strict_types=1);

/**
 * Database access for the reservations table.
 *
 * A reservation changes TWO tables (reservations and books.status), so every
 * change runs inside a database transaction: either both tables change, or
 * none of them does.
 */
class ReservationRepository
{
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
     * A member reserves a book. It works only if the book is "available".
     *
     * The UPDATE ... WHERE status = 'available' is the key: if two members press
     * "Reserve" at the same moment, only ONE update changes a row, so only one
     * member gets the book.
     *
     * @param int $userId Member id.
     * @param int $bookId Book id.
     * @return bool True if reserved, false if the book was not available.
     */
    public function create(int $userId, int $bookId): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("UPDATE books SET status = 'reserved' WHERE id = :id AND status = 'available' AND is_deleted = 0");
            $stmt->execute(['id' => $bookId]);

            if ($stmt->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }

            $stmt = $this->pdo->prepare('INSERT INTO reservations (user_id, book_id) VALUES (:user_id, :book_id)');
            $stmt->execute(['user_id' => $userId, 'book_id' => $bookId]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * A member cancels one of HIS OWN active reservations; the book becomes
     * available again.
     *
     * @param int $userId        Member id (taken from the session).
     * @param int $reservationId Reservation id.
     * @return bool True if cancelled, false if it is not an active reservation of this member.
     */
    public function cancel(int $userId, int $reservationId): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "SELECT book_id FROM reservations
                 WHERE id = :id AND user_id = :user_id AND status = 'active' FOR UPDATE"
            );
            $stmt->execute(['id' => $reservationId, 'user_id' => $userId]);
            $row = $stmt->fetch();

            if (!$row) {
                $this->pdo->rollBack();
                return false;
            }

            $stmt = $this->pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = :id");
            $stmt->execute(['id' => $reservationId]);

            $stmt = $this->pdo->prepare("UPDATE books SET status = 'available' WHERE id = :id");
            $stmt->execute(['id' => $row['book_id']]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * The active reservations of one member (newest first).
     *
     * @param int $userId Member id.
     * @return array<int, array> Rows: id, reservation_date, title, author, image_path.
     */
    public function listActiveForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.id, r.reservation_date, b.title, b.author, b.image_path
             FROM reservations r
             JOIN books b ON b.id = r.book_id
             WHERE r.user_id = :user_id AND r.status = 'active'
             ORDER BY r.reservation_date DESC, r.id DESC"
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * All active reservations of all members (for the librarian, oldest first).
     *
     * @return array<int, array> Rows: id, reservation_date, username, title, author, image_path.
     */
    public function listActive(): array
    {
        $stmt = $this->pdo->query(
            "SELECT r.id, r.reservation_date, u.username, b.title, b.author, b.image_path
             FROM reservations r
             JOIN users u ON u.id = r.user_id
             JOIN books b ON b.id = r.book_id
             WHERE r.status = 'active'
             ORDER BY r.reservation_date ASC, r.id ASC"
        );

        return $stmt->fetchAll();
    }
}
