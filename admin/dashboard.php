<?php
/**
 * admin/dashboard.php  -  PLACEHOLDER. Shows live database counts to prove the layout,
 * session, role guard and database connection work together. The full dashboard comes later.
 */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');

$counts = db()->query(
    "SELECT (SELECT COUNT(*) FROM books)                                   AS titles,
            (SELECT COUNT(*) FROM members)                                 AS members,
            (SELECT COUNT(*) FROM transactions WHERE status = 'borrowed')  AS active_loans,
            (SELECT COUNT(*) FROM borrow_requests WHERE status = 'pending') AS pending_requests"
)->fetch();

$pageTitle  = 'Dashboard';
$activeMenu = 'dashboard';
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header"><h1>Librarian Dashboard</h1></div>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-value"><?= (int) $counts['titles'] ?></div><div class="stat-label">Book titles</div></div>
    <div class="stat-card"><div class="stat-value"><?= (int) $counts['members'] ?></div><div class="stat-label">Members</div></div>
    <div class="stat-card"><div class="stat-value"><?= (int) $counts['active_loans'] ?></div><div class="stat-label">Active loans</div></div>
    <div class="stat-card"><div class="stat-value"><?= (int) $counts['pending_requests'] ?></div><div class="stat-label">Pending requests</div></div>
</div>

<div class="card">
    <h2>Project setup complete</h2>
    <p>Welcome, <?= e(current_user()['full_name']) ?>. The numbers above come straight from MySQL, so the database connection, session and layout are working.</p>
    <p class="muted">This is a placeholder page. The real dashboard (queue peek, recent-activity stack, and more) is built in a later stage.</p>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
