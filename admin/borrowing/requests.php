<?php
require_once __DIR__.'/../../includes/init.php'; require_role('admin');
if(is_post()){
 if(!csrf_verify()){flash_set('error','Your session expired. Please try again.');}
 else{
  $requestId=(int)post_str('request_id');$action=post_str('action');$remarks=trim(post_str('remarks'));
  try{
   if($action==='approve')LendingModel::approveRequest($requestId,current_user()['user_id'],$remarks?:null);
   elseif($action==='reject')LendingModel::rejectRequest($requestId,current_user()['user_id'],$remarks?:null);
   else throw new InvalidArgumentException('Invalid action.');
   flash_set('success',$action==='approve'?'Borrow request approved and the book was issued.':'Borrow request rejected.');
  }catch(InvalidArgumentException $ex){flash_set('error',$ex->getMessage());}
   catch(PDOException $ex){error_log('[LMS] borrow request processing failed: '.$ex->getMessage());flash_set('error','The request could not be processed. Please try again later.');}
 }
 redirect(post_str('return_to')==='queue'?'admin/queue/index.php':'admin/borrowing/requests.php');
}
$status=input_str($_GET,'status'); if(!in_array($status,['pending','approved','rejected','cancelled',''],true))$status='';
$sql="SELECT br.*, b.title,b.available_copies,u.full_name,m.member_id
 FROM borrow_requests br JOIN books b ON b.book_id=br.book_id JOIN members m ON m.member_id=br.member_id JOIN users u ON u.user_id=m.user_id";
$params=[];if($status!==''){$sql.=" WHERE br.status=?";$params[]=$status;} $sql.=" ORDER BY br.requested_at DESC";
$st=db()->prepare($sql);$st->execute($params);$requests=$st->fetchAll();
$queue=LendingModel::pendingBorrowQueue();$queueRows=$queue->display();$queuePositions=[];foreach($queueRows as $position=>$row){$queuePositions[(int)$row['request_id']]=$position+1;}$nextRequest=$queue->peek();
$pageTitle='Borrow Requests';$activeMenu='requests';$pageStyles=['css/admin.css'];include BASE_PATH.'/includes/header.php';?>
<div class="page-header"><h1>Borrow Requests</h1><a class="btn btn-primary" href="<?=e(url('admin/queue/index.php'))?>">Manage FIFO Queue</a></div>
<div class="card"><form method="get" class="toolbar"><div class="field field-sm"><label for="status">Status</label><select id="status" name="status" class="form-control"><option value="">All</option><?php foreach(['pending','approved','rejected','cancelled'] as $s):?><option value="<?=$s?>"<?=$status==$s?' selected':''?>><?=ucfirst($s)?></option><?php endforeach;?></select></div><div class="actions"><button class="btn btn-primary">Filter</button><?php if($status):?><a class="btn btn-secondary" href="<?=e(url('admin/borrowing/requests.php'))?>">Clear</a><?php endif;?></div></form></div>
<div class="card"><?php if(!$requests):?><div class="empty-note">No borrowing requests match this filter.</div><?php else:?><div class="table-wrap"><table class="table"><thead><tr><th>Queue Position</th><th>ID</th><th>Member</th><th>Book</th><th>Available</th><th>Requested</th><th>Status</th><th>Remarks</th><th>Actions</th></tr></thead><tbody><?php foreach($requests as $r):$position=$queuePositions[(int)$r['request_id']]??null;$isNext=$nextRequest&&((int)$nextRequest['request_id']===(int)$r['request_id']);?><tr><td><?=$position===null?'—':(int)$position?></td><td><?=$r['request_id']?></td><td><a href="<?=e(url('admin/members/view.php?id='.$r['member_id']))?>"><?=e($r['full_name'])?></a></td><td><?=e($r['title'])?></td><td><?=$r['available_copies']?></td><td><?=e(format_datetime($r['requested_at']))?></td><td><span class="badge <?= $r['status']==='approved'?'badge-success':($r['status']==='rejected'||$r['status']==='cancelled'?'badge-danger':'badge-warning')?>"><?=e(ucfirst($r['status']))?></span></td><td><?=e($r['remarks']??'—')?></td><td><?php if($r['status']==='pending'&&$isNext):?><form method="post" class="inline-form"><?=csrf_field()?> <input type="hidden" name="request_id" value="<?=$r['request_id']?>"><input type="hidden" name="action" value="approve"><button class="btn btn-sm btn-success" data-confirm="Approve and issue the next borrowing request?">Approve</button></form> <form method="post" class="inline-form" data-confirm="Reject the next borrowing request?"><?=csrf_field()?> <input type="hidden" name="request_id" value="<?=$r['request_id']?>"><input type="hidden" name="action" value="reject"><button class="btn btn-sm btn-danger">Reject</button></form><?php elseif($r['status']==='pending'):?>Wait for earlier requests<?php else:?>—<?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div>
<?php include BASE_PATH.'/includes/footer.php';?>
