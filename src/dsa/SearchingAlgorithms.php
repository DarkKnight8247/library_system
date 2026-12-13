<?php
/**
 * Manual linear and binary searching for book records.
 */
class SearchingAlgorithms
{
    /**
     * Return the first matching book in the supplied order, or null if absent.
     */
    public function linearSearch(array $books, string $field, $target): ?array
    {
        $this->validateField($field);
        $searchValue = $this->normalizeTarget($field, $target);
        if ($searchValue === null) {
            return null;
        }

        foreach ($books as $book) {
            if ($this->compareValues($book[$field] ?? null, $searchValue, $field) === 0) {
                return $book;
            }
        }

        return null;
    }

    /**
     * Search ascending-key records and return the first matching duplicate.
     * Unsorted input is rejected rather than silently giving an unreliable result.
     */
    public function binarySearch(array $sortedBooks, string $field, $target): ?array
    {
        $this->validateField($field);
        $searchValue = $this->normalizeTarget($field, $target);
        if ($searchValue === null) {
            return null;
        }
        $this->assertAscending($sortedBooks, $field);

        $low = 0;
        $high = count($sortedBooks) - 1;
        $firstMatch = null;
        while ($low <= $high) {
            $middle = intdiv($low + $high, 2);
            $comparison = $this->compareValues(
                $sortedBooks[$middle][$field] ?? null,
                $searchValue,
                $field
            );

            if ($comparison < 0) {
                $low = $middle + 1;
            } elseif ($comparison > 0) {
                $high = $middle - 1;
            } else {
                $firstMatch = $sortedBooks[$middle];
                $high = $middle - 1;
            }
        }

        return $firstMatch;
    }

    private function assertAscending(array $books, string $field): void
    {
        for ($index = 1, $length = count($books); $index < $length; $index++) {
            if ($this->compareValues(
                $books[$index - 1][$field] ?? null,
                $books[$index][$field] ?? null,
                $field
            ) > 0) {
                throw new InvalidArgumentException(
                    'Binary search requires books sorted ascending by ' . $field . '.'
                );
            }
        }
    }

    private function validateField(string $field): void
    {
        if ($field !== 'book_id' && $field !== 'isbn' && $field !== 'title' && $field !== 'author') {
            throw new InvalidArgumentException('Unsupported book search field.');
        }
    }

    private function normalizeTarget(string $field, $target)
    {
        if ($field === 'book_id') {
            if (is_int($target)) {
                return $target > 0 ? $target : null;
            }
            if (is_string($target) && ctype_digit($target) && (int) $target > 0) {
                return (int) $target;
            }
            return null;
        }

        if (!is_string($target) && !is_int($target)) {
            return null;
        }
        $value = trim((string) $target);
        return $value === '' ? null : $value;
    }

    private function compareValues($left, $right, string $field): int
    {
        if ($field === 'book_id') {
            return (int) $left <=> (int) $right;
        }
        return strcasecmp((string) $left, (string) $right);
    }
}
