<?php
require_once __DIR__.'/../../includes/init.php'; require_role('admin');
$errors=[];$memberId=(int)input_str($_POST,'member_id');$bookId=(int)input_str($_POST,'book_id');
if(is_post()){
 if(!csrf_verify()){$errors['_form']='Your session expired. Please try again.';}else{
  if($memberId<1)$errors['member_id']='Select a member.';
  if($bookId<1)$errors['book_id']='Select a book.';
  if(!$errors){
   try{
    $pdo=db();$pdo->beginTransaction();
    $b=$pdo->prepare('SELECT * FROM books WHERE book_id=? FOR UPDATE');$b->execute([$bookId]);$book=$b->fetch();
    $m=$pdo->prepare("SELECT m.*,u.status,u.full_name FROM members m JOIN users u ON u.user_id=m.user_id WHERE m.member_id=? FOR UPDATE");$m->execute([$memberId]);$member=$m->fetch();
    if(!$member||$member['status']!=='active'||$member['membership_status']!=='active')throw new InvalidArgumentException('Member account is inactive.');
    if(!$book)throw new InvalidArgumentException('Book not found.');
    if((int)$book['available_copies']<1)throw new InvalidArgumentException('No copies are available.');
    $c=$pdo->prepare("SELECT COUNT(*) FROM transactions WHERE member_id=? AND status='borrowed'");$c->execute([$memberId]);if((int)$c->fetchColumn()>=(int)$member['max_loans'])throw new InvalidArgumentException('Member loan limit reached.');
    $open=$pdo->prepare("SELECT 1 FROM transactions WHERE member_id=? AND book_id=? AND status='borrowed'");$open->execute([$memberId,$bookId]);if($open->fetchColumn())throw new InvalidArgumentException('This member already has this book on loan.');
    $pdo->prepare('UPDATE books SET available_copies=available_copies-1 WHERE book_id=?')->execute([$bookId]);
    $pdo->prepare("INSERT INTO transactions (member_id,book_id,issued_by,borrow_date,due_date,status) VALUES (?,?,?,CURDATE(),DATE_ADD(CURDATE(),INTERVAL ? DAY),'borrowed')")->execute([$memberId,$bookId,current_user()['user_id'],LOAN_DAYS]);
    $tx=(int)$pdo->lastInsertId();log_activity(current_user()['user_id'],'issue_book','Issued direct loan #'.$tx.' to '.$member['full_name'].' for "'.$book['title'].'"','transaction',$tx);$pdo->commit();
    flash_set('success','Book issued successfully.');redirect('admin/transactions/index.php');
   }catch(InvalidArgumentException $ex){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();$errors['_form']=$ex->getMessage();}
   catch(PDOException $ex){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();error_log('[LMS] direct book issue failed: '.$ex->getMessage());$errors['_form']='The book could not be issued. Please try again later.';}
   catch(Throwable $ex){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();throw $ex;}
  }
 }
}
$members=db()->query("SELECT m.member_id,u.full_name,m.student_no FROM members m JOIN users u ON u.user_id=m.user_id WHERE u.status='active' AND m.membership_status='active' ORDER BY u.full_name")->fetchAll();
$books=db()->query("SELECT book_id,title,available_copies FROM books WHERE available_copies>0 ORDER BY title")->fetchAll();
$pageTitle='Issue Book';$activeMenu='issue';$pageStyles=['css/admin.css'];include BASE_PATH.'/includes/header.php';?>
<div class="page-header"><h1>Issue a Book</h1></div><div class="card"><form method="post"><?=csrf_field()?><?php if(isset($errors['_form'])):?><div class="alert alert-error"><span><?=e($errors['_form'])?></span></div><?php endif;?>
<div class="form-grid"><div class="form-group"><label for="member_id">Member</label><select id="member_id" name="member_id" class="form-control"><option value="">Select member...</option><?php foreach($members as $m):?><option value="<?=$m['member_id']?>"<?=$memberId==$m['member_id']?' selected':''?>><?=e($m['full_name'].' ('.$m['student_no'].')')?></option><?php endforeach;?></select><?=isset($errors['member_id'])?'<div class="form-error">'.e($errors['member_id']).'</div>':''?></div>
<div class="form-group"><label for="book_id">Available book</label><select id="book_id" name="book_id" class="form-control"><option value="">Select book...</option><?php foreach($books as $b):?><option value="<?=$b['book_id']?>"<?=$bookId==$b['book_id']?' selected':''?>><?=e($b['title'].' ('.$b['available_copies'].' available)')?></option><?php endforeach;?></select><?=isset($errors['book_id'])?'<div class="form-error">'.e($errors['book_id']).'</div>':''?></div></div><button class="btn btn-primary" data-confirm="Issue this book to the selected member?">Issue Book</button></form></div>
<?php include BASE_PATH.'/includes/footer.php';?>
