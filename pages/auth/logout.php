<?php
// pages/auth/logout.php — Destroys the session and redirects to home

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';

if (is_logged_in()) {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }

    session_destroy();
}

redirect('/index.php');
