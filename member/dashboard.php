<?php
require_once __DIR__.'/../includes/init.php';require_role('member');
$user=current_user();$memberId=(int)$user['member_id'];
$status=LendingModel::memberStatus($memberId);
$st=db()->prepare("SELECT COUNT(*) FROM books WHERE available_copies>0");$st->execute();$available=(int)$st->fetchColumn();
$st=db()->prepare("SELECT COUNT(*) FROM borrow_requests WHERE member_id=? AND status='pending'");$st->execute([$memberId]);$pending=(int)$st->fetchColumn();
$st=db()->prepare("SELECT COUNT(*) FROM reservations WHERE member_id=? AND status IN ('waiting','ready')");$st->execute([$memberId]);$reservations=(int)$st->fetchColumn();
$st=db()->prepare("SELECT t.*,b.title FROM transactions t JOIN books b ON b.book_id=t.book_id WHERE t.member_id=? AND t.status='borrowed' ORDER BY t.due_date");$st->execute([$memberId]);$loans=$st->fetchAll();
$overdue=array_filter($loans,fn($t)=>$t['due_date']<date('Y-m-d'));
$st=db()->prepare("SELECT t.*,b.title FROM transactions t JOIN books b ON b.book_id=t.book_id WHERE t.member_id=? ORDER BY t.borrow_date DESC,t.transaction_id DESC LIMIT 5");$st->execute([$memberId]);$recent=$st->fetchAll();
$pageTitle='Dashboard';$activeMenu='dashboard';$pageStyles=['css/admin.css'];include BASE_PATH.'/includes/header.php';?>
<div class="page-header"><div><h1>Welcome, <?=e($user['full_name'])?></h1><div class="muted">Member account dashboard</div></div><a class="btn btn-primary" href="<?=e(url('member/catalog.php'))?>">Browse Catalog</a></div>
<div class="stats-grid">
<div class="stat-card"><div class="stat-value"><?=$available?></div><div class="stat-label">Available book titles with copies</div></div>
<div class="stat-card"><div class="stat-value"><?=count($loans)?></div><div class="stat-label">Currently borrowed</div></div>
<div class="stat-card"><div class="stat-value"><?=$pending?></div><div class="stat-label">Pending borrowing requests</div></div>
<div class="stat-card"><div class="stat-value"><?=$reservations?></div><div class="stat-label">Active reservations</div></div>
<div class="stat-card"><div class="stat-value"><?=count($overdue)?></div><div class="stat-label">Overdue books</div></div>
</div>
<div class="dash-grid">
<section class="card"><div class="card-head"><h2>Currently Borrowed</h2><a href="<?=e(url('member/my_loans.php'))?>">View all</a></div><?php if(!$loans):?><div class="empty-note">No books are currently borrowed.</div><?php else:?><div class="table-wrap"><table class="table"><thead><tr><th>Book</th><th>Due</th><th>Status</th></tr></thead><tbody><?php foreach($loans as $t):?><tr><td><?=e($t['title'])?></td><td><?=e(format_date($t['due_date']))?></td><td><span class="badge <?=$t['due_date']<date('Y-m-d')?'badge-danger':'badge-info'?>"><?=$t['due_date']<date('Y-m-d')?'Overdue':'Borrowed'?></span></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section>
<section class="card"><div class="card-head"><h2>Recent Activities</h2><a href="<?=e(url('member/my_history.php'))?>">View history</a></div><?php if(!$recent):?><div class="empty-note">No borrowing activity yet.</div><?php else:?><ul class="activity-list"><?php foreach($recent as $t):?><li class="activity-item"><div class="activity-main"><div class="activity-text"><?=e($t['title'])?></div><div class="activity-meta"><?=e(ucfirst($t['status']))?> &middot; <?=e(format_date($t['borrow_date']))?></div></div></li><?php endforeach;?></ul><?php endif;?></section>
</div>
<?php include BASE_PATH.'/includes/footer.php';?>
