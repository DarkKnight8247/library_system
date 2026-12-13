<?php
/**
 * Manually implemented LIFO stack backed by indexed PHP array storage.
 * No SPL stack or built-in collection is used.
 */
class Stack
{
    private array $items = [];
    private int $top = 0;

    public function push($item): void
    {
        $this->items[$this->top] = $item;
        $this->top++;
    }

    public function pop()
    {
        if ($this->isEmpty()) {
            return null;
        }

        $this->top--;
        $item = $this->items[$this->top];
        unset($this->items[$this->top]);

        if ($this->top === 0) {
            $this->items = [];
        }

        return $item;
    }

    public function peek()
    {
        return $this->isEmpty() ? null : $this->items[$this->top - 1];
    }

    /** Return a copy of the stack from top to bottom. */
    public function display(): array
    {
        $items = [];
        for ($i = $this->top - 1; $i >= 0; $i--) {
            $items[] = $this->items[$i];
        }
        return $items;
    }

    public function isEmpty(): bool
    {
        return $this->top === 0;
    }

    public function count(): int
    {
        return $this->top;
    }
}
