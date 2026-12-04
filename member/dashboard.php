<?php
/** member/dashboard.php  -  PLACEHOLDER member home page (full version comes later). */
require_once __DIR__ . '/../includes/init.php';
require_role('member');

$user = current_user();
$st = db()->prepare("SELECT COUNT(*) FROM transactions WHERE member_id = ? AND status = 'borrowed'");
$st->execute([$user['member_id']]);
$myLoans = (int) $st->fetchColumn();

$pageTitle  = 'Dashboard';
$activeMenu = 'dashboard';
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header"><h1>My Dashboard</h1></div>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-value"><?= $myLoans ?></div><div class="stat-label">Books I currently have</div></div>
</div>

<div class="card">
    <h2>Welcome, <?= e($user['full_name']) ?></h2>
    <p>Your session and layout are working. Catalog browsing, loans, reservations and history are built in later stages.</p>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
