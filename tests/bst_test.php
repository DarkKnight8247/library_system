<?php
require_once __DIR__ . '/../src/dsa/BinarySearchTree.php';

function expectBstValue($expected, $actual, string $test): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, 'FAIL: ' . $test . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $test . PHP_EOL;
}

function bookIds(array $books): array
{
    $ids = [];
    foreach ($books as $book) {
        $ids[] = (int) $book['book_id'];
    }
    return $ids;
}

$tree = new BinarySearchTree();
expectBstValue(true, $tree->isEmpty(), 'new BST is empty');
expectBstValue(0, $tree->count(), 'empty BST count');
expectBstValue([], $tree->inOrderTraversal(), 'empty inorder traversal');
expectBstValue([], $tree->preOrderTraversal(), 'empty preorder traversal');
expectBstValue([], $tree->postOrderTraversal(), 'empty postorder traversal');
expectBstValue(null, $tree->display(), 'empty BST display');
expectBstValue(null, $tree->search(50), 'search in empty BST returns null');

foreach ([50, 30, 70, 20, 40, 60, 80] as $id) {
    expectBstValue(true, $tree->insert(['book_id' => $id, 'title' => 'Book ' . $id]), 'insert Book ID ' . $id);
}

expectBstValue(false, $tree->isEmpty(), 'BST is not empty after insertion');
expectBstValue(7, $tree->count(), 'BST count after multiple insertions');
expectBstValue(
    [20, 30, 40, 50, 60, 70, 80],
    bookIds($tree->inOrderTraversal()),
    'inorder traversal returns ascending Book IDs'
);
expectBstValue(
    [50, 30, 20, 40, 70, 60, 80],
    bookIds($tree->preOrderTraversal()),
    'preorder traversal visits root before child subtrees'
);
expectBstValue(
    [20, 40, 30, 60, 80, 70, 50],
    bookIds($tree->postOrderTraversal()),
    'postorder traversal visits root after child subtrees'
);

$found = $tree->search(60);
expectBstValue('Book 60', $found->book['title'], 'search finds an existing Book ID');
expectBstValue(null, $tree->search(99), 'search returns null for a missing Book ID');
expectBstValue(null, $tree->search('invalid'), 'search safely rejects invalid input');
expectBstValue(null, $tree->search(0), 'search safely rejects non-positive IDs');

expectBstValue(false, $tree->insert(['book_id' => '50', 'title' => 'Duplicate']), 'duplicate Book ID is rejected');
expectBstValue(7, $tree->count(), 'duplicate insertion does not change the tree');
$display = $tree->display();
expectBstValue(50, $display['book_id'], 'display returns the root node');
expectBstValue(30, $display['left']['book_id'], 'display includes the left child');
expectBstValue(70, $display['right']['book_id'], 'display includes the right child');

$invalidBookRejected = false;
try {
    $tree->insert(['title' => 'Missing ID']);
} catch (InvalidArgumentException $ex) {
    $invalidBookRejected = true;
}
expectBstValue(true, $invalidBookRejected, 'insertion rejects a missing Book ID');

echo 'All manual BST tests passed.' . PHP_EOL;
