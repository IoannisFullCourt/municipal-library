<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// A logged-in user does not need the registration page
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && Auth::isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$errors        = [];
$accountExists = false;

// Values kept in the form after a failed submit (the password is never repopulated)
$form = [
    'username'    => '',
    'email'       => '',
    'role'        => 'member',
    'invite_code' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['username']    = trim((string)($_POST['username'] ?? ''));
    $form['email']       = trim((string)($_POST['email'] ?? ''));
    $form['role']        = trim((string)($_POST['role'] ?? 'member'));
    $form['invite_code'] = strtoupper(trim((string)($_POST['invite_code'] ?? '')));
    $password            = (string)($_POST['password'] ?? '');

    $errors = Validator::validateRegistration($form, $password);

    if (empty($errors)) {
        try {
            $users  = new UserRepository(Database::getConnection());
            $roleId = $users->findRoleIdByName($form['role']);

            if ($roleId === null) {
                $errors[] = 'Selected role was not found in the database.';
            } elseif ($users->usernameOrEmailExists($form['username'], $form['email'])) {
                $errors[]      = 'An account with this username or email already exists.';
                $accountExists = true;
            } else {
                $users->create(
                    $form['username'],
                    $form['email'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $roleId
                );

                // Log the new user in straight away and open the dashboard
                $newUser = $users->findByEmail($form['email']);

                if ($newUser !== null) {
                    Auth::login($newUser);
                    header('Location: dashboard.php');
                    exit;
                }

                $errors[] = 'Account created, but automatic sign in failed. Please sign in.';
            }
        } catch (PDOException $e) {
            // 23000 = unique constraint violation (username/email taken in the meantime)
            if ($e->getCode() === '23000') {
                $errors[]      = 'An account with this username or email already exists.';
                $accountExists = true;
            } else {
                $errors[] = 'Database error while saving the user account.';
            }
        } catch (RuntimeException $e) {
            $errors[] = 'Cannot connect to the database. Please try again later.';
        }
    }
}

$pageTitle   = 'Register - Municipal Library';
$pageStyles  = ['register.css'];
$pageScripts = ['validation.js'];
$navActive   = 'home';

require __DIR__ . '/includes/header.php';
?>

        <div class="auth-split-card">
            <div class="auth-form-side">
                <h1 class="h3 fw-bold mb-2 text-white">Create an account</h1>
                <p class="form-hint mb-4">Enter your details and library registration code to get started.</p>

                <div id="jsErrorBox" class="alert alert-danger d-none" role="alert"></div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($accountExists): ?>
                    <div class="alert alert-warning" role="alert">
                        You are already registered.
                        <a href="login.php" class="alert-link">Sign in to your account</a>
                    </div>
                <?php endif; ?>

                <form id="registerForm" method="POST" action="register.php" novalidate>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= e($form['username']) ?>" required>
                        <div class="form-hint">3–50 characters (letters, numbers, _, ., -).</div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e($form['email']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                               autocomplete="new-password" required>
                        <div class="form-hint">At least <?= Validator::PASSWORD_MIN_LENGTH ?> characters.</div>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="member" <?= $form['role'] === 'member' ? 'selected' : '' ?>>Member</option>
                            <option value="librarian" <?= $form['role'] === 'librarian' ? 'selected' : '' ?>>Librarian</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="invite_code" class="form-label">Special Registration Code</label>
                        <input type="text" class="form-control" id="invite_code" name="invite_code"
                               value="<?= e($form['invite_code']) ?>"
                               placeholder="Code provided by the library" required>
                    </div>

                    <button type="submit" class="btn-primary-custom w-100 border-0">Complete Registration</button>

                    <p class="auth-bottom-text mt-3 mb-0">
                        Already have an account? <a href="login.php">Sign In</a>
                    </p>
                </form>
            </div>

            <div class="auth-media-side">
                <img src="assets/images/reg.png" alt="Municipal Library Members &amp; Librarians">
            </div>
        </div>

<?php require __DIR__ . '/includes/footer.php'; ?>