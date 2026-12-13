<?php
/** admin/categories/edit.php?id=N  -  edit a category (administrators only). */
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');

$rawId = input_str($_GET, 'id') !== '' ? input_str($_GET, 'id') : post_str('id');
$id    = ctype_digit($rawId) ? (int) $rawId : 0;
$row   = $id > 0 ? CategoryModel::find($id) : null;
if (!$row) {
    flash_set('error', 'That category was not found.');
    redirect('admin/categories/index.php');
}

$errors = [];
$cat    = ['name' => $row['name'], 'description' => (string) ($row['description'] ?? '')];

if (is_post()) {
    [$clean, $errors] = validate_category($_POST);
    $cat = $clean;

    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please submit the form again.';
    } else {
        if (!isset($errors['name']) && CategoryModel::nameTaken($clean['name'], $id)) {
            $errors['name'] = 'Another category already uses this name.';
        }
        if (!$errors) {
            try {
                CategoryModel::update($id, $clean, current_user()['user_id']);
                flash_set('success', 'Category "' . $clean['name'] . '" was updated.');
                redirect('admin/categories/index.php');
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? 0) !== 1062) { throw $ex; }
                $errors['name'] = 'Another category already uses this name.';
            }
        }
    }
    if ($errors) { flash_set('error', 'Please fix the highlighted fields and try again.'); }
}

$bookCount  = CategoryModel::bookCount($id);
$formAction = url('admin/categories/edit.php?id=' . $id); $submitLabel = 'Save Changes'; $cancelUrl = url('admin/categories/index.php');
$pageTitle = 'Edit Category'; $activeMenu = 'categories'; $pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h1>Edit Category #<?= (int) $id ?></h1>
    <a class="btn btn-secondary" href="<?= e(url('admin/categories/index.php')) ?>">&larr; Back to Categories</a>
</div>
<div class="card form-card">
    <p class="muted"><?= $bookCount ?> book<?= $bookCount === 1 ? '' : 's' ?> use this category. Renaming it updates all of them.</p>
<?php include BASE_PATH . '/includes/category_form.php'; ?>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
