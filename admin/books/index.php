<?php
/** admin/books/index.php  -  list, search and filter books (administrators only). */
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');
require_once BASE_PATH . '/includes/book_cover.php';

// ---- Read the search / filter controls (GET) ---------------------------------------------
// Catalog filtering remains SQL-based; the separate DSA Lab demonstrates manual searches.
$q  = trim(input_str($_GET, 'q'));
$q  = str_sub($q, 0, 100);
$by = input_str($_GET, 'by');
$availability = input_str($_GET, 'availability');
$catRaw = input_str($_GET, 'category');

$filters = [
    'q'            => $q,
    'by'           => in_array($by, ['all', 'id', 'title', 'author'], true) ? $by : 'all',
    'category'     => ctype_digit($catRaw) ? (int) $catRaw : 0,
    'availability' => in_array($availability, ['available', 'unavailable'], true) ? $availability : '',
];
$isFiltered = $filters['q'] !== '' || $filters['category'] > 0 || $filters['availability'] !== '';

$totalRows = BookModel::count($filters);
$perPage   = BookModel::PER_PAGE;
$pages     = max(1, (int) ceil($totalRows / $perPage));
$pageRaw   = input_str($_GET, 'page');
$page      = min($pages, max(1, ctype_digit($pageRaw) ? (int) $pageRaw : 1));
$books     = BookModel::search($filters, $page, $perPage);
$categories = CategoryModel::options();
$totalTitles = $isFiltered ? BookModel::count([]) : $totalRows;

/** Link to another page of the same search. */
$pageLink = static function (int $p) use ($filters): string {
    $query = array_filter([
        'q' => $filters['q'], 'by' => $filters['q'] !== '' ? $filters['by'] : '',
        'category' => $filters['category'] ?: '', 'availability' => $filters['availability'],
        'page' => $p > 1 ? $p : '',
    ], static fn($v) => $v !== '' && $v !== null);
    return url('admin/books/index.php') . ($query ? '?' . http_build_query($query) : '');
};

$pageTitle = 'Books'; $activeMenu = 'books'; $pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h1>Books</h1>
    <a class="btn btn-primary" href="<?= e(url('admin/books/add.php')) ?>">+ Add Book</a>
</div>

<div class="card">
    <form method="get" action="<?= e(url('admin/books/index.php')) ?>" class="toolbar" role="search">
        <div class="field field-grow">
            <label for="q">Search</label>
            <input type="text" id="q" name="q" class="form-control" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="Type a Book ID, title or author">
        </div>
        <div class="field field-sm">
            <label for="by">Search by</label>
            <select id="by" name="by" class="form-control">
<?php foreach (['all' => 'Title, author or ISBN', 'id' => 'Book ID', 'title' => 'Title', 'author' => 'Author'] as $k => $label): ?>
                <option value="<?= e($k) ?>"<?= $filters['by'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
            </select>
        </div>
        <div class="field field-md">
            <label for="category">Category</label>
            <select id="category" name="category" class="form-control">
                <option value="">All categories</option>
<?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['category_id'] ?>"<?= $filters['category'] === (int) $c['category_id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
<?php endforeach; ?>
            </select>
        </div>
        <div class="field field-sm">
            <label for="availability">Availability</label>
            <select id="availability" name="availability" class="form-control">
                <option value="">All</option>
                <option value="available"<?= $filters['availability'] === 'available' ? ' selected' : '' ?>>Available</option>
                <option value="unavailable"<?= $filters['availability'] === 'unavailable' ? ' selected' : '' ?>>Unavailable</option>
            </select>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Search</button>
<?php if ($isFiltered): ?>
            <a class="btn btn-secondary" href="<?= e(url('admin/books/index.php')) ?>">Clear</a>
<?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="results-bar">
        <span>
<?php if ($totalRows === 0): ?>
            No books to show
<?php else: ?>
            Showing <strong><?= (int) (($page - 1) * $perPage + 1) ?>&ndash;<?= (int) (($page - 1) * $perPage + count($books)) ?></strong>
            of <strong><?= (int) $totalRows ?></strong> book<?= $totalRows === 1 ? '' : 's' ?><?= $isFiltered ? ' (filtered from ' . (int) $totalTitles . ')' : '' ?>
<?php endif; ?>
        </span>
        <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
    </div>

<?php if (!$books): ?>
    <div class="empty-note">
<?php if ($isFiltered): ?>
        <p><strong>No books match your search.</strong></p>
        <p>Check the spelling, try a different "Search by" option, or <a href="<?= e(url('admin/books/index.php')) ?>">clear the filters</a>.</p>
<?php else: ?>
        <p><strong>No books have been added yet.</strong></p>
        <p><a class="btn btn-primary" href="<?= e(url('admin/books/add.php')) ?>">Add the first book</a></p>
<?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table-books">
            <thead>
                <tr>
                    <th>Cover</th><th>Book ID</th><th>ISBN</th><th>Title</th><th>Author</th><th>Category</th><th>Publisher</th><th>Year</th>
                    <th class="cell-num">Total</th><th class="cell-num">Available</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($books as $b): $isAvail = (int) $b['available_copies'] > 0; ?>
                <tr>
                    <td><?php lms_render_book_cover($b, 'admin-table-cover'); ?></td>
                    <td><?= (int) $b['book_id'] ?></td>
                    <td class="mono"><?= e($b['isbn']) ?></td>
                    <td class="cell-title"><?= e($b['title']) ?></td>
                    <td class="cell-wrap"><span class="cell-clip" title="<?= e($b['author']) ?>"><?= e($b['author']) ?></span></td>
                    <td><?= e($b['category_name']) ?></td>
                    <td class="cell-wrap"><span class="cell-clip"><?= e($b['publisher'] ?? '—') ?></span></td>
                    <td><?= (int) $b['year_published'] ?></td>
                    <td class="cell-num"><?= (int) $b['total_copies'] ?></td>
                    <td class="cell-num"><?= (int) $b['available_copies'] ?></td>
                    <td><span class="badge <?= $isAvail ? 'badge-success' : 'badge-danger' ?>"><?= $isAvail ? 'Available' : 'Unavailable' ?></span></td>
                    <td class="cell-actions">
                        <a class="btn btn-sm btn-outline" href="<?= e(url('admin/books/edit.php?id=' . (int) $b['book_id'])) ?>">Edit</a>
<?php if ((int) $b['ref_count'] > 0): ?>
                        <button type="button" class="btn btn-sm btn-outline-danger is-disabled" disabled
                                title="Cannot delete: this book has <?= (int) $b['ref_count'] ?> borrowing / reservation record(s)">Delete</button>
<?php else: ?>
                        <form method="post" action="<?= e(url('admin/books/delete.php')) ?>"
                              data-confirm="<?= e('Delete book #' . $b['book_id'] . ' "' . $b['title'] . '"? This cannot be undone.') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
<?php endif; ?>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Pages">
<?php if ($page > 1): ?><a href="<?= e($pageLink($page - 1)) ?>">&laquo; Prev</a><?php endif; ?>
<?php
    $shown = [];
    foreach (range(1, $pages) as $p) {
        if ($p === 1 || $p === $pages || abs($p - $page) <= 1) { $shown[] = $p; }
    }
    $prev = 0;
    foreach ($shown as $p):
        if ($p - $prev > 1): ?><span class="gap">&hellip;</span><?php endif;
        if ($p === $page): ?><span class="current"><?= (int) $p ?></span><?php else: ?><a href="<?= e($pageLink($p)) ?>"><?= (int) $p ?></a><?php endif;
        $prev = $p;
    endforeach; ?>
<?php if ($page < $pages): ?><a href="<?= e($pageLink($page + 1)) ?>">Next &raquo;</a><?php endif; ?>
    </nav>
<?php endif; ?>
<?php endif; ?>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
