<?php
declare(strict_types=1);

/**
 * Database connection (singleton).
 *
 * Creates one shared PDO connection to library_db. It tries the common
 * local presets in order (MAMP, XAMPP) so the same code runs on both.
 */
class Database
{
    private const DB_HOST    = '127.0.0.1';
    private const DB_NAME    = 'library_db';
    private const DB_USER    = 'root';
    private const DB_CHARSET = 'utf8mb4';

    /** Connection presets tried from first to last. */
    private const PRESETS = [
        ['port' => 8889, 'password' => 'root'], // MAMP default (macOS)
        ['port' => 3306, 'password' => ''],     // XAMPP default
        ['port' => 3306, 'password' => 'root'], // alternative local MySQL
    ];

    /** @var PDO|null Shared connection */
    private static $pdo = null;

    /** Prevents direct instantiation. */
    private function __construct()
    {
    }

    /**
     * Returns the shared PDO connection, creating it on first use.
     *
     * @return PDO
     * @throws RuntimeException If no preset can connect to the database.
     */
    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        foreach (self::PRESETS as $preset) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                self::DB_HOST,
                $preset['port'],
                self::DB_NAME,
                self::DB_CHARSET
            );

            try {
                self::$pdo = new PDO($dsn, self::DB_USER, $preset['password'], $options);
                return self::$pdo;
            } catch (PDOException $e) {
                // try the next preset
            }
        }

        throw new RuntimeException(
            'Unable to connect to MySQL/MariaDB. Check that the database service is running and library_db is imported.'
        );
    }
}