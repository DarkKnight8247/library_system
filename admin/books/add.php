<?php
/** admin/books/add.php  -  add a book (administrators only). */
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');

$categories = CategoryModel::options();
$errors     = [];
$book       = ['book_id' => '', 'isbn' => '', 'title' => '', 'author' => '', 'category_id' => '', 'publisher' => '',
               'year_published' => '', 'total_copies' => '1', 'available_copies' => '1', 'shelf_location' => '', 'description' => ''];

if (is_post()) {
    [$clean, $errors] = validate_book($_POST, 'add');
    $book = $clean;                                           // keep what the user typed

    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please submit the form again.';
    } else {
        if (!isset($errors['category_id']) && !CategoryModel::exists((int) $clean['category_id'])) {
            $errors['category_id'] = 'That category does not exist. Choose one from the list.';
        }
        $errors += BookModel::duplicateErrors($clean, null);

        if (!$errors) {
            try {
                $id = BookModel::create($clean, current_user()['user_id']);
                flash_set('success', 'Book #' . $id . ' "' . $clean['title'] . '" was added successfully.');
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

$mode = 'add'; $held = 0; $formAction = url('admin/books/add.php');
$pageTitle = 'Add Book'; $activeMenu = 'books';
$pageStyles = ['css/admin.css']; $pageScripts = ['js/books.js'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h1>Add Book</h1>
    <a class="btn btn-secondary" href="<?= e(url('admin/books/index.php')) ?>">&larr; Back to Books</a>
</div>
<div class="card form-card">
<?php include BASE_PATH . '/includes/book_form.php'; ?>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
