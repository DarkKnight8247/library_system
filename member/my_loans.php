<?php
require_once __DIR__.'/../includes/init.php';require_role('member');
$memberId=(int)current_user()['member_id'];
$st=db()->prepare("SELECT t.*,b.title,b.isbn FROM transactions t JOIN books b ON b.book_id=t.book_id WHERE t.member_id=? AND t.status='borrowed' ORDER BY t.due_date");
$st->execute([$memberId]);$loans=$st->fetchAll();
$pageTitle='My Loans';$activeMenu='loans';$pageStyles=['css/admin.css'];include BASE_PATH.'/includes/header.php';?>
<div class="page-header"><h1>Currently Borrowed</h1></div><div class="card"><?php if(!$loans):?><div class="empty-note">You have no currently borrowed books.</div><?php else:?><div class="table-wrap"><table class="table"><thead><tr><th>Transaction</th><th>Book</th><th>ISBN</th><th>Borrowed</th><th>Due</th><th>Status</th></tr></thead><tbody><?php foreach($loans as $t):$over=$t['due_date']<date('Y-m-d')?><tr><td><?=$t['transaction_id']?></td><td><?=e($t['title'])?></td><td><?=e($t['isbn'])?></td><td><?=e(format_date($t['borrow_date']))?></td><td><?=e(format_date($t['due_date']))?></td><td><span class="badge <?=$over?'badge-danger':'badge-info'?>"><?=$over?'Overdue':'Borrowed'?></span></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div>
<?php include BASE_PATH.'/includes/footer.php';?>
