<?php
declare(strict_types=1);

/**
 * Database access for the users and roles tables.
 */
class UserRepository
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
     * Finds the id of a role by its name.
     *
     * @param string $roleName "member" or "librarian".
     * @return int|null Role id, or null if the role does not exist.
     */
    public function findRoleIdByName(string $roleName): ?int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
        $stmt->execute(['name' => $roleName]);
        $row = $stmt->fetch();

        return $row ? (int)$row['id'] : null;
    }

    /**
     * Checks whether a username or an email is already registered.
     *
     * @param string $username
     * @param string $email
     * @return bool
     */
    public function usernameOrEmailExists(string $username, string $email): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1'
        );
        $stmt->execute(['username' => $username, 'email' => $email]);

        return (bool)$stmt->fetch();
    }

    /**
     * Inserts a new user. The password must already be hashed.
     *
     * @param string $username
     * @param string $email
     * @param string $passwordHash Result of password_hash().
     * @param int    $roleId
     * @return int Id of the new user.
     */
    public function create(string $username, string $email, string $passwordHash, int $roleId): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, email, password, role_id)
             VALUES (:username, :email, :password, :role_id)'
        );
        $stmt->execute([
            'username' => $username,
            'email'    => $email,
            'password' => $passwordHash,
            'role_id'  => $roleId,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Finds a user (with the role name) by email.
     *
     * @param string $email
     * @return array|null Row with id, username, email, password, role_id, role_name; or null.
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.username, u.email, u.password, u.role_id, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON u.role_id = r.id
             WHERE u.email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        return $user ? $user : null;
    }
}