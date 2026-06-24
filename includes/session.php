<?php
/**
 * includes/session.php
 * Starts a hardened PHP session. Include this BEFORE any output on every page.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_name(defined('SESSION_NAME') ? SESSION_NAME : 'tastybite_session');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => false, // set to true once served over HTTPS
        'httponly' => true,  // JS cannot read the session cookie (XSS mitigation)
        'samesite' => 'Lax', // CSRF mitigation for cross-site requests
    ]);

    session_start();

    // Regenerate session ID periodically to reduce session fixation risk.
    if (empty($_SESSION['_last_regen'])) {
        $_SESSION['_last_regen'] = time();
    } elseif (time() - $_SESSION['_last_regen'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['_last_regen'] = time();
    }
}
