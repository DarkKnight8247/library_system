<?php
/**
 * src/helpers/auth.php
 * Login logic: brute-force lock, credential check, building the session.
 * Pages call process_login_post('member') or process_login_post('admin').
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

// A real bcrypt hash. Used only when the username does not exist, so that a failed login
// takes the same time whether or not the account exists. Its result is always ignored.
const LMS_DUMMY_HASH = '$2y$10$7ggO9Kl20sGDzYA3o8v.meEx3bw2y8IUS/Y.JJ8FJNQwKwQgfAeZy';

// ---- Brute-force protection (kept in the session) --------------------------------------
/** Seconds left on the temporary lock, or 0 when not locked. */
function login_lock_remaining(): int
{
    return max(0, (int) ($_SESSION['login_lock_until'] ?? 0) - time());
}

function login_lock_message(int $seconds): string
{
    return 'Too many failed attempts. Please try again in ' . max(1, (int) ceil($seconds / 60)) . ' minute(s).';
}

function login_register_failure(): void
{
    $count = (int) ($_SESSION['login_fail_count'] ?? 0) + 1;
    if ($count >= LOGIN_MAX_ATTEMPTS) {
        $_SESSION['login_lock_until'] = time() + LOGIN_LOCKOUT_SECONDS;
        $count = 0;
    }
    $_SESSION['login_fail_count'] = $count;
}

function login_clear_failures(): void
{
    unset($_SESSION['login_fail_count'], $_SESSION['login_lock_until']);
}

// ---- Credential check ---------------------------------------------------------------------
/**
 * $portal is 'member' or 'admin' (which login page was used).
 * Returns ['ok' => true, 'user' => array]  or  ['ok' => false, 'error' => 'message'].
 */
function attempt_login(string $identifier, string $password, string $portal): array
{
    $wait = login_lock_remaining();
    if ($wait > 0) {
        return ['ok' => false, 'error' => login_lock_message($wait)];
    }

    $user  = UserModel::findForLogin($identifier);
    $hash  = $user['password_hash'] ?? LMS_DUMMY_HASH;
    $valid = password_verify($password, $hash) && $user !== null;

    if (!$valid) {
        login_register_failure();
        $wait = login_lock_remaining();
        if ($wait > 0) {
            return ['ok' => false, 'error' => login_lock_message($wait)];
        }
        $left = LOGIN_MAX_ATTEMPTS - (int) ($_SESSION['login_fail_count'] ?? 0);
        return ['ok' => false, 'error' => 'Invalid username or password. (' . $left . ' attempt(s) left before a temporary lock.)'];
    }

    // The password is correct from here on, so it is safe to explain the other problems.
    if ($user['status'] !== 'active') {
        return ['ok' => false, 'error' => 'This account is inactive. Please contact the librarian.'];
    }
    if ($user['role'] !== $portal) {
        return ['ok' => false, 'error' => $user['role'] === 'admin'
            ? 'This is a librarian account. Please use the Librarian login.'
            : 'This is a member account. Please use the Member login.'];
    }
    if ($user['role'] === 'member' && $user['member_id'] === null) {
        return ['ok' => false, 'error' => 'This member account has no student profile. Please contact the librarian.'];
    }

    // Upgrade the stored hash if PHP's default algorithm or cost has become stronger.
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        UserModel::updatePasswordHash((int) $user['user_id'], password_hash($password, PASSWORD_DEFAULT));
    }

    login_clear_failures();
    start_user_session($user);
    return ['ok' => true, 'user' => $user];
}

/** Create the logged-in session. Uses exactly the session keys the rest of the project expects. */
function start_user_session(array $user): void
{
    session_regenerate_id(true);                       // new session ID after login (stops session fixation)
    $_SESSION['user_id']       = (int) $user['user_id'];
    $_SESSION['username']      = $user['username'];
    $_SESSION['full_name']     = $user['full_name'];
    $_SESSION['role']          = $user['role'];
    $_SESSION['member_id']     = $user['member_id'] !== null ? (int) $user['member_id'] : null;
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token']    = bin2hex(random_bytes(32));

    UserModel::touchLastLogin((int) $user['user_id']);

    if ($user['role'] === 'admin') {                   // same as the sample data: only admin logins are logged
        try {
            log_activity((int) $user['user_id'], 'login', 'Administrator logged in');
        } catch (Throwable $ex) {
            error_log('[LMS] could not write login log: ' . $ex->getMessage());   // never block a login for this
        }
    }
}

/**
 * Handle the POST of a login form. Returns [ $errorMessage|null, $identifierToRefill ].
 * On success it redirects to the user's dashboard and never returns.
 */
function process_login_post(string $portal): array
{
    if (!is_post()) {
        return [null, ''];
    }

    $identifier = trim(post_str('identifier'));
    $password   = post_str('password');

    if (!csrf_verify()) {
        return ['Your session expired. Please try again.', $identifier];
    }
    if ($identifier === '' || $password === '') {
        return ['Please enter your username (or email) and your password.', $identifier];
    }
    if (strlen($identifier) > 100 || strlen($password) > 200) {
        login_register_failure();
        return ['Invalid username or password.', ''];
    }

    $result = attempt_login($identifier, $password, $portal);
    if ($result['ok']) {
        redirect(dashboard_path_for($result['user']['role']));
    }
    return [$result['error'], $identifier];
}
