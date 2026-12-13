<?php
require_once __DIR__.'/../../includes/init.php'; require_role('admin');
if(is_post()){
 if(!csrf_verify()){flash_set('error','Your session expired. Please try again.');}
 else{
  $action=post_str('action');
  try{
   if($action==='process'){LendingModel::processWaiting((int)post_str('book_id'),current_user()['user_id']);flash_set('success','Waiting list was processed.');}
   elseif($action==='fulfill'){LendingModel::fulfillReservation((int)post_str('reservation_id'),current_user()['user_id']);flash_set('success','Reservation fulfilled and a loan was recorded.');}
   else throw new InvalidArgumentException('Invalid action.');
  }catch(InvalidArgumentException $ex){flash_set('error',$ex->getMessage());}
   catch(PDOException $ex){error_log('[LMS] reservation processing failed: '.$ex->getMessage());flash_set('error','The reservation could not be processed. Please try again later.');}
 }
 redirect('admin/reservations/index.php');
}
$status=input_str($_GET,'status');if(!in_array($status,['waiting','ready','fulfilled','cancelled','expired',''],true))$status='';
$sql="SELECT r.*,b.title,b.available_copies,u.full_name,m.member_id FROM reservations r JOIN books b ON b.book_id=r.book_id JOIN members m ON m.member_id=r.member_id JOIN users u ON u.user_id=m.user_id";
$params=[];if($status){$sql.=" WHERE r.status=?";$params[]=$status;} $sql.=" ORDER BY r.status='waiting' DESC,r.status='ready' DESC,r.reserved_at ASC,r.reservation_id ASC";
$st=db()->prepare($sql);$st->execute($params);$reservations=$st->fetchAll();
$pageTitle='Reservations';$activeMenu='reservations';$pageStyles=['css/admin.css'];include BASE_PATH.'/includes/header.php';?>
<div class="page-header"><h1>Reservations</h1></div>
<div class="card"><form method="get" class="toolbar"><div class="field field-sm"><label for="status">Status</label><select id="status" name="status" class="form-control"><option value="">All</option><?php foreach(['waiting','ready','fulfilled','cancelled','expired'] as $s):?><option value="<?=$s?>"<?=$status==$s?' selected':''?>><?=ucfirst($s)?></option><?php endforeach;?></select></div><div class="actions"><button class="btn btn-primary">Filter</button></div></form></div>
<div class="card"><?php if(!$reservations):?><div class="empty-note">No reservations match this filter.</div><?php else:?><div class="table-wrap"><table class="table"><thead><tr><th>ID</th><th>Member</th><th>Book</th><th>Available Copies</th><th>Reserved</th><th>Notified</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($reservations as $r):?><tr><td><?=$r['reservation_id']?></td><td><a href="<?=e(url('admin/members/view.php?id='.$r['member_id']))?>"><?=e($r['full_name'])?></a></td><td><?=e($r['title'])?></td><td><?=$r['available_copies']?></td><td><?=e(format_datetime($r['reserved_at']))?></td><td><?=e(format_datetime($r['notified_at']))?></td><td><span class="badge <?=in_array($r['status'],['ready','fulfilled'],true)?'badge-success':($r['status']==='waiting'?'badge-warning':'badge-secondary')?>"><?=e(ucfirst($r['status']))?></span></td><td><?php if($r['status']==='waiting'&&$r['available_copies']>0):?><form method="post" class="inline-form"><?=csrf_field()?> <input type="hidden" name="action" value="process"><input type="hidden" name="book_id" value="<?=$r['book_id']?>"><button class="btn btn-sm btn-primary">Process FIFO</button></form><?php elseif($r['status']==='ready'):?><form method="post" class="inline-form" data-confirm="Fulfill this reservation and create a loan?"><?=csrf_field()?> <input type="hidden" name="action" value="fulfill"><input type="hidden" name="reservation_id" value="<?=$r['reservation_id']?>"><button class="btn btn-sm btn-success">Fulfill</button></form><?php else:?>—<?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div>
<?php include BASE_PATH.'/includes/footer.php';?>
