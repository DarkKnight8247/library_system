<?php
/** admin/dashboard.php  -  administrator dashboard. Every number comes from MySQL (see DashboardModel). */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once BASE_PATH . '/includes/icons.php';

$s        = DashboardModel::stats();
$activity = DashboardModel::recentActivity(10);

/** A card links only when its destination exists in this installation. */
$linkIf = static fn(string $path): ?string => is_file(BASE_PATH . '/' . $path) ? url($path) : null;

$cards = [
    ['Total Books',             (int) $s['total_books'],          (int) $s['titles'] . ' titles in the catalog',                 'tone-blue',   'books',        $linkIf('admin/books/index.php')],
    ['Available Books',         (int) $s['available_books'],      'on the shelf, in ' . (int) $s['available_titles'] . ' titles', 'tone-green',  'check-circle', $linkIf('admin/books/index.php') ? url('admin/books/index.php?availability=available') : null],
    ['Borrowed Books',          (int) $s['borrowed_books'],       (int) $s['overdue_books'] . ' overdue',                        'tone-orange', 'book-open',    $linkIf('admin/transactions/index.php')],
    ['Registered Members',      (int) $s['members'],              (int) $s['active_members'] . ' active',                        'tone-purple', 'users',        $linkIf('admin/members/index.php')],
    ['Pending Borrow Requests', (int) $s['pending_requests'],     'waiting in FIFO queue',                                       'tone-red',    'inbox',        $linkIf('admin/queue/index.php')],
    ['Pending Reservations',    (int) $s['pending_reservations'], (int) $s['ready_reservations'] . ' ready for pickup',          'tone-teal',   'bookmark',     $linkIf('admin/reservations/index.php')],
];

$icons = [
    'login' => 'key', 'add_book' => 'plus', 'edit_book' => 'edit', 'delete_book' => 'trash',
    'add_category' => 'tag', 'edit_category' => 'tag', 'delete_category' => 'trash',
    'add_member' => 'user', 'edit_member' => 'user', 'suspend_member' => 'user-x',
    'request_borrow' => 'inbox', 'approve_request' => 'check-circle', 'reject_request' => 'x-circle',
    'issue_book' => 'send', 'return_book' => 'return', 'reserve_book' => 'bookmark',
    'cancel_reservation' => 'x-circle', 'expire_reservation' => 'hourglass', 'undo_action' => 'undo',
];

$pageTitle = 'Dashboard'; $activeMenu = 'dashboard'; $pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<section class="hero-banner hero-banner--admin" aria-label="Librarian overview">
    <div>
        <div class="hero-eyebrow">Librarian Desk &middot; <?= e(date('l, F j, Y')) ?></div>
        <h1 class="hero-title">Welcome back, <em><?= e(current_user()['full_name']) ?></em>.</h1>
        <p class="hero-subtitle">
            Here is your live reading room snapshot—<?= number_format((int) $s['available_books']) ?> copies on the shelf, <?= number_format((int) $s['pending_requests']) ?> pending in the FIFO queue, and <?= number_format((int) $s['overdue_books']) ?> overdue.
        </p>
        <div class="hero-actions">
            <a class="btn btn-primary btn-pill" href="<?= e(url('admin/books/add.php')) ?>"><?= lms_icon('plus', 15) ?> Add Book</a>
            <a class="btn btn-hero-ghost btn-pill" href="<?= e(url('admin/queue/index.php')) ?>"><?= lms_icon('queue', 15) ?> Request Queue (<?= (int) $s['pending_requests'] ?>)</a>
        </div>
    </div>
</section>

<section class="editorial-band editorial-band--parchment admin-band" aria-label="Library overview metrics">
    <div class="editorial-band-inner">
        <div class="section-kicker mb-1">Live Catalog &amp; Circulation</div>
        <div class="stats-grid stats-6" style="margin-bottom:0;">
<?php foreach ($cards as [$label, $value, $sub, $tone, $iconName, $link]): ?>
            <div class="stat-card has-icon <?= e($tone) ?>">
                <div class="stat-icon" aria-hidden="true"><?= lms_icon($iconName, 21) ?></div>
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
    </div>
</section>

<section class="editorial-band editorial-band--ivory admin-band" aria-label="Activity and quick actions">
    <svg class="editorial-band-exlibris" viewBox="0 0 220 220" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="16" y="16" width="188" height="188" rx="10"/>
        <rect x="24" y="24" width="172" height="172" rx="6" stroke-dasharray="3 4"/>
        <path d="M56 140 C78 124, 96 102, 110 74 C124 102, 142 124, 164 140"/>
        <path d="M110 52 L110 156"/>
        <path d="M110 92 C94 84, 82 72, 76 58 C92 64, 104 76, 110 92 Z"/>
        <path d="M110 92 C126 84, 138 72, 144 58 C128 64, 116 76, 110 92 Z"/>
        <path d="M110 120 C90 116, 76 104, 68 90 C86 94, 100 106, 110 120 Z"/>
        <path d="M110 120 C130 116, 144 104, 152 90 C134 94, 120 106, 110 120 Z"/>
        <text x="110" y="180" text-anchor="middle" font-family="Georgia, serif" font-size="14" letter-spacing="4" fill="currentColor" stroke="none">EX LIBRIS</text>
    </svg>
    <div class="editorial-band-inner">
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
                        <span class="activity-icon" aria-hidden="true"><?= lms_icon($icons[$a['action_type']] ?? 'activity', 16) ?></span>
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
                    <a class="btn btn-primary" href="<?= e(url('admin/books/add.php')) ?>"><?= lms_icon('plus', 16) ?> Add a book</a>
                    <a class="btn btn-secondary" href="<?= e(url('admin/books/index.php')) ?>"><?= lms_icon('books', 16) ?> Manage books</a>
                    <a class="btn btn-secondary" href="<?= e(url('admin/categories/index.php')) ?>"><?= lms_icon('tag', 16) ?> Manage categories (<?= (int) $s['categories'] ?>)</a>
                    <a class="btn btn-secondary" href="<?= e(url('admin/queue/index.php')) ?>"><?= lms_icon('queue', 16) ?> Manage request queue (<?= (int) $s['pending_requests'] ?>)</a>
                </div>
            </section>
        </div>
    </div>
</section>
<?php include BASE_PATH . '/includes/footer.php'; ?>
