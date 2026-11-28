<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Destroy the session and return to the public home page
Auth::preventCache();
Auth::logout();

header('Location: index.php');
exit;