<?php
/**
 * includes/auth.php
 * User authentication: register, login, logout, and route-guard helpers.
 * Passwords are hashed with PHP's password_hash() (bcrypt).
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Register a new user. Returns ['success' => bool, 'message' => string].
 */
function register_user(string $fullName, string $email, string $phone, string $password): array
{
    $db = getDB();

    $stmt = $db->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'An account with this email already exists.'];
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $db->prepare(
        'INSERT INTO users (full_name, email, phone, password_hash, is_verified)
         VALUES (:full_name, :email, :phone, :password_hash, 1)'
    );
    $stmt->execute([
        ':full_name'     => $fullName,
        ':email'         => $email,
        ':phone'         => $phone,
        ':password_hash' => $hash,
    ]);

    $userId = (int) $db->lastInsertId();

    // Every user gets an empty cart row created up front.
    $db->prepare('INSERT INTO carts (user_id) VALUES (:user_id)')
       ->execute([':user_id' => $userId]);

    return ['success' => true, 'message' => 'Account created successfully.'];
}

/**
 * Attempt to log a user in. On success, populates $_SESSION.
 */
function login_user(string $email, string $password): array
{
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    if ($user['status'] === 'blocked') {
        return ['success' => false, 'message' => 'This account has been blocked. Contact support.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id']   = (int) $user['user_id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];

    return ['success' => true, 'message' => 'Logged in successfully.'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

/**
 * Redirect to login if not authenticated. Call at top of protected pages.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

// ------------------- Admin auth -------------------

function login_admin(string $email, string $password): array
{
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM admins WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    if ($admin['status'] === 'disabled') {
        return ['success' => false, 'message' => 'This admin account is disabled.'];
    }

    session_regenerate_id(true);
    $_SESSION['admin_id']   = (int) $admin['admin_id'];
    $_SESSION['admin_name'] = $admin['full_name'];
    $_SESSION['admin_role'] = $admin['role'];

    $db->prepare('UPDATE admins SET last_login_at = NOW() WHERE admin_id = :id')
       ->execute([':id' => $admin['admin_id']]);

    return ['success' => true, 'message' => 'Logged in successfully.'];
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin_login(): void
{
    if (!is_admin_logged_in()) {
        header('Location: ' . ADMIN_URL . '/login.php');
        exit;
    }
}

function logout_admin(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
}
