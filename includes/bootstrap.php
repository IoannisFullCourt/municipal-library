<?php
declare(strict_types=1);

/**
 * Application bootstrap.
 *
 * Every page requires only this file. It registers the class autoloader,
 * defines shared helpers and starts the session.
 */

/** Version appended to CSS/JS URLs so browsers reload changed files. */
define('ASSET_VERSION', '10');

/**
 * Autoloads classes from includes/classes/ (one file per class).
 */
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/classes/' . $class . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

/**
 * Escapes a value for safe output inside HTML (prevents XSS).
 *
 * @param mixed $value Value to escape.
 * @return string Escaped text.
 */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Saves a one-time message that is shown on the next page the user opens
 * (used after a reservation, a loan, a return, and so on).
 *
 * @param string $type "success" (green) or "danger" (red).
 * @param string $text Message for the user.
 * @return void
 */
function setMessage(string $type, string $text): void
{
    $_SESSION['message'] = ['type' => $type, 'text' => $text];
}

/**
 * Prints the saved message (if there is one) as a Bootstrap alert and removes it.
 *
 * @return void
 */
function showMessage(): void
{
    if (empty($_SESSION['message'])) {
        return;
    }

    $message = $_SESSION['message'];
    unset($_SESSION['message']);

    echo '<div class="alert alert-' . e($message['type']) . '" role="alert">' . e($message['text']) . '</div>';
}

/**
 * Formats a database date or timestamp as dd/mm/yyyy.
 *
 * @param string|null $value "Y-m-d" or "Y-m-d H:i:s".
 * @return string The formatted date, or "-" when there is no date.
 */
function formatDate(?string $value): string
{
    $time = ($value === null || $value === '') ? false : strtotime($value);

    return $time === false ? '-' : date('d/m/Y', $time);
}

/**
 * Coloured badge that tells how many days are left until the due date of a loan.
 *
 * @param int $daysLeft Days until the due date (a negative number means overdue).
 * @return string HTML of the badge.
 */
function dueBadge(int $daysLeft): string
{
    if ($daysLeft < 0) {
        $class = 'text-bg-danger';
        $text  = 'Overdue by ' . abs($daysLeft) . (abs($daysLeft) === 1 ? ' day' : ' days');
    } elseif ($daysLeft === 0) {
        $class = 'text-bg-warning';
        $text  = 'Due today';
    } else {
        $class = 'text-bg-success';
        $text  = $daysLeft . ($daysLeft === 1 ? ' day left' : ' days left');
    }

    return '<span class="badge ' . $class . '">' . e($text) . '</span>';
}

Auth::startSession();
