<?php
/**
 * includes/sidebar.php  -  role-based menu.
 * Each item: key => [label, icon, path relative to the project root].
 * A link whose page file does not exist yet is shown greyed out with "soon",
 * and becomes a normal link automatically as soon as that page is created.
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

$menus = [
    'admin' => [
        'Overview' => [
            'dashboard'    => ['Dashboard',        '&#127968;', 'admin/dashboard.php'],
        ],
        'Catalog' => [
            'books'        => ['Books',            '&#128218;', 'admin/books/index.php'],
            'categories'   => ['Categories',       '&#127991;', 'admin/categories/index.php'],
            'members'      => ['Members',          '&#128101;', 'admin/members/index.php'],
        ],
        'Circulation' => [
            'requests'     => ['Borrow Requests',  '&#128229;', 'admin/borrowing/requests.php'],
            'queue'        => ['Request Queue',    '&#128203;', 'admin/queue/index.php'],
            'issue'        => ['Issue Book',       '&#128228;', 'admin/borrowing/issue.php'],
            'returns'      => ['Return Book',      '&#8617;&#65039;', 'admin/returns/return.php'],
            'reservations' => ['Reservations',     '&#128278;', 'admin/reservations/index.php'],
        ],
        'Records' => [
            'transactions' => ['Transactions',     '&#129534;', 'admin/transactions/index.php'],
            'logs'         => ['Activity Logs',    '&#128221;', 'admin/logs/index.php'],
            'dsa_lab'      => ['DSA Lab',          '&#129514;', 'admin/dsa_lab/index.php'],
        ],
    ],
    'member' => [
        'My Library' => [
            'dashboard'    => ['Dashboard',        '&#127968;', 'member/dashboard.php'],
            'catalog'      => ['Browse Catalog',   '&#128218;', 'member/catalog.php'],
            'loans'        => ['My Loans',         '&#128214;', 'member/my_loans.php'],
            'reservations' => ['My Reservations',  '&#128278;', 'member/my_reservations.php'],
            'history'      => ['My History',       '&#128340;', 'member/my_history.php'],
            'profile'      => ['My Profile',       '&#128100;', 'member/profile.php'],
        ],
    ],
];

$sidebarMenu = $menus[user_role() ?? ''] ?? [];
?>
<aside class="sidebar" id="sidebar">
    <nav class="sidebar-nav" aria-label="Main menu">
<?php foreach ($sidebarMenu as $section => $items): ?>
        <div class="sidebar-section"><?= e($section) ?></div>
<?php   foreach ($items as $key => [$label, $icon, $path]): ?>
<?php     if (is_file(BASE_PATH . '/' . $path)): ?>
        <a class="sidebar-link<?= $key === $activeMenu ? ' active' : '' ?>" href="<?= e(url($path)) ?>">
            <span class="sidebar-icon"><?= $icon ?></span><?= e($label) ?>
        </a>
<?php     else: ?>
        <span class="sidebar-link disabled" title="This page is built in a later step">
            <span class="sidebar-icon"><?= $icon ?></span><?= e($label) ?><span class="soon">soon</span>
        </span>
<?php     endif; ?>
<?php   endforeach; ?>
<?php endforeach; ?>
    </nav>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
