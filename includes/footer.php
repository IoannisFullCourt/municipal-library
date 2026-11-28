<?php
/**
 * Shared page footer: footer text, closing tags and scripts.
 *
 * Variables a page may set BEFORE including this file:
 *   array  $pageScripts  JS file names from assets/js (e.g. ['validation.js']).
 *   bool   $useLeaflet   Load the Leaflet library (before the page scripts).
 *   string $inlineScript Optional inline JavaScript code to add at the end.
 */
$pageScripts  = $pageScripts ?? [];
$useLeaflet   = $useLeaflet ?? false;
$inlineScript = $inlineScript ?? '';
?>
        <footer>
            <p>&copy; 2026 Municipal Library System. UEL Computer Science Project.</p>
        </footer>
    </div>

    <?php if ($useLeaflet): ?>
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <?php endif; ?>
    <?php foreach ($pageScripts as $jsFile): ?>
        <script src="assets/js/<?= e($jsFile) ?>?v=<?= ASSET_VERSION ?>"></script>
    <?php endforeach; ?>
    <?php if ($inlineScript !== ''): ?>
        <script><?= $inlineScript ?></script>
    <?php endif; ?>
</body>
</html>