<?php
declare(strict_types=1);

/**
 * Authentication and role-based access control (RBAC).
 *
 * Session keys: user_id, username, email, role_id, role_name.
 */
class Auth
{
    public const ROLE_MEMBER    = 'member';
    public const ROLE_LIBRARIAN = 'librarian';

    /**
     * Starts the PHP session (once) with secure cookie settings.
     *
     * @return void
     */
    public static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        $isHttps = (
            (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        );

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    /**
     * Sends headers that stop the browser from caching the page, so protected
     * pages cannot be viewed with the Back button after logout.
     *
     * @return void
     */
    public static function preventCache(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Cache-Control: post-check=0, pre-check=0', false);
        header('Pragma: no-cache');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
    }

    /**
     * Creates the login session for a user (after the password was verified).
     *
     * @param array $user Row with id, username, email, role_id, role_name.
     * @return void
     */
    public static function login(array $user): void
    {
        self::startSession();
        session_regenerate_id(true);

        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['username']  = (string)$user['username'];
        $_SESSION['email']     = (string)$user['email'];
        $_SESSION['role_id']   = (int)$user['role_id'];
        $_SESSION['role_name'] = (string)$user['role_name'];
    }

    /**
     * Destroys the session completely (data and session cookie).
     *
     * @return void
     */
    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Tells whether a user is currently logged in.
     *
     * @return bool
     */
    public static function isLoggedIn(): bool
    {
        self::startSession();
        return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
    }

    /**
     * Returns the role name of the logged-in user.
     *
     * @return string|null "member", "librarian" or null when not logged in.
     */
    public static function role(): ?string
    {
        if (!self::isLoggedIn()) {
            return null;
        }

        return isset($_SESSION['role_name']) ? (string)$_SESSION['role_name'] : null;
    }

    /**
     * Checks whether the logged-in user has the given role.
     *
     * @param string $role Role to check (Auth::ROLE_MEMBER or Auth::ROLE_LIBRARIAN).
     * @return bool
     */
    public static function hasRole(string $role): bool
    {
        return self::role() === $role;
    }

    /**
     * Protects a page: visitors without a session are sent to the login page.
     *
     * @return void
     */
    public static function requireLogin(): void
    {
        self::startSession();
        self::preventCache();

        if (!self::isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }

    /**
     * Protects a page for one role. Visitors without a session are sent to the
     * login page; logged-in users with another role see "Forbidden Action".
     *
     * @param string $role Required role.
     * @return void
     */
    public static function requireRole(string $role): void
    {
        self::requireLogin();

        if (!self::hasRole($role)) {
            self::renderForbidden();
        }
    }

    /**
     * Renders the "Forbidden Action" page (HTTP 403) and stops the script.
     *
     * @return void
     */
    public static function renderForbidden(): void
    {
        self::preventCache();
        http_response_code(403);

        $pageTitle  = 'Forbidden Action - Municipal Library';
        $pageStyles = ['login.css'];

        require __DIR__ . '/../header.php';
        ?>
        <div class="login-card text-center">
            <h1 class="h3 fw-bold mb-2 text-danger">Forbidden Action</h1>
            <p class="form-hint mb-4">You do not have permission to access this page.</p>
            <a href="dashboard.php" class="btn-primary-custom d-inline-block text-decoration-none">Back to Dashboard</a>
        </div>
        <?php
        require __DIR__ . '/../footer.php';
        exit;
    }
}