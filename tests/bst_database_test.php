<?php
require_once __DIR__ . '/../includes/init.php';

function expectBstDatabase(bool $condition, string $test): void
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $test . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $test . PHP_EOL;
}

function buildBookBst(array $books): BinarySearchTree
{
    $tree = new BinarySearchTree();
    foreach ($books as $book) {
        if (!$tree->insert($book)) {
            throw new RuntimeException('Duplicate Book ID in database test input.');
        }
    }
    return $tree;
}

function bstBookIds(array $books): array
{
    $ids = [];
    foreach ($books as $book) {
        $ids[] = (int) $book['book_id'];
    }
    return $ids;
}

$initialBooks = BookModel::allForBst();
$initialTree = buildBookBst($initialBooks);
expectBstDatabase(
    $initialTree->count() === count($initialBooks),
    'all existing database books are inserted into the BST'
);

$inOrderIds = bstBookIds($initialTree->inOrderTraversal());
$ascending = true;
for ($index = 1, $length = count($inOrderIds); $index < $length; $index++) {
    if ($inOrderIds[$index - 1] >= $inOrderIds[$index]) {
        $ascending = false;
        break;
    }
}
expectBstDatabase($ascending, 'database-backed inorder traversal is strictly ascending');

if ($initialBooks) {
    $existingId = (int) $initialBooks[0]['book_id'];
    expectBstDatabase(
        $initialTree->search($existingId) !== null,
        'search locates an existing book loaded from MySQL'
    );
}

$pdo = db();
$categoryId = (int) $pdo->query(
    'SELECT category_id FROM categories ORDER BY category_id LIMIT 1'
)->fetchColumn();
if ($categoryId < 1) {
    throw new RuntimeException('The database test requires at least one book category.');
}

$newBookId = 0;
$pdo->beginTransaction();
try {
    $checkIsbn = $pdo->prepare('SELECT 1 FROM books WHERE isbn = ?');
    do {
        $isbn = str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
        $checkIsbn->execute([$isbn]);
    } while ($checkIsbn->fetchColumn());

    $insert = $pdo->prepare(
        'INSERT INTO books (isbn, title, author, year_published, category_id, total_copies, available_copies)
         VALUES (?, ?, ?, ?, ?, 1, 1)'
    );
    $insert->execute([$isbn, 'BST Database Rebuild Test', 'Test Author', 2025, $categoryId]);
    $newBookId = (int) $pdo->lastInsertId();

    $rebuiltTree = buildBookBst(BookModel::allForBst());
    $newBookNode = $rebuiltTree->search($newBookId);
    expectBstDatabase(
        $newBookNode !== null && $newBookNode->book['title'] === 'BST Database Rebuild Test',
        'a newly inserted MySQL book appears after rebuilding the BST'
    );
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

$afterRollback = buildBookBst(BookModel::allForBst());
expectBstDatabase(
    $newBookId > 0 && $afterRollback->search($newBookId) === null,
    'the temporary database-test book is absent after transaction rollback'
);

echo 'Database BST checks complete; the temporary book insert was rolled back.' . PHP_EOL;
