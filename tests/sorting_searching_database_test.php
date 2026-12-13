<?php
require_once __DIR__ . '/../includes/init.php';

function expectDatabaseAlgorithms(bool $condition, string $test): void
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $test . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $test . PHP_EOL;
}

$books = BookModel::allForAlgorithms();
$sorter = new SortingAlgorithms();
$searcher = new SearchingAlgorithms();
$byTitle = $sorter->bubbleSort($books, 'title', 'asc');
$titlesAscending = true;
for ($index = 1, $length = count($byTitle); $index < $length; $index++) {
    if (strcasecmp($byTitle[$index - 1]['title'], $byTitle[$index]['title']) > 0) {
        $titlesAscending = false;
        break;
    }
}
expectDatabaseAlgorithms(
    count($byTitle) === count($books) && $titlesAscending,
    'Bubble Sort orders actual MySQL book records by title'
);

if ($books) {
    $target = $books[count($books) - 1];
    $linearResult = $searcher->linearSearch($books, 'book_id', (int) $target['book_id']);
    $booksById = $sorter->insertionSort($books, 'book_id', 'asc');
    $binaryResult = $searcher->binarySearch($booksById, 'book_id', (int) $target['book_id']);
    expectDatabaseAlgorithms(
        $linearResult !== null && (int) $linearResult['book_id'] === (int) $target['book_id'],
        'Linear Search finds an actual database book'
    );
    expectDatabaseAlgorithms(
        $binaryResult !== null && $binaryResult['title'] === $target['title'],
        'Insertion Sort prepares actual records for Binary Search by Book ID'
    );

    $isbnTarget = (string) $target['isbn'];
    $booksByIsbn = $sorter->insertionSort($books, 'isbn', 'asc');
    $binaryIsbnResult = $searcher->binarySearch($booksByIsbn, 'isbn', $isbnTarget);
    expectDatabaseAlgorithms(
        $binaryIsbnResult !== null && (int) $binaryIsbnResult['book_id'] === (int) $target['book_id'],
        'Binary Search finds an actual database book after sorting by ISBN'
    );
} else {
    expectDatabaseAlgorithms(
        $searcher->linearSearch([], 'book_id', 1) === null &&
            $searcher->binarySearch([], 'book_id', 1) === null,
        'both searching algorithms handle an empty database dataset'
    );
}

echo 'Database sorting and searching checks complete; no database rows were changed.' . PHP_EOL;
