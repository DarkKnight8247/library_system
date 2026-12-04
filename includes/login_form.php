<?php
/**
 * includes/login_form.php  -  the login card shared by auth/login.php (member) and auth/admin_login.php (librarian).
 * Needs these variables from the page: $portal ('member'|'admin'), $loginError (string|null), $identifier (string).
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

$isAdminPortal = ($portal === 'admin');
?>
<div class="auth-card">
    <div class="auth-tabs">
        <a class="auth-tab<?= $isAdminPortal ? '' : ' active' ?>" href="<?= e(url('auth/login.php')) ?>">Member</a>
        <a class="auth-tab<?= $isAdminPortal ? ' active' : '' ?>" href="<?= e(url('auth/admin_login.php')) ?>">Librarian</a>
    </div>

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
