<?php
/**
 * includes/auth_guard.php
 * Who is logged in, and page protection by role.
 *   Top of an admin page : require_role('admin');
 *   Top of a member page : require_role('member');
 *   Any logged-in page   : require_login();
 *   Login / register page: guest_only();
 *
 * DEFAULT-DENY: includes/init.php also calls enforce_area_access(), which protects EVERY file inside
 * /admin automatically (admin only) and EVERY file inside /member (members only), even if a future
 * page forgets to call require_role().
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function user_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

function is_admin(): bool  { return user_role() === 'admin'; }
function is_member(): bool { return user_role() === 'member'; }

/** The logged-in user as an array, or null. */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'user_id'   => (int) $_SESSION['user_id'],
        'username'  => $_SESSION['username']  ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role']      ?? '',
        'member_id' => isset($_SESSION['member_id']) ? (int) $_SESSION['member_id'] : null,
    ];
}

/** Home page for each role. */
function dashboard_path_for(?string $role): string
{
    return $role === 'admin' ? 'admin/dashboard.php' : 'member/dashboard.php';
}

/**
 * Once per request: make sure the account in the session still exists, is still active and still
 * has the same role. (A deactivated or changed account is logged out on its very next page.)
 */
function validate_session_user(): void
{
    static $checked = false;
    if ($checked || !is_logged_in()) {
        return;
    }
    $checked = true;

    $st = db()->prepare('SELECT role, status FROM users WHERE user_id = ?');
    $st->execute([(int) $_SESSION['user_id']]);
    $row = $st->fetch();

    if (!$row || $row['status'] !== 'active' || $row['role'] !== ($_SESSION['role'] ?? '')) {
        destroy_session();
        start_secure_session();
        flash_set('error', 'Your account is no longer active or was changed. Please log in again.');
        redirect('auth/login.php');
    }
}

function require_login(string $loginPage = 'auth/login.php'): void
{
    if (!is_logged_in()) {
        flash_set('error', 'Please log in to continue.');
        redirect($loginPage);
    }
    validate_session_user();
}

function require_role(string $role): void
{
    require_login($role === 'admin' ? 'auth/admin_login.php' : 'auth/login.php');
    if (user_role() !== $role) {
        flash_set('error', 'You do not have permission to open that page.');
        redirect(dashboard_path_for(user_role()));
    }
}

/** For login / register pages: a user who is already logged in goes straight to their dashboard. */
function guest_only(): void
{
    if (is_logged_in()) {
        redirect(dashboard_path_for(user_role()));
    }
}

/** Default-deny by folder (see the note at the top of this file). Called from includes/init.php. */
function enforce_area_access(): void
{
    $script = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
    if ($script === false) {
        return;
    }
    $script = str_replace('\\', '/', $script);
    if (stripos($script, BASE_PATH . '/') !== 0) {
        return;
    }
    $relative = strtolower(substr($script, strlen(BASE_PATH) + 1));

    if (strpos($relative, 'admin/') === 0) {
        require_role('admin');
    } elseif (strpos($relative, 'member/') === 0) {
        require_role('member');
    }
}
