<?php
/** admin/books/edit.php?id=N  -  edit a book (administrators only). */
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');

$rawId = input_str($_GET, 'id') !== '' ? input_str($_GET, 'id') : post_str('id');
$id    = ctype_digit($rawId) ? (int) $rawId : 0;
$row   = $id > 0 ? BookModel::find($id) : null;
if (!$row) {
    flash_set('error', 'That book was not found.');
    redirect('admin/books/index.php');
}

$categories = CategoryModel::options();
$heldInfo   = BookModel::heldCopies($id);
$held       = $heldInfo['total'];
$errors     = [];
$book       = [];
foreach ($row as $k => $v) { $book[$k] = (string) ($v ?? ''); }

if (is_post()) {
    [$clean, $errors] = validate_book($_POST, 'edit', $held);
    $clean['book_id'] = (string) $id;
    $book = $clean;

    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please submit the form again.';
    } else {
        if (!isset($errors['category_id']) && !CategoryModel::exists((int) $clean['category_id'])) {
            $errors['category_id'] = 'That category does not exist. Choose one from the list.';
        }
        $errors += BookModel::duplicateErrors($clean, $id);

        if (!$errors) {
            try {
                BookModel::update($id, $clean, current_user()['user_id']);
                flash_set('success', 'Book #' . $id . ' "' . $clean['title'] . '" was updated successfully.');
                redirect('admin/books/index.php');
            } catch (PDOException $ex) {
                $dup = BookModel::duplicateFromException($ex);
                if ($dup === null) { throw $ex; }
                $errors = $dup;
            }
        }
    }
    if ($errors) { flash_set('error', 'Please fix the highlighted fields and try again.'); }
}

$mode = 'edit'; $formAction = url('admin/books/edit.php?id=' . $id);
$pageTitle = 'Edit Book'; $activeMenu = 'books';
$pageStyles = ['css/admin.css']; $pageScripts = ['js/books.js'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h1>Edit Book #<?= (int) $id ?></h1>
    <a class="btn btn-secondary" href="<?= e(url('admin/books/index.php')) ?>">&larr; Back to Books</a>
</div>
<div class="card form-card">
<?php include BASE_PATH . '/includes/book_form.php'; ?>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
