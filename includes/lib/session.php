<?php
// includes/session.php
// Start the session and provide CSRF helpers — include at the top of every page

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,   // set to true in production (HTTPS)
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ─── CSRF ──────────────────────────────────────────────────────

/** Generate (or reuse) a CSRF token stored in the session */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Output a hidden CSRF input field */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

/** Verify a submitted CSRF token — call at the top of every POST handler */
function csrf_verify(): void {
    $submitted = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        die('Invalid CSRF token. Please go back and try again.');
    }
}

// ─── Auth helpers ──────────────────────────────────────────────

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function current_role(): string {
    return $_SESSION['user']['role'] ?? 'guest';
}

/** Redirect to login if user is not authenticated */
function require_login(string $redirect = '/pages/auth/login.php'): void {
    if (!is_logged_in()) {
        header('Location: ' . $redirect);
        exit;
    }
}

function require_role(string $role, string $redirect = '/index.php'): void {
    require_login();
    if (current_role() !== $role) {
        header('Location: ' . $redirect . '?error=unauthorized');
        exit;
    }
}

/** Redirect to a specific URL */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

// ─── Flash messages ────────────────────────────────────────────

/** Store a one-time flash message */
function flash_set(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Retrieve and clear the flash message */
function flash_get(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
