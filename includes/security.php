<?php
/**
 * includes/security.php
 * CSRF protection, input sanitization, and XSS escaping helpers.
 */

/**
 * Generate (or reuse) a CSRF token for the current session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF input field for forms.
 */
function csrf_field(): string
{
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Verify a submitted CSRF token against the session token.
 * Call this at the top of every POST handler.
 */
function verify_csrf(string $submittedToken): bool
{
    if (empty($_SESSION['csrf_token']) || empty($submittedToken)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submittedToken);
}

/**
 * Die with a 403 if CSRF check fails. Call at top of POST handlers.
 */
function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($token)) {
        http_response_code(403);
        die('Invalid or expired form submission (CSRF check failed). Please go back and try again.');
    }
}

/**
 * Escape a string for safe HTML output (prevents XSS).
 * Use this any time user-supplied or DB data is printed into HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Trim and strip tags from raw text input (defense-in-depth; prepared
 * statements are the real SQL-injection defense, this is for display safety).
 */
function clean_input(?string $value): string
{
    return trim(strip_tags($value ?? ''));
}

/**
 * Validate an email address.
 */
function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate password strength: min 8 chars, at least one letter and one number.
 */
function is_strong_password(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[A-Za-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

/**
 * Set common security headers. Call once near the top of every entry script.
 */
function set_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header("Referrer-Policy: strict-origin-when-cross-origin");
}
