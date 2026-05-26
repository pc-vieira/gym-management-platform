<?php
// includes/sanitize.php
// Output-escaping and input-validation helpers

declare(strict_types=1);

/** Escape a value for safe HTML output (prevents XSS) */
function e(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape for use inside a HTML attribute */
function attr(mixed $value): string {
    return e($value);
}

/** Validate that a string matches one of the allowed values */
function valid_filter(string $value, array $allowed): string {
    $value = trim($value);
    return in_array($value, $allowed, true) ? $value : '';
}

/** Ensure a value is a positive integer or zero */
function positive_int_filter(mixed $value): int {
    return max(0, (int)$value);
}
