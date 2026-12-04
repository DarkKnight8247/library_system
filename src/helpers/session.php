<?php
/**
 * src/helpers/session.php
 * Session start/timeout, flash messages and CSRF protection.
 *
 * Session keys used by the whole project (the login module must set exactly these):
 *   $_SESSION['user_id'], ['username'], ['full_name'], ['role'] ('admin'|'member'),
 *   ['member_id'] (null for admins), ['last_activity']
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

/** Start the session once, with safe cookie settings. */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,                                   // until the browser closes
        'path'     => (BASE_URL === '' ? '/' : BASE_URL . '/'),
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,                                // JavaScript cannot read the cookie
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Log the user out automatically after SESSION_TIMEOUT seconds of inactivity. */
function enforce_session_timeout(): void
{
    if (empty($_SESSION['user_id'])) {
        return;
    }
    $now = time();
    if (isset($_SESSION['last_activity']) && ($now - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        destroy_session();
        start_secure_session();
        flash_set('warning', 'Your session expired because of inactivity. Please log in again.');
        return;
    }
    $_SESSION['last_activity'] = $now;
}

/** Completely end the current session (used by logout and timeout). */
function destroy_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

// ---- Flash messages: shown once on the next page ---------------------------------
/** $type: success | error | warning | info */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Return all pending flash messages and clear them. */
function flash_get_all(): array
{
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

// ---- CSRF protection for every POST form -----------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Put this inside every <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/** Call at the top of every POST handler. */
function csrf_verify(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals($_SESSION['csrf_token'] ?? '', $sent);
}
