<?php
/** admin/categories/index.php  -  view categories and add a new one (administrators only). */
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');

$errors = [];
$cat    = ['name' => '', 'description' => ''];

if (is_post()) {
    [$clean, $errors] = validate_category($_POST);
    $cat = $clean;

    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please submit the form again.';
    } else {
        if (!isset($errors['name']) && CategoryModel::nameTaken($clean['name'])) {
            $errors['name'] = 'A category with this name already exists.';
        }
        if (!$errors) {
            try {
                CategoryModel::create($clean, current_user()['user_id']);
                flash_set('success', 'Category "' . $clean['name'] . '" was added.');
                redirect('admin/categories/index.php');
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? 0) !== 1062) { throw $ex; }
                $errors['name'] = 'A category with this name already exists.';
            }
        }
    }
    if ($errors) { flash_set('error', 'Please fix the highlighted fields and try again.'); }
}

$categories = CategoryModel::allWithCounts();

$formAction = url('admin/categories/index.php'); $submitLabel = 'Add Category'; $cancelUrl = '';
$pageTitle = 'Categories'; $activeMenu = 'categories'; $pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header"><h1>Book Categories</h1></div>

<div class="two-col">
    <div class="card">
        <h2>All Categories (<?= count($categories) ?>)</h2>
<?php if (!$categories): ?>
        <div class="empty-note">No categories yet. Add the first one using the form.</div>
<?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>ID</th><th>Name</th><th>Description</th><th class="cell-num">Books</th><th>Actions</th></tr></thead>
                <tbody>
<?php foreach ($categories as $c): $n = (int) $c['book_count']; ?>
                    <tr>
                        <td><?= (int) $c['category_id'] ?></td>
                        <td class="cell-title"><?= e($c['name']) ?></td>
                        <td class="cell-wrap"><span class="cell-clip" title="<?= e($c['description'] ?? '') ?>"><?= e($c['description'] ?? '—') ?></span></td>
                        <td class="cell-num">
<?php if ($n > 0): ?>
                            <a href="<?= e(url('admin/books/index.php?category=' . (int) $c['category_id'])) ?>" title="View these books"><?= $n ?></a>
<?php else: ?>0<?php endif; ?>
                        </td>
                        <td class="cell-actions">
                            <a class="btn btn-sm btn-outline" href="<?= e(url('admin/categories/edit.php?id=' . (int) $c['category_id'])) ?>">Edit</a>
<?php if ($n > 0): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger is-disabled" disabled
                                    title="Cannot delete: <?= $n ?> book(s) use this category">Delete</button>
<?php else: ?>
                            <form method="post" action="<?= e(url('admin/categories/delete.php')) ?>"
                                  data-confirm="<?= e('Delete the category "' . $c['name'] . '"? This cannot be undone.') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="category_id" value="<?= (int) $c['category_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
<?php endif; ?>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php endif; ?>
    </div>

    <div class="card">
        <h2>Add Category</h2>
<?php include BASE_PATH . '/includes/category_form.php'; ?>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
