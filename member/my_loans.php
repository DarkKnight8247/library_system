<?php
require_once __DIR__ . '/../includes/init.php';
require_role('member');
require_once BASE_PATH . '/includes/book_cover.php';

$memberId = (int) current_user()['member_id'];
$st = db()->prepare("SELECT t.*,b.title,b.isbn FROM transactions t JOIN books b ON b.book_id=t.book_id WHERE t.member_id=? AND t.status='borrowed' ORDER BY t.due_date");
$st->execute([$memberId]);
$loans = $st->fetchAll();

$pageTitle = 'My Loans';
$activeMenu = 'loans';
$pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <div class="page-heading-copy">
        <div class="section-kicker">Your Reading Desk</div>
        <h1>Currently Borrowed</h1>
        <div class="muted">Track your active loans and upcoming due dates.</div>
    </div>
    <a class="btn btn-primary btn-pill" href="<?= e(url('member/catalog.php')) ?>">Browse More Books</a>
</div>

<div class="card">
<?php if (!$loans): ?>
    <div class="empty-note">You have no currently borrowed books.</div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Cover</th><th>Transaction</th><th>Book</th><th>ISBN</th><th>Borrowed</th><th>Due</th><th>Status</th></tr>
            </thead>
            <tbody>
<?php foreach ($loans as $t): $over = $t['due_date'] < date('Y-m-d'); ?>
                <tr>
                    <td><?php lms_render_book_cover($t, 'admin-table-cover'); ?></td>
                    <td>#<?= (int) $t['transaction_id'] ?></td>
                    <td class="cell-title"><a href="<?= e(url('member/book.php?id=' . (int) $t['book_id'])) ?>"><?= e($t['title']) ?></a></td>
                    <td class="mono"><?= e($t['isbn']) ?></td>
                    <td><?= e(format_date($t['borrow_date'])) ?></td>
                    <td><?= e(format_date($t['due_date'])) ?></td>
                    <td><span class="badge <?= $over ? 'badge-danger' : 'badge-info' ?>"><?= $over ? 'Overdue' : 'Borrowed' ?></span></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
