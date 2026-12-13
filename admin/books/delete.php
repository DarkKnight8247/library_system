<?php
/** admin/books/delete.php  -  POST only. Deletes a book that nothing else refers to. */
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');

if (!is_post()) {
    redirect('admin/books/index.php');
}
if (!csrf_verify()) {
    flash_set('error', 'Your session expired. Please try again.');
    redirect('admin/books/index.php');
}

$id    = ctype_digit(post_str('book_id')) ? (int) post_str('book_id') : 0;
$error = $id > 0 ? BookModel::delete($id, current_user()['user_id']) : 'Invalid book.';

if ($error === null) {
    flash_set('success', 'Book #' . $id . ' was deleted.');
} else {
    flash_set('error', $error);
}
redirect('admin/books/index.php');
