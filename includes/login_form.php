<?php
/**
 * includes/login_form.php  -  the login card shared by auth/login.php (member) and auth/admin_login.php (librarian).
 * Needs these variables from the page: $portal ('member'|'admin'), $loginError (string|null), $identifier (string).
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

$isAdminPortal = ($portal === 'admin');
$activeRole = $isAdminPortal ? 'admin' : 'member';
?>
<div class="auth-shell">
    <aside class="auth-aside auth-side-panel">
        <div class="auth-aside-content">
            <div class="auth-aside-kicker"><?= $isAdminPortal ? 'Staff Desk' : 'Reading Room' ?></div>
            <h2><?= $isAdminPortal ? 'Curate shelves, requests, and circulation.' : 'Step inside a quieter way to discover books.' ?></h2>
            <p>
                <?= $isAdminPortal
                    ? 'Sign in to manage catalog titles, process FIFO borrowing requests, oversee member accounts, and inspect live DSA diagnostics.'
                    : 'Browse our curated collection across literature, computer science, history, and mathematics. Borrow available titles or reserve your place in line.' ?>
            </p>
        </div>
        <div class="auth-aside-quote">
            &ldquo;A room without books is like a body without a soul.&rdquo;
        </div>
    </aside>

    <div class="auth-card">
        <div class="auth-tabs role-switch" data-role-switch data-active-role="<?= e($activeRole) ?>" role="tablist" aria-label="Account portal">
            <span class="role-switch-indicator" aria-hidden="true"></span>
            <a class="auth-tab<?= $isAdminPortal ? '' : ' active' ?>"
               href="<?= e(url('auth/login.php')) ?>"
               data-role-tab="member"
               role="tab"
               aria-selected="<?= $isAdminPortal ? 'false' : 'true' ?>">Member</a>
            <a class="auth-tab<?= $isAdminPortal ? ' active' : '' ?>"
               href="<?= e(url('auth/admin_login.php')) ?>"
               data-role-tab="admin"
               role="tab"
               aria-selected="<?= $isAdminPortal ? 'true' : 'false' ?>">Librarian</a>
        </div>

        <div class="auth-form-stage" data-auth-stage>
            <h1><?= $isAdminPortal ? 'Librarian Login' : 'Member Login' ?></h1>
            <p class="muted">
                <?= $isAdminPortal
                    ? 'For library staff only. Librarian accounts are created by the system administrator.'
                    : 'Log in with your username or email to browse and borrow books.' ?>
            </p>

<?php if ($loginError): ?>
            <div class="alert alert-error" role="alert"><span><?= e($loginError) ?></span></div>
<?php endif; ?>

            <form method="post" action="" novalidate data-validate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="identifier">Username or email</label>
                    <input class="form-control" type="text" id="identifier" name="identifier" required maxlength="100"
                           autocomplete="username" autofocus value="<?= e($identifier) ?>"
                           data-msg-required="Enter your username or email.">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-field">
                        <input class="form-control" type="password" id="password" name="password" required maxlength="72"
                               autocomplete="current-password" data-msg-required="Enter your password.">
                        <button type="button" class="password-toggle" data-toggle-password aria-label="Show password">Show</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Log in</button>
            </form>

<?php if (!$isAdminPortal): ?>
            <p class="auth-footer">New student? <a href="<?= e(url('auth/register.php')) ?>">Create a member account</a></p>
<?php endif; ?>
        </div>
    </div>
</div>
