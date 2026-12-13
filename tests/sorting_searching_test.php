<?php
require_once __DIR__ . '/../src/dsa/SortingAlgorithms.php';
require_once __DIR__ . '/../src/dsa/SearchingAlgorithms.php';

function expectAlgorithmValue($expected, $actual, string $test): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, 'FAIL: ' . $test . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $test . PHP_EOL;
}

function algorithmBookIds(array $books): array
{
    $ids = [];
    foreach ($books as $book) {
        $ids[] = (int) $book['book_id'];
    }
    return $ids;
}

$books = [
    ['book_id' => 3, 'isbn' => '3333333333', 'title' => 'Orchid', 'author' => 'Author C', 'available_copies' => 1],
    ['book_id' => 1, 'isbn' => '1111111111', 'title' => 'Birch', 'author' => 'Author A', 'available_copies' => 2],
    ['book_id' => 4, 'isbn' => '4444444444', 'title' => 'Maple', 'author' => 'Author A', 'available_copies' => 1],
    ['book_id' => 2, 'isbn' => '2222222222', 'title' => 'Birch', 'author' => 'Author B', 'available_copies' => 0],
];
$sorter = new SortingAlgorithms();
$searcher = new SearchingAlgorithms();

expectAlgorithmValue([], $sorter->bubbleSort([], 'book_id'), 'Bubble Sort handles an empty dataset');
expectAlgorithmValue([], $sorter->insertionSort([], 'title'), 'Insertion Sort handles an empty dataset');
expectAlgorithmValue(
    [1, 2, 3, 4],
    algorithmBookIds($sorter->bubbleSort($books, 'book_id', 'asc')),
    'Bubble Sort orders Book IDs ascending'
);
expectAlgorithmValue(
    [4, 3, 2, 1],
    algorithmBookIds($sorter->bubbleSort($books, 'book_id', 'desc')),
    'Bubble Sort orders Book IDs descending'
);
expectAlgorithmValue(
    [1, 2, 4, 3],
    algorithmBookIds($sorter->insertionSort($books, 'title', 'asc')),
    'Insertion Sort orders titles ascending and remains stable for duplicates'
);
expectAlgorithmValue(
    [3, 4, 1, 2],
    algorithmBookIds($sorter->insertionSort($books, 'title', 'desc')),
    'Insertion Sort orders titles descending and remains stable for duplicates'
);
expectAlgorithmValue(
    [2, 3, 4, 1],
    algorithmBookIds($sorter->bubbleSort($books, 'available_copies', 'asc')),
    'Bubble Sort compares available-copy counts numerically'
);

expectAlgorithmValue(null, $searcher->linearSearch([], 'book_id', 1), 'Linear Search handles an empty dataset');
expectAlgorithmValue(
    3,
    (int) $searcher->linearSearch($books, 'book_id', '3')['book_id'],
    'Linear Search finds an existing Book ID'
);
expectAlgorithmValue(null, $searcher->linearSearch($books, 'book_id', 99), 'Linear Search returns null when missing');
expectAlgorithmValue(
    1,
    (int) $searcher->linearSearch($books, 'title', 'bIrCh')['book_id'],
    'Linear Search is case-insensitive and returns the first duplicate'
);
expectAlgorithmValue(null, $searcher->linearSearch($books, 'book_id', 'invalid'), 'Linear Search rejects invalid IDs');

$booksById = $sorter->bubbleSort($books, 'book_id', 'asc');
expectAlgorithmValue(null, $searcher->binarySearch([], 'book_id', 1), 'Binary Search handles an empty dataset');
expectAlgorithmValue(
    3,
    (int) $searcher->binarySearch($booksById, 'book_id', 3)['book_id'],
    'Binary Search finds a Book ID after ascending sort'
);
expectAlgorithmValue(null, $searcher->binarySearch($booksById, 'book_id', 99), 'Binary Search returns null when missing');
expectAlgorithmValue(
    1,
    (int) $searcher->binarySearch(
        $sorter->insertionSort($books, 'title', 'asc'),
        'title',
        'Birch'
    )['book_id'],
    'Binary Search returns the first matching duplicate in sorted data'
);
expectAlgorithmValue(
    2,
    (int) $searcher->binarySearch(
        $sorter->insertionSort($books, 'isbn', 'asc'),
        'isbn',
        '2222222222'
    )['book_id'],
    'Binary Search works on records manually sorted by ISBN'
);

$unsortedRejected = false;
try {
    $searcher->binarySearch($books, 'book_id', 3);
} catch (InvalidArgumentException $ex) {
    $unsortedRejected = true;
}
expectAlgorithmValue(true, $unsortedRejected, 'Binary Search rejects input not sorted by its key');

echo 'All manual sorting and searching tests passed.' . PHP_EOL;
