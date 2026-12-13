<?php
require_once __DIR__.'/../includes/init.php';require_role('member');
$memberId=(int)current_user()['member_id'];
if(is_post()){
 if(!csrf_verify()){flash_set('error','Your session expired. Please try again.');}else{
  try{
   if(post_str('action')==='cancel_reservation')LendingModel::cancelReservation($memberId,(int)post_str('reservation_id'));
   elseif(post_str('action')==='cancel_request')LendingModel::cancelRequest($memberId,(int)post_str('request_id'));
   else throw new InvalidArgumentException('Invalid action.');
   flash_set('success','The pending record was cancelled.');
  }catch(InvalidArgumentException $ex){flash_set('error',$ex->getMessage());}
  catch(PDOException $ex){error_log('[LMS] member cancellation failed: '.$ex->getMessage());flash_set('error','The record could not be cancelled. Please try again later.');}
 }
 redirect('member/my_reservations.php');
}
$st=db()->prepare("SELECT r.*,b.title FROM reservations r JOIN books b ON b.book_id=r.book_id WHERE r.member_id=? ORDER BY r.reserved_at DESC");$st->execute([$memberId]);$reservations=$st->fetchAll();
$st=db()->prepare("SELECT br.*,b.title FROM borrow_requests br JOIN books b ON b.book_id=br.book_id WHERE br.member_id=? AND br.status='pending' ORDER BY br.requested_at");$st->execute([$memberId]);$requests=$st->fetchAll();
$pageTitle='My Reservations';$activeMenu='reservations';$pageStyles=['css/admin.css'];include BASE_PATH.'/includes/header.php';?>
<div class="page-header"><h1>Reservations and Pending Requests</h1></div>
<div class="card"><h2>Pending Borrow Requests</h2><?php if(!$requests):?><div class="empty-note">No pending borrowing requests.</div><?php else:?><div class="table-wrap"><table class="table"><thead><tr><th>Request</th><th>Book</th><th>Requested</th><th>Action</th></tr></thead><tbody><?php foreach($requests as $r):?><tr><td><?=$r['request_id']?></td><td><?=e($r['title'])?></td><td><?=e(format_datetime($r['requested_at']))?></td><td><form method="post" data-confirm="Cancel this pending borrowing request?"><?=csrf_field()?> <input type="hidden" name="action" value="cancel_request"><input type="hidden" name="request_id" value="<?=$r['request_id']?>"><button class="btn btn-sm btn-danger">Cancel</button></form></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div>
<div class="card"><h2>Reservations</h2><?php if(!$reservations):?><div class="empty-note">No reservations.</div><?php else:?><div class="table-wrap"><table class="table"><thead><tr><th>ID</th><th>Book</th><th>Reserved</th><th>Notified</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($reservations as $r):?><tr><td><?=$r['reservation_id']?></td><td><?=e($r['title'])?></td><td><?=e(format_datetime($r['reserved_at']))?></td><td><?=e(format_datetime($r['notified_at']))?></td><td><span class="badge <?=in_array($r['status'],['ready','fulfilled'],true)?'badge-success':($r['status']==='waiting'?'badge-warning':'badge-secondary')?>"><?=e(ucfirst($r['status']))?></span></td><td><?php if(in_array($r['status'],['waiting','ready'],true)):?><form method="post" data-confirm="Cancel this reservation?"><?=csrf_field()?> <input type="hidden" name="action" value="cancel_reservation"><input type="hidden" name="reservation_id" value="<?=$r['reservation_id']?>"><button class="btn btn-sm btn-danger">Cancel</button></form><?php else:?>—<?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div>
<?php include BASE_PATH.'/includes/footer.php';?>
