<?php
/**
 * A node in the book Binary Search Tree.
 * The BSTNode name avoids colliding with the Linked List's Node class.
 */
class BSTNode
{
    public array $book;
    public ?BSTNode $left = null;
    public ?BSTNode $right = null;

    public function __construct(array $book)
    {
        $this->book = $book;
    }
}

/**
 * Manually implemented Binary Search Tree keyed by books.book_id.
 */
class BinarySearchTree
{
    private ?BSTNode $root = null;
    private int $size = 0;

    /**
     * Insert a book using its Book ID. Duplicate IDs are ignored.
     * Returns false for a duplicate and true when a new node is added.
     */
    public function insert(array $book): bool
    {
        $bookId = self::parseBookId($book['book_id'] ?? null);
        if ($bookId === null) {
            throw new InvalidArgumentException('A book must have a positive integer book_id.');
        }

        $node = new BSTNode($book);
        if ($this->root === null) {
            $this->root = $node;
            $this->size++;
            return true;
        }

        $current = $this->root;
        while (true) {
            $currentId = (int) $current->book['book_id'];
            if ($bookId === $currentId) {
                return false;
            }

            if ($bookId < $currentId) {
                if ($current->left === null) {
                    $current->left = $node;
                    $this->size++;
                    return true;
                }
                $current = $current->left;
            } else {
                if ($current->right === null) {
                    $current->right = $node;
                    $this->size++;
                    return true;
                }
                $current = $current->right;
            }
        }
    }

    /** Search the tree by Book ID, returning its node or null when absent/invalid. */
    public function search($bookId): ?BSTNode
    {
        $targetId = self::parseBookId($bookId);
        if ($targetId === null) {
            return null;
        }

        $current = $this->root;
        while ($current !== null) {
            $currentId = (int) $current->book['book_id'];
            if ($targetId === $currentId) {
                return $current;
            }
            $current = $targetId < $currentId ? $current->left : $current->right;
        }

        return null;
    }

    /** Return books in ascending Book ID order. */
    public function inOrderTraversal(): array
    {
        $books = [];
        $this->collectInOrder($this->root, $books);
        return $books;
    }

    /** Return books in root-left-right order. */
    public function preOrderTraversal(): array
    {
        $books = [];
        $this->collectPreOrder($this->root, $books);
        return $books;
    }

    /** Return books in left-right-root order. */
    public function postOrderTraversal(): array
    {
        $books = [];
        $this->collectPostOrder($this->root, $books);
        return $books;
    }

    /** Return the tree structure as nested book_id/title/left/right data. */
    public function display(): ?array
    {
        return $this->displayNode($this->root);
    }

    public function isEmpty(): bool
    {
        return $this->root === null;
    }

    public function count(): int
    {
        return $this->size;
    }

    private function collectInOrder(?BSTNode $node, array &$books): void
    {
        if ($node === null) {
            return;
        }
        $this->collectInOrder($node->left, $books);
        $books[] = $node->book;
        $this->collectInOrder($node->right, $books);
    }

    private function collectPreOrder(?BSTNode $node, array &$books): void
    {
        if ($node === null) {
            return;
        }
        $books[] = $node->book;
        $this->collectPreOrder($node->left, $books);
        $this->collectPreOrder($node->right, $books);
    }

    private function collectPostOrder(?BSTNode $node, array &$books): void
    {
        if ($node === null) {
            return;
        }
        $this->collectPostOrder($node->left, $books);
        $this->collectPostOrder($node->right, $books);
        $books[] = $node->book;
    }

    private function displayNode(?BSTNode $node): ?array
    {
        if ($node === null) {
            return null;
        }

        return [
            'book_id' => (int) $node->book['book_id'],
            'title' => (string) ($node->book['title'] ?? ''),
            'left' => $this->displayNode($node->left),
            'right' => $this->displayNode($node->right),
        ];
    }

    private static function parseBookId($value): ?int
    {
        if (is_int($value)) {
            $bookId = $value;
        } elseif (is_string($value) && ctype_digit($value)) {
            $bookId = (int) $value;
        } else {
            return null;
        }

        return $bookId > 0 ? $bookId : null;
    }
}
