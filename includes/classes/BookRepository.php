<?php
declare(strict_types=1);

/**
 * Database access for the books table.
 */
class BookRepository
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
     * Returns the distinct book categories, sorted alphabetically.
     *
     * @return array<int, string>
     */
    public function getCategories(): array
    {
        $stmt = $this->pdo->query('SELECT DISTINCT category FROM books WHERE is_deleted = 0 ORDER BY category ASC');

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Searches the catalog by title, author, category or ISBN and optionally
     * filters by category.
     *
     * @param string $searchQuery Search text (empty string = no text filter).
     * @param string $category    Category name, or "all" for every category.
     * @return array<int, array> Book rows.
     */
    public function search(string $searchQuery, string $category): array
    {
        $sql    = 'SELECT id, title, author, isbn, category, image_path, status FROM books WHERE is_deleted = 0';
        $params = [];

        if ($searchQuery !== '') {
            $sql .= ' AND (title LIKE :q1 OR author LIKE :q2 OR category LIKE :q3 OR isbn LIKE :q4)';
            $like = '%' . $searchQuery . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        if ($category !== '' && $category !== 'all') {
            $sql .= ' AND category = :category';
            $params['category'] = $category;
        }

        $sql .= ' ORDER BY id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Finds one book by its id.
     *
     * @param int $id Book id.
     * @return array|null The book row, or null if it does not exist.
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, author, isbn, category, image_path, status FROM books WHERE id = :id AND is_deleted = 0 '
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $row : null;
    }

    /**
     * Finds another book that already has this ISBN.
     *
     * @param string $isbn     ISBN without hyphens or spaces.
     * @param int    $exceptId Id of the book that is being edited (0 when adding a new book),
     *                         so a book is never "a duplicate of itself".
     * @return array|null Keys: id, title. Null if no other book has this ISBN.
     */
    public function findByIsbn(string $isbn, int $exceptId = 0): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, title FROM books WHERE isbn = :isbn AND id <> :id AND is_deleted = 0 LIMIT 1');
        $stmt->execute(['isbn' => $isbn, 'id' => $exceptId]);
        $row = $stmt->fetch();

        return $row ? $row : null;
    }

    /**
     * Finds another book that already has this title (upper or lower case does not matter).
     *
     * @param string $title    Book title.
     * @param int    $exceptId Id of the book that is being edited (0 when adding a new book).
     * @return array|null Keys: id, title. Null if no other book has this title.
     */
    public function findByTitle(string $title, int $exceptId = 0): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, title FROM books WHERE title = :title AND id <> :id AND is_deleted = 0 LIMIT 1');
        $stmt->execute(['title' => $title, 'id' => $exceptId]);
        $row = $stmt->fetch();

        return $row ? $row : null;
    }

    /**
     * Adds a new book (a new physical copy). It starts as "available".
     *
     * @param array $data Keys: title, author, isbn, category, image_path.
     * @return int Id of the new book.
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO books (title, author, isbn, category, image_path)
             VALUES (:title, :author, :isbn, :category, :image_path)'
        );
        $stmt->execute([
            'title'      => $data['title'],
            'author'     => $data['author'],
            'isbn'       => $data['isbn'],
            'category'   => $data['category'],
            'image_path' => $data['image_path'],
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Changes the details of a book. The status is not changed here.
     *
     * @param int   $id   Book id.
     * @param array $data Keys: title, author, isbn, category, image_path.
     * @return void
     */
    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE books
             SET title = :title, author = :author, isbn = :isbn,
                 category = :category, image_path = :image_path
             WHERE id = :id'
        );
        $stmt->execute([
            'title'      => $data['title'],
            'author'     => $data['author'],
            'isbn'       => $data['isbn'],
            'category'   => $data['category'],
            'image_path' => $data['image_path'],
            'id'         => $id,
        ]);
    }

    /**
     * Deletes a book, but only when it is available (not reserved or borrowed).
     *
     * A book that was never reserved or borrowed is really deleted. If the book
     * appears in old reservations or loans, the database refuses (foreign key,
     * code 23000), because the history needs the row. Then the book is only
     * hidden (is_deleted = 1): no page shows it any more, the history stays.
     *
     * @param int $id Book id.
     * @return bool True if the book was deleted or hidden, false if it was not available.
     */
    public function delete(int $id) : bool 
    {
        try{
            $stmt = $this->pdo->prepare('DELETE FROM books WHERE id = :id AND  status = "available" AND is_deleted = 0');
        
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() ===1;}
        catch(PDOException $e){
            if($e->getCode() !== '23000'){
                throw $e;
            }
        }
     // The book has history: hide it instead of deleting it
     $stmt = $this->pdo->prepare('UPDATE books SET is_deleted = 1 WHERE id = :id AND status = "available" AND is_deleted = 0');
     $stmt->execute(['id' => $id]);
     return $stmt->rowCount() === 1;
    }
}