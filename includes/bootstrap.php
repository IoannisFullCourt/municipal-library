<?php
declare(strict_types=1);

/**
 * Application bootstrap.
 *
 * Every page requires only this file. It registers the class autoloader,
 * defines shared helpers and starts the session.
 */

/** Version appended to CSS/JS URLs so browsers reload changed files. */
define('ASSET_VERSION', '9');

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

Auth::startSession();