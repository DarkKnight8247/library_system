<?php
/** includes/navbar.php  -  top bar: menu button, brand, user info, logout (a POST form with a CSRF token). */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

$navUser = current_user();
$brandLink = $navUser ? dashboard_path_for($navUser['role']) : 'auth/login.php';
?>
<header class="navbar">
    <div class="navbar-left">
<?php if ($layout === 'app'): ?>
        <button type="button" class="nav-toggle" id="sidebarToggle" aria-label="Toggle menu">&#9776;</button>
<?php endif; ?>
        <a class="brand" href="<?= e(url($brandLink)) ?>">
            <span class="brand-icon">&#128214;</span>
            <span class="brand-text"><?= e(APP_NAME) ?></span>
        </a>
    </div>
    <div class="navbar-right">
<?php if ($navUser): ?>
        <span class="nav-user">
            <?= e($navUser['full_name']) ?>
            <span class="badge badge-<?= $navUser['role'] === 'admin' ? 'primary' : 'info' ?>"><?= $navUser['role'] === 'admin' ? 'Librarian' : 'Member' ?></span>
        </span>
        <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-light btn-sm">Logout</button>
        </form>
<?php else: ?>
        <a class="btn btn-light btn-sm" href="<?= e(url('auth/login.php')) ?>">Login</a>
        <a class="btn btn-light btn-sm" href="<?= e(url('auth/register.php')) ?>">Register</a>
<?php endif; ?>
    </div>
</header>
