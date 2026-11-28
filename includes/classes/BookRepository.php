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
        $stmt = $this->pdo->query('SELECT DISTINCT category FROM books ORDER BY category ASC');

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
        $sql    = 'SELECT id, title, author, isbn, category, image_path, status FROM books WHERE 1=1';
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
}