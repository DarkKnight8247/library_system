<?php
/** includes/navbar.php  -  compact 64px top bar: serif brand, horizontal links, pill search, user controls & CSRF logout. */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

$navUser = current_user();
$brandLink = $navUser ? dashboard_path_for($navUser['role']) : 'auth/login.php';
$navRole = $navUser['role'] ?? null;
$navQuery = trim(input_str($_GET, 'q'));
$navFullName = $navUser ? trim((string) $navUser['full_name']) : '';
$navParts = $navFullName !== '' ? preg_split('/\s+/', $navFullName) : [];
$navShortName = count($navParts) > 1
    ? $navParts[0] . ' ' . strtoupper(substr(end($navParts), 0, 1)) . '.'
    : $navFullName;
$navInitial = $navFullName !== '' ? strtoupper(substr($navFullName, 0, 1)) : 'L';
$memberNavLinks = [
    'dashboard'    => ['Home', 'member/dashboard.php'],
    'catalog'      => ['Catalog', 'member/catalog.php'],
    'loans'        => ['My Loans', 'member/my_loans.php'],
    'reservations' => ['Reservations', 'member/my_reservations.php'],
    'history'      => ['History', 'member/my_history.php'],
];
?>
<header class="navbar">
    <div class="navbar-inner">
        <div class="navbar-left">
<?php if ($layout === 'app'): ?>
            <button type="button" class="nav-toggle" id="sidebarToggle" aria-label="Toggle menu">&#9776;</button>
<?php endif; ?>
            <a class="brand" href="<?= e(url($brandLink)) ?>" title="<?= e(APP_NAME) ?>">
                <span class="brand-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        <path d="M9 7h6"></path>
                        <path d="M9 11h4"></path>
                    </svg>
                </span>
                <span class="brand-text"><?= e(APP_SHORT_NAME) ?></span>
            </a>

<?php if ($navRole === 'member'): ?>
            <nav class="nav-links" aria-label="Primary navigation">
<?php foreach ($memberNavLinks as $navKey => [$navLabel, $navPath]): $isNavActive = ($activeMenu === $navKey); ?>
                <a class="nav-link<?= $isNavActive ? ' active' : '' ?>"
                   href="<?= e(url($navPath)) ?>"<?= $isNavActive ? ' aria-current="page"' : '' ?>>
<?php if ($isNavActive): ?>
                    <span class="nav-active-pill" aria-hidden="true"></span>
<?php endif; ?>
                    <span class="nav-link-label"><?= e($navLabel) ?></span>
                </a>
<?php endforeach; ?>
            </nav>
<?php endif; ?>
        </div>

<?php if ($navUser): ?>
        <form method="get"
              action="<?= e(url($navRole === 'admin' ? 'admin/books/index.php' : 'member/catalog.php')) ?>"
              class="nav-search"
              role="search">
            <label for="navQuickSearch" class="sr-only">Search catalog</label>
            <input type="search"
                   id="navQuickSearch"
                   name="q"
                   class="nav-search-input"
                   value="<?= e($navQuery) ?>"
                   maxlength="100"
                   placeholder="Search titles, authors...">
            <button type="submit" class="nav-search-btn" aria-label="Search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </button>
        </form>
<?php endif; ?>

        <div class="navbar-right">
<?php if ($navUser): ?>
<?php if ($navRole === 'member'): ?>
            <a class="nav-user" href="<?= e(url('member/profile.php')) ?>" title="<?= e($navFullName) ?> (Member Profile)">
                <span class="nav-avatar" aria-hidden="true"><?= e($navInitial) ?></span>
                <span class="nav-user-name"><?= e($navShortName) ?></span>
            </a>
<?php else: ?>
            <span class="nav-user" title="<?= e($navFullName) ?> (Librarian)">
                <span class="nav-avatar" aria-hidden="true"><?= e($navInitial) ?></span>
                <span class="nav-user-name"><?= e($navShortName) ?></span>
            </span>
<?php endif; ?>
            <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-light nav-logout-btn">Logout</button>
            </form>
<?php else: ?>
            <a class="btn btn-light btn-sm btn-pill" href="<?= e(url('auth/login.php')) ?>">Member Login</a>
            <a class="btn btn-primary btn-sm btn-pill" href="<?= e(url('auth/register.php')) ?>">Join Library</a>
<?php endif; ?>
        </div>
    </div>
</header>
