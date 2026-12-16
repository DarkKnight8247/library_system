<?php
/**
 * includes/sidebar.php  -  role-based menu with crisp stroke SVG icons.
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }
require_once BASE_PATH . '/includes/icons.php';

$menus = [
    'admin' => [
        'Overview' => [
            'dashboard'    => ['Dashboard',       'dashboard', 'admin/dashboard.php'],
        ],
        'Catalog' => [
            'books'        => ['Books',           'books',     'admin/books/index.php'],
            'categories'   => ['Categories',      'tag',       'admin/categories/index.php'],
            'members'      => ['Members',         'users',     'admin/members/index.php'],
        ],
        'Circulation' => [
            'requests'     => ['Borrow Requests', 'inbox',     'admin/borrowing/requests.php'],
            'queue'        => ['Request Queue',   'queue',     'admin/queue/index.php'],
            'issue'        => ['Issue Book',      'send',      'admin/borrowing/issue.php'],
            'returns'      => ['Return Book',     'return',    'admin/returns/return.php'],
            'reservations' => ['Reservations',    'bookmark',  'admin/reservations/index.php'],
        ],
        'Records' => [
            'transactions' => ['Transactions',    'receipt',   'admin/transactions/index.php'],
            'logs'         => ['Activity Logs',   'activity',  'admin/logs/index.php'],
            'dsa_lab'      => ['DSA Lab',         'flask',     'admin/dsa_lab/index.php'],
        ],
    ],
    'member' => [
        'My Library' => [
            'dashboard'    => ['Dashboard',       'dashboard', 'member/dashboard.php'],
            'catalog'      => ['Browse Catalog',  'books',     'member/catalog.php'],
            'loans'        => ['My Loans',        'book-open', 'member/my_loans.php'],
            'reservations' => ['My Reservations', 'bookmark',  'member/my_reservations.php'],
            'history'      => ['My History',      'clock',     'member/my_history.php'],
            'profile'      => ['My Profile',      'user',      'member/profile.php'],
        ],
    ],
];

$sidebarMenu = $menus[user_role() ?? ''] ?? [];
?>
<aside class="sidebar" id="sidebar">
    <nav class="sidebar-nav" aria-label="Main menu">
<?php foreach ($sidebarMenu as $section => $items): ?>
        <div class="sidebar-section"><?= e($section) ?></div>
<?php   foreach ($items as $key => [$label, $iconName, $path]): ?>
<?php     if (is_file(BASE_PATH . '/' . $path)): ?>
        <a class="sidebar-link<?= $key === $activeMenu ? ' active' : '' ?>" href="<?= e(url($path)) ?>"<?= $key === $activeMenu ? ' aria-current="page"' : '' ?>>
            <span class="sidebar-icon"><?= lms_icon($iconName, 17) ?></span>
            <span><?= e($label) ?></span>
        </a>
<?php     else: ?>
        <span class="sidebar-link disabled" title="This page is unavailable">
            <span class="sidebar-icon"><?= lms_icon($iconName, 17) ?></span>
            <span><?= e($label) ?></span><span class="soon">soon</span>
        </span>
<?php     endif; ?>
<?php   endforeach; ?>
<?php endforeach; ?>
    </nav>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
