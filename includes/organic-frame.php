<?php
/**
 * Art Nouveau organic bounding frame helpers.
 * Prefer runtime injection via public/assets/js/app.js on .card-panel / .table-panel / .kpi-card.
 * These helpers are available for manual PHP markup when needed.
 */
if (!function_exists('artNouveauCornerSvg')) {
    require_once __DIR__ . '/art-nouveau-corner.php';
}

if (!function_exists('organicFrameOpen')) {
    function organicFrameOpen(string $extraClass = ''): string
    {
        $cls = trim('organic-frame relative overflow-visible ' . $extraClass);
        return '<div class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('organicFrameClose')) {
    function organicFrameClose(): string
    {
        return '</div>';
    }
}
