<?php
declare(strict_types=1);

/**
 * Server-side validation of the registration, login and book forms.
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
     * Validates the "add book" and "edit book" form of the librarian.
     *
     * @param array $data Keys: title, author, isbn, category (already trimmed;
     *                    isbn already without spaces and hyphens).
     * @return array<int, string> Error messages (empty array when valid).
     */
    public static function validateBook(array $data): array
    {
        $errors = [];

        $title    = (string)($data['title'] ?? '');
        $author   = (string)($data['author'] ?? '');
        $isbn     = (string)($data['isbn'] ?? '');
        $category = (string)($data['category'] ?? '');

        if ($title === '') {
            $errors[] = 'Title is required.';
        } elseif (mb_strlen($title) > 150) {
            $errors[] = 'Title can be at most 150 characters.';
        }

        if ($author === '') {
            $errors[] = 'Author is required.';
        } elseif (mb_strlen($author) > 100) {
            $errors[] = 'Author can be at most 100 characters.';
        }

        if ($isbn === '') {
            $errors[] = 'ISBN is required.';
        } elseif (!preg_match('/^(\d{13}|\d{9}[\dXx])$/', $isbn)) {
            $errors[] = 'ISBN must have 10 or 13 digits (hyphens and spaces are allowed).';
        }

        if ($category === '') {
            $errors[] = 'Category is required.';
        } elseif (mb_strlen($category) > 80) {
            $errors[] = 'Category can be at most 80 characters.';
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
