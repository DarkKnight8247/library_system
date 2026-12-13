<?php
/**
 * includes/book_form.php  -  the add/edit book form (shared by admin/books/add.php and edit.php).
 * Needs: $mode ('add'|'edit'), $book (field values), $errors, $categories, $held (copies on loan / held; edit only), $formAction.
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

$isEdit = $mode === 'edit';
$held   = $held ?? 0;
$val    = static fn(string $k): string => (string) ($book[$k] ?? '');
?>
<form method="post" action="<?= e($formAction) ?>" id="bookForm" class="admin-form" data-mode="<?= e($mode) ?>" data-held="<?= (int) $held ?>" novalidate>
    <?= csrf_field() ?>
<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error"><span><?= e($errors['_form']) ?></span></div>
<?php endif; ?>

    <div class="form-row">
        <div class="form-group">
            <label for="book_id">Book ID</label>
<?php if ($isEdit): ?>
            <input type="text" id="book_id" class="form-control" value="<?= e($val('book_id')) ?>" readonly>
            <div class="form-hint">The Book ID cannot be changed.</div>
<?php else: ?>
            <input type="number" id="book_id" name="book_id" class="<?= e(field_class($errors, 'book_id')) ?>" value="<?= e($val('book_id')) ?>" min="1" step="1" placeholder="Automatic">
            <?= field_error($errors, 'book_id') ?>
            <div class="form-hint">Leave blank to number it automatically.</div>
<?php endif; ?>
        </div>
        <div class="form-group">
            <label for="isbn">ISBN <span class="req">*</span></label>
            <input type="text" id="isbn" name="isbn" class="<?= e(field_class($errors, 'isbn')) ?>" value="<?= e($val('isbn')) ?>" maxlength="17" required placeholder="9780132350884" inputmode="numeric" autocomplete="off">
            <?= field_error($errors, 'isbn') ?>
            <div class="form-hint">10 or 13 digits, hyphens allowed.</div>
        </div>
    </div>

    <div class="form-group">
        <label for="title">Book Title <span class="req">*</span></label>
        <input type="text" id="title" name="title" class="<?= e(field_class($errors, 'title')) ?>" value="<?= e($val('title')) ?>" maxlength="200" required>
        <?= field_error($errors, 'title') ?>
    </div>

    <div class="form-group">
        <label for="author">Author <span class="req">*</span></label>
        <input type="text" id="author" name="author" class="<?= e(field_class($errors, 'author')) ?>" value="<?= e($val('author')) ?>" maxlength="255" required>
        <?= field_error($errors, 'author') ?>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="category_id">Category <span class="req">*</span></label>
            <select id="category_id" name="category_id" class="<?= e(field_class($errors, 'category_id')) ?>" required>
                <option value="">Select a category</option>
<?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['category_id'] ?>"<?= $val('category_id') === (string) $c['category_id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
<?php endforeach; ?>
            </select>
            <?= field_error($errors, 'category_id') ?>
        </div>
        <div class="form-group">
            <label for="publisher">Publisher</label>
            <input type="text" id="publisher" name="publisher" class="<?= e(field_class($errors, 'publisher')) ?>" value="<?= e($val('publisher')) ?>" maxlength="150">
            <?= field_error($errors, 'publisher') ?>
        </div>
        <div class="form-group">
            <label for="year_published">Publication Year <span class="req">*</span></label>
            <input type="number" id="year_published" name="year_published" class="<?= e(field_class($errors, 'year_published')) ?>" value="<?= e($val('year_published')) ?>" min="1000" max="<?= (int) date('Y') + 1 ?>" step="1" required>
            <?= field_error($errors, 'year_published') ?>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="total_copies">Total Copies <span class="req">*</span></label>
            <input type="number" id="total_copies" name="total_copies" class="<?= e(field_class($errors, 'total_copies')) ?>" value="<?= e($val('total_copies')) ?>" min="<?= max(1, (int) $held) ?>" max="1000" step="1" required>
            <?= field_error($errors, 'total_copies') ?>
        </div>
        <div class="form-group">
            <label for="available_copies">Available Copies <span class="req">*</span></label>
            <input type="number" id="available_copies" name="available_copies" class="<?= e(field_class($errors, 'available_copies')) ?>" value="<?= e($val('available_copies')) ?>" min="0" max="1000" step="1" required>
            <?= field_error($errors, 'available_copies') ?>
<?php if ($isEdit): ?>
            <div class="form-hint"><?= (int) $held ?> cop<?= $held === 1 ? 'y is' : 'ies are' ?> on loan or held for pickup, so at most Total &minus; <?= (int) $held ?> can be available.</div>
<?php else: ?>
            <div class="form-hint">Cannot be more than total copies.</div>
<?php endif; ?>
        </div>
        <div class="form-group">
            <label for="shelf_location">Shelf Location</label>
            <input type="text" id="shelf_location" name="shelf_location" class="<?= e(field_class($errors, 'shelf_location')) ?>" value="<?= e($val('shelf_location')) ?>" maxlength="30" placeholder="e.g. CS-06">
            <?= field_error($errors, 'shelf_location') ?>
        </div>
    </div>

    <div class="form-group">
        <label for="description">Book Description</label>
        <textarea id="description" name="description" class="<?= e(field_class($errors, 'description')) ?>" maxlength="2000"><?= e($val('description')) ?></textarea>
        <?= field_error($errors, 'description') ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Add Book' ?></button>
        <a class="btn btn-secondary" href="<?= e(url('admin/books/index.php')) ?>">Cancel</a>
    </div>
</form>
