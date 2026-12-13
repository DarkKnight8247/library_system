<?php
/**
 * Manually implemented FIFO queue backed by indexed PHP array storage.
 * No SPL queue or built-in collection is used.
 */
class Queue
{
    private array $items = [];
    private int $head = 0;
    private int $tail = 0;

    public function enqueue($item): void
    {
        $this->items[$this->tail] = $item;
        $this->tail++;
    }

    public function dequeue()
    {
        if ($this->isEmpty()) {
            return null;
        }

        $item = $this->items[$this->head];
        unset($this->items[$this->head]);
        $this->head++;

        if ($this->head === $this->tail) {
            $this->items = [];
            $this->head = 0;
            $this->tail = 0;
        }

        return $item;
    }

    public function peek()
    {
        return $this->isEmpty() ? null : $this->items[$this->head];
    }

    /** Return a copy of the active queue contents in FIFO order. */
    public function display(): array
    {
        $items = [];
        for ($i = $this->head; $i < $this->tail; $i++) {
            $items[] = $this->items[$i];
        }
        return $items;
    }

    public function isEmpty(): bool
    {
        return $this->head === $this->tail;
    }

    public function count(): int
    {
        return $this->tail - $this->head;
    }
}
