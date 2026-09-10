<?php
/**
 * Art Nouveau corner ornament SVG (extracted botanical motif).
 * Usage: echo artNouveauCornerSvg(); inside a relatively positioned card.
 */
if (!function_exists('artNouveauCornerSvg')) {
    function artNouveauCornerSvg(): string
    {
        return '<svg width="80" height="80" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" class="pointer-events-none">'
            . '<path d="M4 4 C4 4 4 40 20 56 C36 72 76 76 76 76" stroke="#c9a227" stroke-width="1.5" opacity="0.7"></path>'
            . '<path d="M4 4 C4 4 20 8 28 20 C36 32 32 52 40 60" stroke="#4a7c3f" stroke-width="1" opacity="0.6"></path>'
            . '<circle cx="10" cy="10" r="3" fill="#c9a227" opacity="0.4"></circle>'
            . '<ellipse cx="30" cy="20" rx="5" ry="8" fill="#c9a227" opacity="0.4" transform="rotate(-30 30 20)"></ellipse>'
            . '<ellipse cx="50" cy="42" rx="4" ry="7" fill="#4a7c3f" opacity="0.4" transform="rotate(20 50 42)"></ellipse>'
            . '<circle cx="62" cy="62" r="2.5" fill="#c9a227" opacity="0.4"></circle>'
            . '</svg>';
    }
}
