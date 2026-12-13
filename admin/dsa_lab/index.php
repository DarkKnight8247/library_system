<?php
require_once __DIR__ . '/../../includes/init.php';
require_role('admin');

$books = BookModel::allForBst();
$tree = new BinarySearchTree();
foreach ($books as $book) {
    if (!$tree->insert($book)) {
        throw new RuntimeException('Duplicate Book ID returned while rebuilding the BST.');
    }
}

$searchInput = trim(input_str($_GET, 'book_id'));
$searchNode = null;
$bstSearchState = '';
if ($searchInput !== '') {
    if (!ctype_digit($searchInput) || (int) $searchInput < 1) {
        $bstSearchState = 'invalid';
    } else {
        $searchNode = $tree->search((int) $searchInput);
        $bstSearchState = $searchNode === null ? 'not_found' : 'found';
    }
}

$inOrder = $tree->inOrderTraversal();
$preOrder = $tree->preOrderTraversal();
$postOrder = $tree->postOrderTraversal();
$treeDisplay = json_encode(
    $tree->display(),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
);

$algorithmBooks = BookModel::allForAlgorithms();
$sorter = new SortingAlgorithms();
$searcher = new SearchingAlgorithms();

$sortAlgorithm = input_str($_GET, 'sort_algorithm') === 'insertion' ? 'insertion' : 'bubble';
$sortField = 'book_id';
switch (input_str($_GET, 'sort_by')) {
    case 'isbn':
        $sortField = 'isbn';
        break;
    case 'title':
        $sortField = 'title';
        break;
    case 'author':
        $sortField = 'author';
        break;
    case 'available_copies':
        $sortField = 'available_copies';
        break;
}
$sortDirection = input_str($_GET, 'sort_direction') === 'desc' ? 'desc' : 'asc';
$sortMethod = $sortAlgorithm === 'insertion' ? 'insertionSort' : 'bubbleSort';
$sortedBooks = $sorter->$sortMethod($algorithmBooks, $sortField, $sortDirection);

$searchAlgorithm = input_str($_GET, 'search_algorithm') === 'binary' ? 'binary' : 'linear';
$searchField = 'book_id';
switch (input_str($_GET, 'search_by')) {
    case 'isbn':
        $searchField = 'isbn';
        break;
    case 'title':
        $searchField = 'title';
        break;
    case 'author':
        $searchField = 'author';
        break;
}
$searchValue = trim(input_str($_GET, 'search_value'));
$searchState = '';
$searchResult = null;
$searchTarget = null;
$searchErrorMessage = '';

if ($searchValue !== '') {
    if (str_len($searchValue) > 255) {
        $searchState = 'invalid';
        $searchErrorMessage = 'Search input must be 255 characters or fewer.';
    } elseif ($searchField === 'book_id') {
        if (!ctype_digit($searchValue) || (int) $searchValue < 1) {
            $searchState = 'invalid';
            $searchErrorMessage = 'Enter a positive whole-number Book ID.';
        } else {
            $searchTarget = (int) $searchValue;
        }
    } else {
        $searchTarget = $searchValue;
    }

    if ($searchState !== 'invalid') {
        if ($searchAlgorithm === 'binary') {
            $binarySearchBooks = $sorter->$sortMethod($algorithmBooks, $searchField, 'asc');
            $searchResult = $searcher->binarySearch($binarySearchBooks, $searchField, $searchTarget);
        } else {
            $searchResult = $searcher->linearSearch($algorithmBooks, $searchField, $searchTarget);
        }
        $searchState = $searchResult !== null
            ? 'found'
            : ($algorithmBooks ? 'not_found' : 'empty');
    }
}

$sortAlgorithmLabel = $sortAlgorithm === 'insertion' ? 'Insertion Sort' : 'Bubble Sort';
$searchAlgorithmLabel = $searchAlgorithm === 'binary' ? 'Binary Search' : 'Linear Search';
$searchFieldLabels = [
    'book_id' => 'Book ID',
    'isbn' => 'ISBN',
    'title' => 'Title',
    'author' => 'Author',
];
$sortFieldLabels = [
    'book_id' => 'Book ID',
    'isbn' => 'ISBN',
    'title' => 'Title',
    'author' => 'Author',
    'available_copies' => 'Available Copies',
];

$pageTitle = 'Binary Search Tree';
$activeMenu = 'dsa_lab';
$pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Data Structures Lab</h1>
        <div class="muted">Steps 10–11 · Binary Search Tree, sorting, and searching</div>
    </div>
</div>

<section class="card">
    <div class="card-head">
        <h2>Book Binary Search Tree</h2>
        <span class="badge badge-info"><?= (int) $tree->count() ?> books</span>
    </div>
    <p class="muted">
        The books table is read when this page loads. Books are inserted in title order for a repeatable tree shape;
        each node is placed by comparing its <code>book_id</code>. Search and traversals operate on the in-memory
        BinarySearchTree, not a database lookup by the entered ID.
    </p>

    <form method="get" action="<?= e(url('admin/dsa_lab/index.php')) ?>" class="toolbar" role="search">
        <input type="hidden" name="sort_algorithm" value="<?= e($sortAlgorithm) ?>">
        <input type="hidden" name="sort_by" value="<?= e($sortField) ?>">
        <input type="hidden" name="sort_direction" value="<?= e($sortDirection) ?>">
        <input type="hidden" name="search_algorithm" value="<?= e($searchAlgorithm) ?>">
        <input type="hidden" name="search_by" value="<?= e($searchField) ?>">
        <input type="hidden" name="search_value" value="<?= e($searchValue) ?>">
        <div class="field field-sm">
            <label for="bookIdSearch">Search by Book ID</label>
            <input id="bookIdSearch" name="book_id" type="number" min="1" step="1"
                   class="form-control" value="<?= e($searchInput) ?>" placeholder="Enter a Book ID">
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Search BST</button>
            <?php if ($searchInput !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url('admin/dsa_lab/index.php')) ?>">Clear</a>
            <?php endif; ?>
        </div>
    </form>

<?php if ($bstSearchState === 'invalid'): ?>
    <div class="alert alert-error" role="status">
        <span>Enter a valid positive whole-number Book ID.</span>
    </div>
<?php elseif ($bstSearchState === 'not_found'): ?>
    <div class="alert alert-info" role="status">
        <span>Book ID #<?= e($searchInput) ?> was not found in the Binary Search Tree.</span>
    </div>
<?php elseif ($bstSearchState === 'found'): ?>
    <div class="alert alert-success" role="status">
        <span>Book ID #<?= (int) $searchNode->book['book_id'] ?> was found by BST search.</span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Book ID</th><th>Title</th><th>Author</th><th>ISBN</th><th>Year</th><th>Available Copies</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= (int) $searchNode->book['book_id'] ?></td>
                    <td><?= e($searchNode->book['title']) ?></td>
                    <td><?= e($searchNode->book['author']) ?></td>
                    <td><?= e($searchNode->book['isbn']) ?></td>
                    <td><?= (int) $searchNode->book['year_published'] ?></td>
                    <td><?= (int) $searchNode->book['available_copies'] ?></td>
                </tr>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>

<section class="card">
    <div class="card-head"><h2>Tree Traversals</h2></div>
<?php if ($tree->isEmpty()): ?>
    <div class="empty-note">No books are available to insert into the BST.</div>
<?php else: ?>
    <div class="bst-traversals">
<?php foreach ([
    ['Inorder (left, root, right)', $inOrder],
    ['Preorder (root, left, right)', $preOrder],
    ['Postorder (left, right, root)', $postOrder],
] as [$label, $items]): ?>
        <div class="bst-traversal">
            <h3><?= e($label) ?></h3>
            <ol>
<?php foreach ($items as $item): ?>
                <li><strong>#<?= (int) $item['book_id'] ?></strong> <?= e($item['title']) ?></li>
<?php endforeach; ?>
            </ol>
        </div>
<?php endforeach; ?>
    </div>
<?php endif; ?>
</section>

<section class="card">
    <div class="card-head"><h2>Tree Structure</h2></div>
<?php if ($tree->isEmpty()): ?>
    <div class="empty-note">The empty BST has no root node.</div>
<?php else: ?>
    <details>
        <summary>Display nested BST nodes (Book ID, title, left and right children)</summary>
        <pre class="bst-tree-display"><?= e($treeDisplay) ?></pre>
    </details>
<?php endif; ?>
</section>

<section class="card">
    <div class="card-head">
        <h2>Manual Sorting and Searching Algorithms</h2>
        <span class="badge badge-info"><?= (int) count($algorithmBooks) ?> database books</span>
    </div>
    <p class="muted">
        The records below are loaded from MySQL through BookModel. Sorting and searching are then performed
        by the manual PHP algorithms. Title and Author searches are exact and case-insensitive; a search with
        duplicate values returns the first matching book.
    </p>

    <h3>Sorting</h3>
    <form method="get" action="<?= e(url('admin/dsa_lab/index.php')) ?>" class="toolbar">
        <input type="hidden" name="book_id" value="<?= e($searchInput) ?>">
        <input type="hidden" name="search_algorithm" value="<?= e($searchAlgorithm) ?>">
        <input type="hidden" name="search_by" value="<?= e($searchField) ?>">
        <input type="hidden" name="search_value" value="<?= e($searchValue) ?>">
        <div class="field field-sm">
            <label for="sortAlgorithm">Sorting algorithm</label>
            <select id="sortAlgorithm" name="sort_algorithm" class="form-control">
                <option value="bubble"<?= $sortAlgorithm === 'bubble' ? ' selected' : '' ?>>Bubble Sort</option>
                <option value="insertion"<?= $sortAlgorithm === 'insertion' ? ' selected' : '' ?>>Insertion Sort</option>
            </select>
        </div>
        <div class="field field-sm">
            <label for="sortBy">Sort by</label>
            <select id="sortBy" name="sort_by" class="form-control">
<?php foreach ($sortFieldLabels as $field => $label): ?>
                <option value="<?= e($field) ?>"<?= $sortField === $field ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
            </select>
        </div>
        <div class="field field-sm">
            <label for="sortDirection">Direction</label>
            <select id="sortDirection" name="sort_direction" class="form-control">
                <option value="asc"<?= $sortDirection === 'asc' ? ' selected' : '' ?>>Ascending</option>
                <option value="desc"<?= $sortDirection === 'desc' ? ' selected' : '' ?>>Descending</option>
            </select>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Run Sort</button>
        </div>
    </form>

    <h3>Searching</h3>
    <form method="get" action="<?= e(url('admin/dsa_lab/index.php')) ?>" class="toolbar">
        <input type="hidden" name="book_id" value="<?= e($searchInput) ?>">
        <input type="hidden" name="sort_algorithm" value="<?= e($sortAlgorithm) ?>">
        <input type="hidden" name="sort_by" value="<?= e($sortField) ?>">
        <input type="hidden" name="sort_direction" value="<?= e($sortDirection) ?>">
        <div class="field field-sm">
            <label for="searchAlgorithm">Search algorithm</label>
            <select id="searchAlgorithm" name="search_algorithm" class="form-control">
                <option value="linear"<?= $searchAlgorithm === 'linear' ? ' selected' : '' ?>>Linear Search</option>
                <option value="binary"<?= $searchAlgorithm === 'binary' ? ' selected' : '' ?>>Binary Search</option>
            </select>
        </div>
        <div class="field field-sm">
            <label for="searchBy">Search by</label>
            <select id="searchBy" name="search_by" class="form-control">
<?php foreach ($searchFieldLabels as $field => $label): ?>
                <option value="<?= e($field) ?>"<?= $searchField === $field ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
            </select>
        </div>
        <div class="field field-grow">
            <label for="searchValue">Search value</label>
            <input id="searchValue" name="search_value" type="text" maxlength="255" class="form-control"
                   value="<?= e($searchValue) ?>" placeholder="Book ID, ISBN, title, or author">
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Run Search</button>
            <?php if ($searchValue !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url('admin/dsa_lab/index.php')) ?>">Clear Algorithms</a>
            <?php endif; ?>
        </div>
    </form>

<?php if ($searchAlgorithm === 'binary' && $searchValue !== '' && $searchState !== 'invalid'): ?>
    <p class="muted">
        Binary Search first uses <?= e($sortAlgorithmLabel) ?> to arrange records ascending by
        <?= e($searchFieldLabels[$searchField]) ?>.
    </p>
<?php endif; ?>

<?php if ($searchState === 'invalid'): ?>
    <div class="alert alert-error" role="status"><span><?= e($searchErrorMessage) ?></span></div>
<?php elseif ($searchState === 'empty'): ?>
    <div class="alert alert-info" role="status">
        <span>The selected algorithm ran against an empty book dataset; no match was found.</span>
    </div>
<?php elseif ($searchState === 'not_found'): ?>
    <div class="alert alert-info" role="status">
        <span><?= e($searchAlgorithmLabel) ?> did not find a book matching that <?= e($searchFieldLabels[$searchField]) ?>.</span>
    </div>
<?php elseif ($searchState === 'found'): ?>
    <div class="alert alert-success" role="status">
        <span>
            <?= e($searchAlgorithmLabel) ?> found the first matching book:
            #<?= (int) $searchResult['book_id'] ?> · <?= e($searchResult['title']) ?>.
        </span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Book ID</th><th>Title</th><th>Author</th><th>ISBN</th><th>Available Copies</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= (int) $searchResult['book_id'] ?></td>
                    <td><?= e($searchResult['title']) ?></td>
                    <td><?= e($searchResult['author']) ?></td>
                    <td><?= e($searchResult['isbn']) ?></td>
                    <td><?= (int) $searchResult['available_copies'] ?></td>
                </tr>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>

<section class="card">
    <div class="card-head">
        <h2><?= e($sortAlgorithmLabel) ?> Results</h2>
        <span class="badge badge-info">
            <?= e($sortFieldLabels[$sortField]) ?> · <?= $sortDirection === 'asc' ? 'Ascending' : 'Descending' ?>
        </span>
    </div>
<?php if (!$sortedBooks): ?>
    <div class="empty-note">No books are available to sort.</div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Position</th><th>Book ID</th><th>Title</th><th>Author</th><th>ISBN</th><th>Available Copies</th></tr>
            </thead>
            <tbody>
<?php foreach ($sortedBooks as $index => $book): ?>
                <tr>
                    <td><?= (int) $index + 1 ?></td>
                    <td><?= (int) $book['book_id'] ?></td>
                    <td><?= e($book['title']) ?></td>
                    <td><?= e($book['author']) ?></td>
                    <td><?= e($book['isbn']) ?></td>
                    <td><?= (int) $book['available_copies'] ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>

<?php include BASE_PATH . '/includes/footer.php'; ?>
