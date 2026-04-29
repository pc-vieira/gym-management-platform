<?php
// includes/sanitize.php
// Output-escaping helpers — always use these when rendering user content

declare(strict_types=1);

/** Escape a value for safe HTML output (prevents XSS) */
function e(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape for use inside a HTML attribute */
function attr(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
