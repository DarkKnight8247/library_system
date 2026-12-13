<?php
require_once __DIR__.'/../../includes/init.php'; require_role('admin');
$id=(int) input_str($_GET,'id'); $member=MemberModel::find($id);
if(!$member){flash_set('error','Member not found.');redirect('admin/members/index.php');}
$errors=[];$d=['full_name'=>$member['full_name'],'username'=>$member['username'],'email'=>$member['email'],'student_no'=>$member['student_no'],'course'=>$member['course'],'year_level'=>(string)$member['year_level'],'contact_no'=>$member['contact_no']??'','max_loans'=>(string)$member['max_loans']];
if(is_post()){
 if(!csrf_verify()){$errors['_form']='Your session expired. Please try again.';}else{
  foreach(array_keys($d) as $k){if(isset($_POST[$k])&&is_string($_POST[$k])){$d[$k]=trim($_POST[$k]);}}
  $len=str_len($d['full_name']); if($len<2||$len>100)$errors['full_name']='Full name must be 2 to 100 characters.';
  if(!preg_match('/^[A-Za-z0-9_.]{4,30}$/',$d['username']))$errors['username']='Username must be 4 to 30 characters.';
  if(!filter_var($d['email'],FILTER_VALIDATE_EMAIL))$errors['email']='Enter a valid email address.';
  if(!preg_match('/^\d{4}-\d{5}$/',$d['student_no']))$errors['student_no']='Use YYYY-NNNNN.';
  if(!preg_match('/^[0-9+\-\s()]{7,20}$/',$d['contact_no'])&&$d['contact_no']!=='')$errors['contact_no']='Enter a valid contact number.';
  if(!ctype_digit($d['year_level'])||(int)$d['year_level']<1||(int)$d['year_level']>6)$errors['year_level']='Select year level 1 to 6.';
  if(!ctype_digit($d['max_loans'])||(int)$d['max_loans']<1||(int)$d['max_loans']>10)$errors['max_loans']='Loan limit must be 1 to 10.';
  if(!isset($errors['email'])&&MemberModel::emailTaken(strtolower($d['email']),(int)$member['user_id']))$errors['email']='Email is already used.';
  if(!isset($errors['username'])&&MemberModel::usernameTaken($d['username'],(int)$member['user_id']))$errors['username']='Username is already used.';
  if(!isset($errors['student_no'])&&MemberModel::studentNoTaken($d['student_no'],$id))$errors['student_no']='Student number is already used.';
  if(!$errors){try{MemberModel::updateProfile($id,$d,current_user()['user_id']);flash_set('success','Member information was updated.');redirect('admin/members/view.php?id='.$id);}catch(PDOException $ex){error_log('[LMS] member record update failed: '.$ex->getMessage());flash_set('error','Member information could not be updated. Please try again later.');}}
 }
}
$pageTitle='Edit Member';$activeMenu='members';$pageStyles=['css/admin.css'];include BASE_PATH.'/includes/header.php';?>
<div class="page-header"><h1>Edit Member #<?= (int)$id?></h1><a class="btn btn-secondary" href="<?=e(url('admin/members/view.php?id='.$id))?>">Back</a></div>
<div class="card"><form method="post"><?=csrf_field()?><?php if(isset($errors['_form'])):?><div class="alert alert-error"><span><?=e($errors['_form'])?></span></div><?php endif;?>
<div class="form-grid">
<?php
$fields=[['full_name','Full name','text'],['username','Username','text'],['email','Email','email'],['student_no','Student number','text'],['course','Course','text'],['contact_no','Contact number','tel']];
foreach($fields as [$k,$label,$type]):?><div class="form-group"><label for="<?=$k?>"><?=$label?></label><input id="<?=$k?>" name="<?=$k?>" type="<?=$type?>" class="<?=isset($errors[$k])?'form-control is-invalid':'form-control'?>" maxlength="<?=$k==='email'?100:100?>" value="<?=e($d[$k])?>"><?=isset($errors[$k])?'<div class="form-error">'.e($errors[$k]).'</div>':''?></div><?php endforeach;?>
<div class="form-group"><label for="year_level">Year level</label><select id="year_level" name="year_level" class="form-control"><?php for($i=1;$i<=6;$i++):?><option value="<?=$i?>"<?=$d['year_level']===(string)$i?' selected':''?>><?=$i?></option><?php endfor;?></select><?=isset($errors['year_level'])?'<div class="form-error">'.e($errors['year_level']).'</div>':''?></div>
<div class="form-group"><label for="max_loans">Maximum loans</label><input id="max_loans" name="max_loans" type="number" min="1" max="10" class="form-control" value="<?=e($d['max_loans'])?>"><?=isset($errors['max_loans'])?'<div class="form-error">'.e($errors['max_loans']).'</div>':''?></div>
</div><button class="btn btn-primary">Save Changes</button></form></div>
<?php include BASE_PATH.'/includes/footer.php';?>
