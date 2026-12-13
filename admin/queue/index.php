<?php
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');

$queue = LendingModel::pendingBorrowQueue();
$items = $queue->display();
$next = $queue->peek();

$pageTitle = 'Borrow Request Queue';
$activeMenu = 'queue';
$pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Borrow Request Queue</h1>
        <div class="muted">Pending requests are processed first-in, first-out.</div>
    </div>
    <a class="btn btn-secondary" href="<?= e(url('admin/borrowing/requests.php')) ?>">All Requests</a>
</div>

<div class="card">
    <div class="card-head">
        <h2>Next Request</h2>
        <span class="badge badge-info"><?= (int) $queue->count() ?> pending</span>
    </div>
<?php if ($next === null): ?>
    <div class="empty-note">The queue is empty. New pending requests will appear here.</div>
<?php else: ?>
    <p><strong>Request #<?= (int) $next['request_id'] ?></strong> &middot;
        <?= e($next['full_name']) ?> &middot; <?= e($next['book_title']) ?> &middot;
        <?= e(format_datetime($next['requested_at'])) ?></p>
    <div class="quick-links">
        <form method="post" action="<?= e(url('admin/borrowing/requests.php')) ?>"
              data-confirm="Approve the next request and issue the book?">
            <?= csrf_field() ?>
            <input type="hidden" name="request_id" value="<?= (int) $next['request_id'] ?>">
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="return_to" value="queue">
            <button type="submit" class="btn btn-success">Process Next: Approve</button>
        </form>
        <form method="post" action="<?= e(url('admin/borrowing/requests.php')) ?>"
              data-confirm="Reject the next request and remove it from the pending queue?">
            <?= csrf_field() ?>
            <input type="hidden" name="request_id" value="<?= (int) $next['request_id'] ?>">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="return_to" value="queue">
            <button type="submit" class="btn btn-danger">Process Next: Reject</button>
        </form>
    </div>
<?php endif; ?>
</div>

<div class="card">
    <div class="card-head"><h2>Display Queue</h2></div>
<?php if (!$items): ?>
    <div class="empty-note">No requests to display.</div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Position</th><th>Request ID</th><th>Member</th><th>Book</th><th>Request Date</th><th>Status</th></tr>
            </thead>
            <tbody>
<?php foreach ($items as $index => $request): ?>
                <tr>
                    <td><?= (int) ($index + 1) ?><?= $index === 0 ? ' (next)' : '' ?></td>
                    <td><?= (int) $request['request_id'] ?></td>
                    <td><?= e($request['full_name']) ?></td>
                    <td><?= e($request['book_title']) ?></td>
                    <td><?= e(format_datetime($request['requested_at'])) ?></td>
                    <td><span class="badge badge-warning"><?= e(ucfirst($request['status'])) ?></span></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
