<?php
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');

if (is_post()) {
    if (!csrf_verify()) {
        flash_set('error', 'Your session expired. Please try again.');
    } else {
        $memberId = (int) post_str('member_id');
        $status = post_str('status');
        try {
            MemberModel::setStatus($memberId, $status, current_user()['user_id']);
            flash_set('success', 'Member account status was updated.');
        } catch (InvalidArgumentException $ex) {
            flash_set('error', $ex->getMessage());
        } catch (PDOException $ex) {
            error_log('[LMS] member status update failed: ' . $ex->getMessage());
            flash_set('error', 'Member status could not be updated. Please try again later.');
        }
    }
    redirect('admin/members/index.php');
}

$q = str_sub(trim(input_str($_GET, 'q')), 0, 100);
$status = input_str($_GET, 'status');
$filters = ['q' => $q, 'status' => in_array($status, ['active','inactive','suspended'], true) ? $status : ''];
$total = MemberModel::count($filters);
$page = max(1, (int) input_str($_GET, 'page') ?: 1);
$pages = max(1, (int) ceil($total / 15));
$page = min($page, $pages);
$members = MemberModel::search($filters, $page);

$pageTitle='Members'; $activeMenu='members'; $pageStyles=['css/admin.css'];
include BASE_PATH.'/includes/header.php';
?>
<div class="page-header"><h1>Member Management</h1></div>
<div class="card">
  <form method="get" class="toolbar">
    <div class="field field-grow"><label for="q">Search</label><input id="q" name="q" class="form-control" value="<?=e($q)?>" placeholder="Name, member ID, student number or email"></div>
    <div class="field field-sm"><label for="status">Status</label><select id="status" name="status" class="form-control"><option value="">All</option><?php foreach(['active'=>'Active','inactive'=>'Inactive','suspended'=>'Suspended'] as $k=>$v):?><option value="<?=$k?>"<?=$filters['status']===$k?' selected':''?>><?=$v?></option><?php endforeach;?></select></div>
    <div class="actions"><button class="btn btn-primary">Search</button><?php if($q!==''||$filters['status']!==''):?><a class="btn btn-secondary" href="<?=e(url('admin/members/index.php'))?>">Clear</a><?php endif;?></div>
  </form>
</div>
<div class="card">
  <div class="results-bar"><span><strong><?= (int)$total ?></strong> member<?= $total===1?'':'s' ?></span></div>
  <?php if(!$members):?><div class="empty-note">No members match the selected filters.</div><?php else:?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Member ID</th><th>Full Name</th><th>Student No.</th><th>Email</th><th>Contact</th><th>Registered</th><th>Account Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach($members as $m): $accountActive = $m['status'] === 'active'; $statusAction = $accountActive ? 'inactive' : 'active'; $statusLabel = $accountActive ? 'Deactivate' : 'Activate'; ?>
    <tr><td><?= (int)$m['member_id']?></td><td><?=e($m['full_name'])?></td><td><?=e($m['student_no'])?></td><td><?=e($m['email'])?></td><td><?=e($m['contact_no']??'—')?></td><td><?=e(format_date($m['date_registered']))?></td>
      <td><span class="badge <?=$accountActive?'badge-success':'badge-danger'?>"><?=e(ucfirst($m['status']))?></span></td>
      <td class="cell-actions"><a class="btn btn-sm btn-outline" href="<?=e(url('admin/members/view.php?id='.(int)$m['member_id']))?>">View</a><a class="btn btn-sm btn-secondary" href="<?=e(url('admin/members/edit.php?id='.(int)$m['member_id']))?>">Edit</a>
      <form method="post" data-confirm="<?=e($statusLabel.' member '.$m['full_name'].'?')?>"><?=csrf_field()?> <input type="hidden" name="member_id" value="<?= (int)$m['member_id']?>"><input type="hidden" name="status" value="<?=e($statusAction)?>"><button class="btn btn-sm <?=$accountActive?'btn-danger':'btn-success'?>"><?=e($statusLabel)?></button></form></td></tr>
  <?php endforeach;?>
  </tbody></table></div>
  <?php endif;?>
</div>
<?php include BASE_PATH.'/includes/footer.php'; ?>
