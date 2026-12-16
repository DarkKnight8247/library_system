<?php
require_once __DIR__ . '/../includes/init.php';
require_role('member');
require_once BASE_PATH . '/includes/book_cover.php';

$user = current_user();
$memberId = (int) $user['member_id'];
if (is_post()) {
    if (!csrf_verify()) {
        flash_set('error', 'Your session expired. Please try again.');
    } else {
        $action = post_str('action');
        $bookId = (int) post_str('book_id');
        try {
            if ($action === 'borrow') {
                $result = LendingModel::requestBorrow($memberId, $bookId);
                flash_set('success', 'Borrowing request #' . $result['request_id'] . ' submitted. Current queue position: ' . $result['queue_position'] . '.');
            } elseif ($action === 'reserve') {
                LendingModel::reserveBook($memberId, $bookId);
                flash_set('success', 'Book reservation submitted successfully.');
            } else {
                throw new InvalidArgumentException('Invalid action.');
            }
        } catch (InvalidArgumentException $ex) {
            flash_set('error', $ex->getMessage());
        } catch (PDOException $ex) {
            error_log('[LMS] borrowing/reservation request failed: ' . $ex->getMessage());
            flash_set('error', 'Your request could not be saved. Please try again later.');
        }
    }
    redirect('member/catalog.php');
}

$q = str_sub(trim(input_str($_GET, 'q')), 0, 100);
$availability = input_str($_GET, 'availability');
if (!in_array($availability, ['available', 'unavailable', ''], true)) {
    $availability = '';
}
$catRaw = input_str($_GET, 'category');
$categoryId = ctype_digit($catRaw) ? (int) $catRaw : 0;

$filters = ['q' => $q, 'by' => 'all', 'availability' => $availability, 'category' => $categoryId];
$perPage = 16;
$total = BookModel::count($filters);
$page = max(1, (int) input_str($_GET, 'page'));
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$books = BookModel::search($filters, $page, $perPage);
$categories = CategoryModel::allWithCounts();
$isFiltered = $q !== '' || $availability !== '' || $categoryId > 0;

$catalogUrl = static function (array $override = []) use ($q, $availability, $categoryId): string {
    $params = array_merge([
        'q' => $q,
        'availability' => $availability,
        'category' => $categoryId ?: '',
        'page' => '',
    ], $override);
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null && $v !== 0);
    return url('member/catalog.php') . ($params ? '?' . http_build_query($params) : '');
};

$pageTitle = 'Browse Catalog';
$activeMenu = 'catalog';
$pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<section class="hero-banner hero-banner--compact">
    <div>
        <div class="hero-eyebrow">The Curated Collection</div>
        <h1 class="hero-title">Browse the <em>Reading Room</em> Catalog</h1>
        <p class="hero-subtitle">
            Search across timeless literature, computer science references, history, and Philippine classics. Request available titles or reserve your spot in queue.
        </p>
    </div>
    <div class="hero-stat-pill">
        <strong><?= (int) $total ?></strong>
        <span><?= $isFiltered ? 'Matching titles found' : 'Curated titles in catalog' ?></span>
    </div>
</section>

<?php if ($categories): ?>
<div class="category-carousel" data-carousel aria-label="Filter by category">
    <button type="button" class="carousel-btn carousel-btn--prev" data-carousel-prev aria-label="Previous categories">&lsaquo;</button>
    <div class="category-track" data-carousel-track>
        <a class="category-card<?= $categoryId === 0 ? ' active' : '' ?>" href="<?= e($catalogUrl(['category' => '', 'page' => ''])) ?>">
            <div class="category-thumb">
                <img src="<?= e(lms_category_thumb_url('all')) ?>"
                     alt="All Shelves"
                     loading="lazy"
                     decoding="async"
                     onerror="this.onerror=null;this.src='<?= e(asset('img/hero-library.jpg')) ?>'">
            </div>
            <div class="category-body">
                <div class="category-name">All Shelves</div>
                <div class="category-count">Full catalog</div>
            </div>
        </a>
<?php foreach ($categories as $c): $catCount = (int) $c['book_count']; ?>
        <a class="category-card<?= $categoryId === (int) $c['category_id'] ? ' active' : '' ?>"
           href="<?= e($catalogUrl(['category' => (int) $c['category_id'], 'page' => ''])) ?>">
            <div class="category-thumb">
                <img src="<?= e(lms_category_thumb_url($c['name'])) ?>"
                     alt="<?= e($c['name']) ?>"
                     loading="lazy"
                     decoding="async"
                     onerror="this.onerror=null;this.src='<?= e(asset('img/hero-library.jpg')) ?>'">
            </div>
            <div class="category-body">
                <div class="category-name"><?= e($c['name']) ?></div>
                <div class="category-count"><?= $catCount ?> <?= $catCount === 1 ? 'title' : 'titles' ?></div>
            </div>
        </a>
<?php endforeach; ?>
    </div>
    <button type="button" class="carousel-btn carousel-btn--next" data-carousel-next aria-label="Next categories">&rsaquo;</button>
</div>
<?php endif; ?>

<div class="card">
    <form method="get" action="<?= e(url('member/catalog.php')) ?>" class="toolbar" role="search">
        <div class="field field-grow">
            <label for="q">Search catalog</label>
            <input id="q" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Title, author or ISBN">
        </div>
        <div class="field field-md">
            <label for="category">Category</label>
            <select id="category" name="category" class="form-control">
                <option value="">All categories</option>
<?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['category_id'] ?>"<?= $categoryId === (int) $c['category_id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
<?php endforeach; ?>
            </select>
        </div>
        <div class="field field-sm">
            <label for="availability">Availability</label>
            <select id="availability" name="availability" class="form-control">
                <option value="">All</option>
                <option value="available"<?= $availability === 'available' ? ' selected' : '' ?>>Available</option>
                <option value="unavailable"<?= $availability === 'unavailable' ? ' selected' : '' ?>>Unavailable</option>
            </select>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Search</button>
<?php if ($isFiltered): ?>
            <a class="btn btn-secondary" href="<?= e(url('member/catalog.php')) ?>">Clear</a>
<?php endif; ?>
        </div>
    </form>
</div>

<div>
<?php if (!$books): ?>
    <div class="card">
        <div class="empty-note">
            No books match your search. <a href="<?= e(url('member/catalog.php')) ?>">View all books</a>.
        </div>
    </div>
<?php else: ?>
    <div class="results-bar">
        <span>Showing <strong><?= (int) (($page - 1) * $perPage + 1) ?>&ndash;<?= (int) (($page - 1) * $perPage + count($books)) ?></strong> of <strong><?= (int) $total ?></strong> books</span>
        <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
    </div>

    <div class="book-grid">
<?php foreach ($books as $b): $isAvail = (int) $b['available_copies'] > 0; ?>
        <article class="book-card">
            <a class="book-card-link" href="<?= e(url('member/book.php?id=' . (int) $b['book_id'])) ?>">
                <div class="book-card-media">
                    <?php lms_render_book_cover($b, '', true); ?>
                </div>
                <div class="book-card-body">
                    <div class="book-card-category"><?= e($b['category_name']) ?></div>
                    <h2 class="book-card-title"><?= e($b['title']) ?></h2>
                    <div class="book-card-author"><?= e($b['author']) ?></div>
                </div>
            </a>
            <div class="book-card-meta">
                <span><?= (int) $b['year_published'] ?></span>
                <span class="badge <?= $isAvail ? 'badge-success' : 'badge-danger' ?>">
                    <?= $isAvail ? 'Available (' . (int) $b['available_copies'] . ')' : 'Unavailable' ?>
                </span>
            </div>
            <div class="book-card-actions">
<?php if ($isAvail): ?>
                <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="borrow">
                    <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                    <button class="btn btn-sm btn-primary" data-confirm="Submit a borrowing request for this book?">Request Borrow</button>
                </form>
<?php else: ?>
                <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reserve">
                    <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                    <button class="btn btn-sm btn-forest" data-confirm="Reserve this unavailable book?">Reserve</button>
                </form>
<?php endif; ?>
            </div>
        </article>
<?php endforeach; ?>
    </div>

<?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Catalog pages">
<?php if ($page > 1): ?>
        <a href="<?= e($catalogUrl(['page' => $page - 1])) ?>">&laquo; Prev</a>
<?php endif; ?>
<?php for ($p = 1; $p <= $pages; $p++): ?>
<?php if ($p === 1 || $p === $pages || abs($p - $page) <= 1): ?>
        <?= $p === $page ? '<span class="current">' . (int) $p . '</span>' : '<a href="' . e($catalogUrl(['page' => $p > 1 ? $p : ''])) . '">' . (int) $p . '</a>' ?>
<?php endif; ?>
<?php endfor; ?>
<?php if ($page < $pages): ?>
        <a href="<?= e($catalogUrl(['page' => $page + 1])) ?>">Next &raquo;</a>
<?php endif; ?>
    </nav>
<?php endif; ?>
<?php endif; ?>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
