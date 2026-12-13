<?php
/** admin/dashboard.php  -  administrator dashboard. Every number comes from MySQL (see DashboardModel). */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');

$s        = DashboardModel::stats();
$activity = DashboardModel::recentActivity(10);

/** A card links only when its destination exists in this installation. */
$linkIf = static fn(string $path): ?string => is_file(BASE_PATH . '/' . $path) ? url($path) : null;

$cards = [
    ['Total Books',            (int) $s['total_books'],           (int) $s['titles'] . ' titles in the catalog',                'tone-blue',   '&#128218;', $linkIf('admin/books/index.php')],
    ['Available Books',        (int) $s['available_books'],       'on the shelf, in ' . (int) $s['available_titles'] . ' titles', 'tone-green',  '&#9989;',   $linkIf('admin/books/index.php') ? url('admin/books/index.php?availability=available') : null],
    ['Borrowed Books',         (int) $s['borrowed_books'],        (int) $s['overdue_books'] . ' overdue',                       'tone-orange', '&#128214;', $linkIf('admin/transactions/index.php')],
    ['Registered Members',     (int) $s['members'],               (int) $s['active_members'] . ' active',                       'tone-purple', '&#128101;', $linkIf('admin/members/index.php')],
    ['Pending Borrow Requests',(int) $s['pending_requests'],      'waiting in FIFO queue',                                     'tone-red',    '&#128229;', $linkIf('admin/queue/index.php')],
    ['Pending Reservations',   (int) $s['pending_reservations'],  (int) $s['ready_reservations'] . ' ready for pickup',         'tone-teal',   '&#128278;', $linkIf('admin/reservations/index.php')],
];

$icons = [
    'login' => '&#128273;', 'add_book' => '&#10133;', 'edit_book' => '&#9999;&#65039;', 'delete_book' => '&#128465;&#65039;',
    'add_category' => '&#127991;&#65039;', 'edit_category' => '&#127991;&#65039;', 'delete_category' => '&#128465;&#65039;',
    'add_member' => '&#128100;', 'edit_member' => '&#128100;', 'suspend_member' => '&#128683;',
    'request_borrow' => '&#128229;', 'approve_request' => '&#9989;', 'reject_request' => '&#10060;',
    'issue_book' => '&#128228;', 'return_book' => '&#8617;&#65039;', 'reserve_book' => '&#128278;',
    'cancel_reservation' => '&#10060;', 'expire_reservation' => '&#8987;', 'undo_action' => '&#8630;&#65039;',
];

$pageTitle = 'Dashboard'; $activeMenu = 'dashboard'; $pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Librarian Dashboard</h1>
        <div class="muted">Welcome back, <?= e(current_user()['full_name']) ?>. Here is the library right now.</div>
    </div>
    <a class="btn btn-primary" href="<?= e(url('admin/books/add.php')) ?>">+ Add Book</a>
</div>

<div class="stats-grid stats-6">
<?php foreach ($cards as [$label, $value, $sub, $tone, $icon, $link]): ?>
    <div class="stat-card has-icon <?= e($tone) ?>">
        <div class="stat-icon" aria-hidden="true"><?= $icon ?></div>
        <div class="stat-body">
            <div class="stat-value"><?= number_format($value) ?></div>
            <div class="stat-label"><?= e($label) ?></div>
            <div class="stat-sub"><?= e($sub) ?></div>
        </div>
<?php if ($link): ?>
        <a class="stat-link" href="<?= e($link) ?>" aria-label="<?= e($label) ?>: open"></a>
<?php endif; ?>
    </div>
<?php endforeach; ?>
</div>

<div class="dash-grid">
    <section class="card" aria-labelledby="recentTitle">
        <div class="card-head">
            <h2 id="recentTitle">Recent Library Activities</h2>
<?php if ($linkIf('admin/logs/index.php')): ?>
            <a href="<?= e(url('admin/logs/index.php')) ?>">View all</a>
<?php endif; ?>
        </div>
<?php if (!$activity): ?>
        <div class="empty-note">No activity has been recorded yet.</div>
<?php else: ?>
        <ul class="activity-list">
<?php foreach ($activity as $a): ?>
            <li class="activity-item">
                <span class="activity-icon" aria-hidden="true"><?= $icons[$a['action_type']] ?? '&#128221;' ?></span>
                <div class="activity-main">
                    <div class="activity-text"><?= e($a['description']) ?></div>
                    <div class="activity-meta"><?= e($a['full_name'] ?? 'System') ?> &middot; <?= e(format_datetime($a['created_at'])) ?></div>
                </div>
            </li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
    </section>

    <section class="card" aria-labelledby="quickTitle">
        <div class="card-head"><h2 id="quickTitle">Quick Actions</h2></div>
        <div class="quick-links">
            <a class="btn btn-primary" href="<?= e(url('admin/books/add.php')) ?>">&#10133; Add a book</a>
            <a class="btn btn-secondary" href="<?= e(url('admin/books/index.php')) ?>">&#128218; Manage books</a>
            <a class="btn btn-secondary" href="<?= e(url('admin/categories/index.php')) ?>">&#127991;&#65039; Manage categories (<?= (int) $s['categories'] ?>)</a>
            <a class="btn btn-secondary" href="<?= e(url('admin/queue/index.php')) ?>">&#128203; Manage request queue (<?= (int) $s['pending_requests'] ?>)</a>
        </div>
    </section>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
