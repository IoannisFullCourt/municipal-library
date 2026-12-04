<?php
declare(strict_types=1);

/**
 * Database connection (singleton).
 *
 * Creates one shared PDO connection to library_db. It tries the common
 * local presets in order (MAMP, XAMPP) so the same code runs on both.
 *
 * If the MySQL server is running but library_db does not exist yet, the
 * schema is created automatically from database/library_db.sql (first run).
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

        // 1. Normal case: the database already exists.
        foreach (self::PRESETS as $preset) {
            try {
                self::$pdo = new PDO(self::dsn($preset['port'], true), self::DB_USER, $preset['password'], $options);
                self::upgradeSchema(self::$pdo); // adds books.is_deleted to old databases
                return self::$pdo;
            } catch (PDOException $e) {
                // try the next preset
            }
        }

        // 2. First run: the server answers but library_db is missing,
        //    so build it from database/library_db.sql and connect again.
        foreach (self::PRESETS as $preset) {
            try {
                $server = new PDO(self::dsn($preset['port'], false), self::DB_USER, $preset['password'], $options);
            } catch (PDOException $e) {
                continue; // no MySQL server on this port
            }

            self::importSchema($server);
            self::$pdo = new PDO(self::dsn($preset['port'], true), self::DB_USER, $preset['password'], $options);
            return self::$pdo;
        }

        throw new RuntimeException(
            'Unable to connect to MySQL/MariaDB. Check that the database service is running (MAMP/XAMPP).'
        );
    }
 /**
     * Old copies of library_db (made before the "Delete" change) have no
     * books.is_deleted column. This adds it once, so the code works with any copy.
     *
     * @param PDO $pdo Connection to library_db.
     * @return void
     */
    private static function upgradeSchema(PDO $pdo): void
    {
        try {
            $found = $pdo->query("SHOW COLUMNS FROM books LIKE 'is_deleted'")->fetch();
            if (!$found) {
                $pdo->exec("ALTER TABLE books ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER  status");
            }
        } catch (PDOException $e) {
            throw new RuntimeException('Error occurred while upgrading the schema.', 0, $e);
        }
    }

    /**
     * Builds the PDO DSN for a port, with or without the database name.
     *
     * @param int  $port   MySQL port.
     * @param bool $withDb Include dbname=library_db.
     * @return string
     */
    private static function dsn(int $port, bool $withDb): string
    {
        $dsn = sprintf('mysql:host=%s;port=%d;charset=%s', self::DB_HOST, $port, self::DB_CHARSET);

        return $withDb ? $dsn . ';dbname=' . self::DB_NAME : $dsn;
    }

    /**
     * Runs database/library_db.sql on the given server connection
     * (creates library_db, the tables, the roles and the sample books).
     *
     * @param PDO $server Connection without a selected database.
     * @return void
     * @throws RuntimeException If the SQL file is missing.
     */
    private static function importSchema(PDO $server): void
    {
        $file = dirname(__DIR__, 2) . '/database/library_db.sql';

        if (!is_file($file)) {
            throw new RuntimeException('database/library_db.sql was not found.');
        }

        foreach (self::splitSql((string)file_get_contents($file)) as $statement) {
            $server->exec($statement);
        }
    }

    /**
     * Splits an SQL script into single statements (drops -- comment lines).
     *
     * @param string $sql Whole script.
     * @return string[] Statements without the trailing semicolon.
     */
    public static function splitSql(string $sql): array
    {
        $sql = str_replace("\r\n", "\n", $sql);
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        $parts = preg_split('/;[ \t]*(?:\n|$)/', (string)$sql);

        return array_values(array_filter(array_map('trim', $parts), 'strlen'));
    }
}