<?php
declare(strict_types=1);

/**
 * Server-side validation of the registration and login forms.
 */
class Validator
{
    /** Special registration codes (given by the library administration), one per role. */
    public const REGISTRATION_CODES = [
        'member'    => 'MEMB2026',
        'librarian' => 'LIBR2026',
    ];

    public const PASSWORD_MIN_LENGTH = 6;

    /**
     * Validates the registration form.
     *
     * @param array  $data     Keys: username, email, role, invite_code (already trimmed;
     *                         invite_code already upper-cased).
     * @param string $password Plain password as typed by the user.
     * @return array<int, string> Error messages (empty array when valid).
     */
    public static function validateRegistration(array $data, string $password): array
    {
        $errors = [];

        $username   = (string)($data['username'] ?? '');
        $email      = (string)($data['email'] ?? '');
        $role       = (string)($data['role'] ?? '');
        $inviteCode = (string)($data['invite_code'] ?? '');

        if ($username === '') {
            $errors[] = 'Username is required.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
            $errors[] = 'Username can only contain letters, numbers, _, ., or -.';
        }

        $errors = array_merge($errors, self::validateEmail($email));

        if ($password === '') {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < self::PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . self::PASSWORD_MIN_LENGTH . ' characters long.';
        }

        if (!array_key_exists($role, self::REGISTRATION_CODES)) {
            $errors[] = 'Invalid role selection.';
        } elseif ($inviteCode === '') {
            $errors[] = 'Registration code is required.';
        } elseif (!hash_equals(self::REGISTRATION_CODES[$role], $inviteCode)) {
            $errors[] = 'Invalid registration code for the selected role. Registration rejected.';
        }

        return $errors;
    }

    /**
     * Validates the login form (email and password).
     *
     * @param string $email    Email as typed by the user.
     * @param string $password Plain password as typed by the user.
     * @return array<int, string> Error messages (empty array when valid).
     */
    public static function validateLogin(string $email, string $password): array
    {
        $errors = self::validateEmail($email);

        if ($password === '') {
            $errors[] = 'Password is required.';
        }

        return $errors;
    }

    /**
     * Validates an email address.
     *
     * @param string $email
     * @return array<int, string> Error messages (empty array when valid).
     */
    private static function validateEmail(string $email): array
    {
        if ($email === '') {
            return ['Email is required.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            return ['Please enter a valid email address.'];
        }

        return [];
    }
}