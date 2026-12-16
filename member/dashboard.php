<?php
require_once __DIR__ . '/../includes/init.php';
require_role('member');
require_once BASE_PATH . '/includes/book_cover.php';

$user = current_user();
$memberId = (int) $user['member_id'];
$status = LendingModel::memberStatus($memberId);
$st = db()->prepare("SELECT COUNT(*) FROM books WHERE available_copies>0");
$st->execute();
$available = (int) $st->fetchColumn();
$st = db()->prepare("SELECT COUNT(*) FROM borrow_requests WHERE member_id=? AND status='pending'");
$st->execute([$memberId]);
$pending = (int) $st->fetchColumn();
$st = db()->prepare("SELECT COUNT(*) FROM reservations WHERE member_id=? AND status IN ('waiting','ready')");
$st->execute([$memberId]);
$reservations = (int) $st->fetchColumn();
$st = db()->prepare("SELECT t.*,b.title,b.isbn FROM transactions t JOIN books b ON b.book_id=t.book_id WHERE t.member_id=? AND t.status='borrowed' ORDER BY t.due_date");
$st->execute([$memberId]);
$loans = $st->fetchAll();
$overdue = array_filter($loans, fn($t) => $t['due_date'] < date('Y-m-d'));
$st = db()->prepare("SELECT t.*,b.title FROM transactions t JOIN books b ON b.book_id=t.book_id WHERE t.member_id=? ORDER BY t.borrow_date DESC,t.transaction_id DESC LIMIT 5");
$st->execute([$memberId]);
$recent = $st->fetchAll();

$categories = CategoryModel::allWithCounts();
$featuredBooks = BookModel::search(['q' => '', 'by' => 'all', 'availability' => '', 'category' => 0], 1, 8);
$heroShowcase = array_slice($featuredBooks, 0, 3);

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
$pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<section class="hero-banner">
    <div>
        <div class="hero-eyebrow">Welcome back, <?= e($user['full_name']) ?></div>
        <h1 class="hero-title">Stories &amp; scholarship for <em>quiet afternoons</em>.</h1>
        <p class="hero-subtitle">
            Explore <?= (int) $available ?> titles currently on the shelf, manage your borrowed volumes, or reserve sought-after editions in our reading room.
        </p>
        <div class="hero-actions">
            <a class="btn btn-primary btn-pill" href="<?= e(url('member/catalog.php')) ?>">Browse Catalog</a>
            <a class="btn btn-hero-ghost btn-pill" href="<?= e(url('member/my_loans.php')) ?>">My Borrowed Books (<?= count($loans) ?>)</a>
        </div>
    </div>
    <div class="hero-showcase" aria-hidden="true">
<?php foreach ($heroShowcase as $hb): ?>
        <div class="hero-book-thumb">
            <?php lms_render_book_cover($hb); ?>
        </div>
<?php endforeach; ?>
    </div>
</section>

<?php $overdueCount = count($overdue); $loansCount = count($loans); ?>
<section class="summary-bar" aria-label="Reading summary">
    <div class="summary-item">
        <span class="summary-value"><?= $available ?></span>
        <span class="summary-label">Available book titles</span>
    </div>
    <div class="summary-item">
        <span class="summary-value<?= $loansCount === 0 ? ' summary-value--zero' : '' ?>"><?= $loansCount ?></span>
        <span class="summary-label">Currently borrowed</span>
    </div>
    <div class="summary-item">
        <span class="summary-value<?= $pending === 0 ? ' summary-value--zero' : '' ?>"><?= $pending ?></span>
        <span class="summary-label">Pending borrow requests</span>
    </div>
    <div class="summary-item">
        <span class="summary-value<?= $reservations === 0 ? ' summary-value--zero' : '' ?>"><?= $reservations ?></span>
        <span class="summary-label">Active reservations</span>
    </div>
    <div class="summary-item<?= $overdueCount > 0 ? ' summary-item--alert' : '' ?>">
<?php if ($overdueCount > 0): ?>
        <span class="summary-pill">
            <span class="summary-value"><?= $overdueCount ?></span>
            <span class="summary-label">Overdue books</span>
        </span>
<?php else: ?>
        <span class="summary-value summary-value--zero">0</span>
        <span class="summary-label">Overdue books</span>
<?php endif; ?>
    </div>
</section>

<?php if ($categories): ?>
<div class="section-head">
    <div>
        <div class="section-kicker">Browse by Shelf</div>
        <h2>Explore Categories</h2>
    </div>
    <a class="section-link" href="<?= e(url('member/catalog.php')) ?>">View full catalog &rarr;</a>
</div>
<div class="category-carousel" data-carousel>
    <button type="button" class="carousel-btn carousel-btn--prev" data-carousel-prev aria-label="Previous categories">&lsaquo;</button>
    <div class="category-track" data-carousel-track>
<?php foreach ($categories as $c): $catCount = (int) $c['book_count']; ?>
        <a class="category-card" href="<?= e(url('member/catalog.php?category=' . (int) $c['category_id'])) ?>">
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
<?php if (!empty($c['description'])): ?>
                <div class="category-desc"><?= e($c['description']) ?></div>
<?php endif; ?>
            </div>
        </a>
<?php endforeach; ?>
    </div>
    <button type="button" class="carousel-btn carousel-btn--next" data-carousel-next aria-label="Next categories">&rsaquo;</button>
</div>
<?php endif; ?>

<?php if ($featuredBooks): ?>
<section class="editorial-band editorial-band--parchment" aria-labelledby="curatedHeading">
    <svg class="editorial-band-botanical" viewBox="0 0 320 260" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M306 254 C252 214, 210 164, 166 96 C140 56, 114 30, 82 14"/>
        <path d="M262 218 C220 220, 186 206, 164 184 C194 176, 230 186, 262 218 Z"/>
        <path d="M226 176 C244 136, 272 110, 306 96 C294 134, 266 164, 226 176 Z"/>
        <path d="M214 162 C170 166, 134 150, 108 124 C144 116, 184 128, 214 162 Z"/>
        <path d="M180 116 C198 76, 224 50, 258 38 C246 74, 220 102, 180 116 Z"/>
        <path d="M168 100 C128 106, 94 92, 68 68 C102 60, 138 72, 168 100 Z"/>
        <path d="M132 58 C144 30, 164 14, 192 6 C182 32, 162 50, 132 58 Z"/>
        <path d="M122 48 C90 54, 62 44, 42 26 C68 20, 98 28, 122 48 Z"/>
        <path d="M250 208 C222 198, 194 192, 174 188"/>
        <path d="M204 152 C174 142, 146 136, 120 128"/>
        <path d="M158 92 C132 84, 106 78, 82 72"/>
    </svg>
    <div class="editorial-band-inner">
        <div class="section-head">
            <div>
                <div class="section-kicker">From the Stacks</div>
                <h2 id="curatedHeading">Curated Favourites</h2>
            </div>
            <a class="section-link" href="<?= e(url('member/catalog.php')) ?>">Browse all books &rarr;</a>
        </div>
        <div class="book-grid">
<?php foreach ($featuredBooks as $b): $isAvail = (int) $b['available_copies'] > 0; ?>
            <article class="book-card">
                <a class="book-card-link" href="<?= e(url('member/book.php?id=' . (int) $b['book_id'])) ?>">
                    <div class="book-card-media">
                        <?php lms_render_book_cover($b, '', true); ?>
                    </div>
                    <div class="book-card-body">
                        <div class="book-card-category"><?= e($b['category_name']) ?></div>
                        <h3 class="book-card-title"><?= e($b['title']) ?></h3>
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
                    <form method="post" action="<?= e(url('member/catalog.php')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="borrow">
                        <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                        <button class="btn btn-sm btn-primary" data-confirm="Submit a borrowing request for this book?">Request Borrow</button>
                    </form>
<?php else: ?>
                    <form method="post" action="<?= e(url('member/catalog.php')) ?>" class="inline-form">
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
    </div>
</section>
<?php endif; ?>

<section class="editorial-band editorial-band--ivory" aria-labelledby="readingDeskHeading">
    <svg class="editorial-band-exlibris" viewBox="0 0 220 220" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="16" y="16" width="188" height="188" rx="10"/>
        <rect x="24" y="24" width="172" height="172" rx="6" stroke-dasharray="3 4"/>
        <path d="M56 140 C78 124, 96 102, 110 74 C124 102, 142 124, 164 140"/>
        <path d="M110 52 L110 156"/>
        <path d="M110 92 C94 84, 82 72, 76 58 C92 64, 104 76, 110 92 Z"/>
        <path d="M110 92 C126 84, 138 72, 144 58 C128 64, 116 76, 110 92 Z"/>
        <path d="M110 120 C90 116, 76 104, 68 90 C86 94, 100 106, 110 120 Z"/>
        <path d="M110 120 C130 116, 144 104, 152 90 C134 94, 120 106, 110 120 Z"/>
        <text x="110" y="180" text-anchor="middle" font-family="Georgia, serif" font-size="14" letter-spacing="4" fill="currentColor" stroke="none">EX LIBRIS</text>
    </svg>
    <div class="editorial-band-inner">
        <div class="section-head">
            <div>
                <div class="section-kicker">Your Reading Desk</div>
                <h2 id="readingDeskHeading">Loans &amp; Recent Activity</h2>
            </div>
        </div>
        <div class="dash-grid">
            <section class="card">
                <div class="card-head">
                    <h2>Currently Borrowed</h2>
                    <a href="<?= e(url('member/my_loans.php')) ?>">View all &rarr;</a>
                </div>
<?php if (!$loans): ?>
                <div class="empty-note">No books are currently borrowed.</div>
<?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Book</th><th>Due</th><th>Status</th></tr></thead>
                        <tbody>
<?php foreach ($loans as $t): $isOver = $t['due_date'] < date('Y-m-d'); ?>
                            <tr>
                                <td class="cell-title"><?= e($t['title']) ?></td>
                                <td><?= e(format_date($t['due_date'])) ?></td>
                                <td><span class="badge <?= $isOver ? 'badge-danger' : 'badge-info' ?>"><?= $isOver ? 'Overdue' : 'Borrowed' ?></span></td>
                            </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
<?php endif; ?>
            </section>

            <section class="card">
                <div class="card-head">
                    <h2>Recent Activities</h2>
                    <a href="<?= e(url('member/my_history.php')) ?>">View history &rarr;</a>
                </div>
<?php if (!$recent): ?>
                <div class="empty-note">No borrowing activity yet.</div>
<?php else: ?>
                <ul class="activity-list">
<?php foreach ($recent as $t): ?>
                    <li class="activity-item">
                        <div class="activity-main">
                            <div class="activity-text"><?= e($t['title']) ?></div>
                            <div class="activity-meta"><?= e(ucfirst($t['status'])) ?> &middot; <?= e(format_date($t['borrow_date'])) ?></div>
                        </div>
                    </li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
            </section>
        </div>
    </div>
</section>
<?php include BASE_PATH . '/includes/footer.php'; ?>
