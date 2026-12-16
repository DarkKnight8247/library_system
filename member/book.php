<?php
require_once __DIR__ . '/../includes/init.php';
require_role('member');
require_once BASE_PATH . '/includes/book_cover.php';

$id = (int) input_str($_GET, 'id');
$book = BookModel::find($id);
if (!$book) {
    flash_set('error', 'Book not found.');
    redirect('member/catalog.php');
}
$st = db()->prepare('SELECT name FROM categories WHERE category_id=?');
$st->execute([(int) $book['category_id']]);
$category = $st->fetchColumn();

$isAvail = (int) $book['available_copies'] > 0;
$pageTitle = 'Book Details';
$activeMenu = 'catalog';
$pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <div class="page-heading-copy">
        <div class="section-kicker"><?= e($category ?: 'Catalog Edition') ?></div>
        <h1><?= e($book['title']) ?></h1>
        <div class="muted">by <?= e($book['author']) ?></div>
    </div>
    <a class="btn btn-secondary btn-pill" href="<?= e(url('member/catalog.php')) ?>">&larr; Back to Catalog</a>
</div>

<div class="card book-detail-layout">
    <div class="book-detail-cover">
        <div class="book-cover-frame">
            <?php lms_render_book_cover($book, '', true); ?>
        </div>
    </div>
    <div>
        <dl class="book-detail-meta">
            <div><dt>ISBN</dt><dd class="mono"><?= e($book['isbn']) ?></dd></div>
            <div><dt>Author</dt><dd><?= e($book['author']) ?></dd></div>
            <div><dt>Publisher</dt><dd><?= e($book['publisher'] ?? '—') ?></dd></div>
            <div><dt>Publication year</dt><dd><?= e($book['year_published']) ?></dd></div>
            <div><dt>Category</dt><dd><?= e($category ?: '—') ?></dd></div>
            <div><dt>Shelf location</dt><dd><?= e($book['shelf_location'] ?? '—') ?></dd></div>
            <div><dt>Total copies</dt><dd><?= e($book['total_copies']) ?></dd></div>
            <div>
                <dt>Availability</dt>
                <dd>
                    <span class="badge <?= $isAvail ? 'badge-success' : 'badge-danger' ?>">
                        <?= e($isAvail ? 'Available (' . $book['available_copies'] . ' on shelf)' : 'Unavailable') ?>
                    </span>
                </dd>
            </div>
        </dl>

        <h2>About this Edition</h2>
        <p class="muted"><?= nl2br(e($book['description'] ?: 'A curated title in our library reading room collection. Visit the circulation desk or submit a borrowing request below.')) ?></p>

        <form method="post" action="<?= e(url('member/catalog.php')) ?>" class="mt-2">
            <?= csrf_field() ?>
<?php if ($isAvail): ?>
            <input type="hidden" name="action" value="borrow">
            <button class="btn btn-primary btn-pill" data-confirm="Submit a borrowing request for this book?">Request Borrow</button>
<?php else: ?>
            <input type="hidden" name="action" value="reserve">
            <button class="btn btn-forest btn-pill" data-confirm="Reserve this unavailable book?">Reserve Book</button>
<?php endif; ?>
            <input type="hidden" name="book_id" value="<?= (int) $book['book_id'] ?>">
        </form>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
