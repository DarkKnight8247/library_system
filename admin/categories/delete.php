<?php
/** admin/categories/delete.php  -  POST only. Deletes a category that has no books. */
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');

if (!is_post()) {
    redirect('admin/categories/index.php');
}
if (!csrf_verify()) {
    flash_set('error', 'Your session expired. Please try again.');
    redirect('admin/categories/index.php');
}

$id    = ctype_digit(post_str('category_id')) ? (int) post_str('category_id') : 0;
$error = $id > 0 ? CategoryModel::delete($id, current_user()['user_id']) : 'Invalid category.';

if ($error === null) {
    flash_set('success', 'The category was deleted.');
} else {
    flash_set('error', $error);
}
redirect('admin/categories/index.php');
