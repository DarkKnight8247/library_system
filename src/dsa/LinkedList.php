<?php
/**
 * A node in a manually implemented singly linked list.
 */
class Node
{
    public $data;
    public ?Node $next = null;

    public function __construct($data)
    {
        $this->data = $data;
    }
}

/**
 * Manually implemented singly linked list using nodes and next references.
 */
class LinkedList
{
    public ?Node $head = null;

    public function insertAtBeginning($data): void
    {
        $node = new Node($data);
        $node->next = $this->head;
        $this->head = $node;
    }

    public function insertAtEnd($data): void
    {
        $node = new Node($data);
        if ($this->head === null) {
            $this->head = $node;
            return;
        }

        $current = $this->head;
        while ($current->next !== null) {
            $current = $current->next;
        }
        $current->next = $node;
    }

    public function delete($id): bool
    {
        if ($this->head === null) {
            return false;
        }

        if ($this->matchesId($this->head->data, $id)) {
            $this->head = $this->head->next;
            return true;
        }

        $previous = $this->head;
        $current = $this->head->next;
        while ($current !== null) {
            if ($this->matchesId($current->data, $id)) {
                $previous->next = $current->next;
                return true;
            }
            $previous = $current;
            $current = $current->next;
        }

        return false;
    }

    public function search($id): ?Node
    {
        $current = $this->head;
        while ($current !== null) {
            if ($this->matchesId($current->data, $id)) {
                return $current;
            }
            $current = $current->next;
        }

        return null;
    }

    /** Return the node data in head-to-tail order by following next references. */
    public function traverse(): array
    {
        $items = [];
        $current = $this->head;
        while ($current !== null) {
            $items[] = $current->data;
            $current = $current->next;
        }
        return $items;
    }

    public function isEmpty(): bool
    {
        return $this->head === null;
    }

    public function count(): int
    {
        $total = 0;
        $current = $this->head;
        while ($current !== null) {
            $total++;
            $current = $current->next;
        }
        return $total;
    }

    private function matchesId($data, $id): bool
    {
        if (is_array($data)) {
            $dataId = $data['log_id'] ?? $data['id'] ?? null;
        } elseif (is_object($data)) {
            $dataId = $data->log_id ?? $data->id ?? null;
        } else {
            $dataId = $data;
        }

        return $dataId !== null && (string) $dataId === (string) $id;
    }
}
