<?php
/**
 * includes/category_form.php  -  name + description fields (shared by categories/index.php and edit.php).
 * Needs: $cat (values), $errors, $formAction, $submitLabel; optional $cancelUrl.
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }
?>
<form method="post" action="<?= e($formAction) ?>" class="admin-form" novalidate>
    <?= csrf_field() ?>
<?php if (isset($errors['_form'])): ?>
    <div class="alert alert-error"><span><?= e($errors['_form']) ?></span></div>
<?php endif; ?>
    <div class="form-group">
        <label for="cat_name">Category Name <span class="req">*</span></label>
        <input type="text" id="cat_name" name="name" class="<?= e(field_class($errors, 'name')) ?>" value="<?= e($cat['name'] ?? '') ?>" maxlength="80" required>
        <?= field_error($errors, 'name') ?>
    </div>
    <div class="form-group">
        <label for="cat_desc">Description</label>
        <textarea id="cat_desc" name="description" class="<?= e(field_class($errors, 'description')) ?>" maxlength="255" style="min-height:80px"><?= e($cat['description'] ?? '') ?></textarea>
        <?= field_error($errors, 'description') ?>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e($submitLabel) ?></button>
<?php if (!empty($cancelUrl)): ?>
        <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Cancel</a>
<?php endif; ?>
    </div>
</form>
