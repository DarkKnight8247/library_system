<?php
/**
 * Manual comparison-based sorting algorithms for book records.
 * No PHP sorting or collection functions are used.
 */
class SortingAlgorithms
{
    /** Sort books with adjacent comparisons and swaps. */
    public function bubbleSort(array $books, string $field, string $direction = 'asc'): array
    {
        $this->validateOptions($field, $direction);
        $length = count($books);

        for ($pass = 0; $pass < $length - 1; $pass++) {
            $swapped = false;
            for ($index = 0; $index < $length - $pass - 1; $index++) {
                if ($this->compareBooks($books[$index], $books[$index + 1], $field, $direction) > 0) {
                    $temporary = $books[$index];
                    $books[$index] = $books[$index + 1];
                    $books[$index + 1] = $temporary;
                    $swapped = true;
                }
            }
            if (!$swapped) {
                break;
            }
        }

        return $books;
    }

    /** Sort books by inserting each record into the already-ordered prefix. */
    public function insertionSort(array $books, string $field, string $direction = 'asc'): array
    {
        $this->validateOptions($field, $direction);
        $length = count($books);

        for ($index = 1; $index < $length; $index++) {
            $book = $books[$index];
            $position = $index - 1;
            while ($position >= 0 &&
                $this->compareBooks($books[$position], $book, $field, $direction) > 0) {
                $books[$position + 1] = $books[$position];
                $position--;
            }
            $books[$position + 1] = $book;
        }

        return $books;
    }

    private function validateOptions(string $field, string $direction): void
    {
        if ($field !== 'book_id' && $field !== 'isbn' && $field !== 'title'
            && $field !== 'author' && $field !== 'available_copies') {
            throw new InvalidArgumentException('Unsupported book sort field.');
        }
        if ($direction !== 'asc' && $direction !== 'desc') {
            throw new InvalidArgumentException('Sort direction must be asc or desc.');
        }
    }

    private function compareBooks(array $left, array $right, string $field, string $direction): int
    {
        if ($field === 'book_id' || $field === 'available_copies') {
            $comparison = (int) ($left[$field] ?? 0) <=> (int) ($right[$field] ?? 0);
        } else {
            $comparison = strcasecmp((string) ($left[$field] ?? ''), (string) ($right[$field] ?? ''));
        }

        return $direction === 'desc' ? -$comparison : $comparison;
    }
}
