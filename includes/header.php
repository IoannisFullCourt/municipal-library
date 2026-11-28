<?php
/**
 * Shared page header: <head>, stylesheets, opening <body> and navbar.
 *
 * Variables a page may set BEFORE including this file:
 *   string $pageTitle   Browser tab title.
 *   array  $pageStyles  Extra CSS file names from assets/css (e.g. ['login.css']).
 *   bool   $useLeaflet  Load the Leaflet map stylesheet.
 *   string $navActive   Active menu item: 'dashboard', 'catalog' or 'loans'.
 *   bool   $showAboutLink  Show the "About Us" link (public home page).
 */
$pageTitle  = $pageTitle ?? 'Municipal Library';
$pageStyles = $pageStyles ?? [];
$useLeaflet = $useLeaflet ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php if ($useLeaflet): ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <?php endif; ?>

    <link rel="stylesheet" href="assets/css/global.css?v=<?= ASSET_VERSION ?>">
    <?php foreach ($pageStyles as $cssFile): ?>
        <link rel="stylesheet" href="assets/css/<?= e($cssFile) ?>?v=<?= ASSET_VERSION ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="assets/css/responsive.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
    <div class="main-wrapper">
        <?php require __DIR__ . '/navbar.php'; ?>