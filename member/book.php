<?php
require_once __DIR__.'/../includes/init.php';require_role('member');
$id=(int)input_str($_GET,'id');$book=BookModel::find($id);if(!$book){flash_set('error','Book not found.');redirect('member/catalog.php');}
$st=db()->prepare('SELECT name FROM categories WHERE category_id=?');$st->execute([(int)$book['category_id']]);$category=$st->fetchColumn();
$pageTitle='Book Details';$activeMenu='catalog';$pageStyles=['css/admin.css'];include BASE_PATH.'/includes/header.php';?>
<div class="page-header"><h1><?=e($book['title'])?></h1><a class="btn btn-secondary" href="<?=e(url('member/catalog.php'))?>">Back to Catalog</a></div>
<div class="card"><table class="table"><tbody><tr><th>ISBN</th><td><?=e($book['isbn'])?></td><th>Author</th><td><?=e($book['author'])?></td></tr><tr><th>Publisher</th><td><?=e($book['publisher']??'—')?></td><th>Year</th><td><?=e($book['year_published'])?></td></tr><tr><th>Category</th><td><?=e($category?:'—')?></td><th>Shelf</th><td><?=e($book['shelf_location']??'—')?></td></tr><tr><th>Total copies</th><td><?=e($book['total_copies'])?></td><th>Available copies</th><td><span class="badge <?=$book['available_copies']>0?'badge-success':'badge-danger'?>"><?=e($book['available_copies']>0?'Available ('.$book['available_copies'].')':'Unavailable')?></span></td></tr></tbody></table><h2>Description</h2><p><?=nl2br(e($book['description']??'No description available.'))?></p></div>
<?php include BASE_PATH.'/includes/footer.php';?>
