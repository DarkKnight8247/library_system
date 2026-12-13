<?php
require_once __DIR__ . '/../src/dsa/LinkedList.php';

function expectLinkedListValue($expected, $actual, string $test): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, 'FAIL: ' . $test . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $test . PHP_EOL;
}

function linkedListItemIds(array $items): array
{
    return array_map(static function (array $item): int {
        return (int) $item['id'];
    }, $items);
}

$list = new LinkedList();
expectLinkedListValue(true, $list->isEmpty(), 'new linked list is empty');
expectLinkedListValue(0, $list->count(), 'empty linked list count');
expectLinkedListValue([], $list->traverse(), 'empty linked list traversal');
expectLinkedListValue(null, $list->search(1), 'search in empty list returns null');
expectLinkedListValue(false, $list->delete(1), 'delete in empty list returns false');

$list->insertAtEnd(['id' => 2, 'value' => 'middle']);
expectLinkedListValue(false, $list->isEmpty(), 'list is not empty after one insertion');
expectLinkedListValue(1, $list->count(), 'single-node count');
expectLinkedListValue([2], linkedListItemIds($list->traverse()), 'single-node traversal');
expectLinkedListValue('middle', $list->search(2)->data['value'], 'search finds an existing node');
expectLinkedListValue(null, $list->search(99), 'search for missing ID returns null');

$list->insertAtBeginning(['id' => 1, 'value' => 'head']);
$list->insertAtEnd(['id' => 3, 'value' => 'tail']);
$list->insertAtEnd(['id' => 4, 'value' => 'last']);
expectLinkedListValue(4, $list->count(), 'multiple insertion count');
expectLinkedListValue([1, 2, 3, 4], linkedListItemIds($list->traverse()), 'beginning and end insertion order');

expectLinkedListValue(true, $list->delete(1), 'delete head node');
expectLinkedListValue([2, 3, 4], linkedListItemIds($list->traverse()), 'head deletion reconnects list');
expectLinkedListValue(true, $list->delete(3), 'delete middle node');
expectLinkedListValue([2, 4], linkedListItemIds($list->traverse()), 'middle deletion reconnects list');
expectLinkedListValue(true, $list->delete(4), 'delete last node');
expectLinkedListValue([2], linkedListItemIds($list->traverse()), 'last deletion preserves earlier nodes');
expectLinkedListValue(false, $list->delete(4), 'deleting a missing ID returns false');
expectLinkedListValue(true, $list->delete(2), 'delete final remaining node');
expectLinkedListValue(true, $list->isEmpty(), 'list is empty after deleting all nodes');

echo 'All manual Linked List tests passed.' . PHP_EOL;
