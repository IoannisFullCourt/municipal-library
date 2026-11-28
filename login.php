<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

Auth::preventCache();

// Already logged in: go straight to the dashboard
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && Auth::isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $errors = Validator::validateLogin($email, $password);

    if (empty($errors)) {
        try {
            $users = new UserRepository(Database::getConnection());
            $user  = $users->findByEmail($email);

            if ($user === null || !password_verify($password, (string)$user['password'])) {
                $errors[] = 'Invalid email or password.';
            } else {
                Auth::login($user);
                header('Location: dashboard.php');
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error during sign in.';
        } catch (RuntimeException $e) {
            $errors[] = 'Cannot connect to the database. Please try again later.';
        }
    }
}

$pageTitle   = 'Sign In - Municipal Library';
$pageStyles  = ['login.css'];
$pageScripts = ['validation.js'];
$navActive   = 'home';

require __DIR__ . '/includes/header.php';
?>

        <div class="login-card">
            <h1 class="h3 fw-bold mb-2 text-white">Sign In</h1>
            <p class="form-hint mb-4">Sign in with your email address and password.</p>

            <div id="loginErrorBox" class="alert alert-danger d-none" role="alert"></div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form id="loginForm" method="POST" action="login.php" novalidate>
                <div class="mb-3">
                    <label for="login_email" class="form-label">Email</label>
                    <input
                        type="email"
                        class="form-control"
                        id="login_email"
                        name="email"
                        value="<?= e($email) ?>"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn-primary-custom w-100 border-0">Sign In</button>

                <p class="auth-bottom-text mt-3 mb-0">
                    Don't have an account? <a href="register.php">Register</a>
                </p>
            </form>
        </div>

<?php require __DIR__ . '/includes/footer.php'; ?>