<?php
require_once __DIR__ . '/../includes/init.php';

function expectActivityLinkedList(bool $condition, string $test): void
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $test . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $test . PHP_EOL;
}

$pdo = db();
$pdo->beginTransaction();
try {
    $testLogId = log_activity(null, 'linked_list_test', 'Temporary linked-list test record');
    $list = ActivityModel::historyLinkedList();
    $items = $list->traverse();
    $listedIds = array_map(static function (array $row): int {
        return (int) $row['log_id'];
    }, $items);
    $expectedIds = array_map('intval', $pdo->query(
        'SELECT log_id FROM activity_logs ORDER BY log_id DESC'
    )->fetchAll(PDO::FETCH_COLUMN));

    expectActivityLinkedList(
        $listedIds !== [] && $listedIds[0] === $testLogId,
        'database activities are inserted into the list newest-first'
    );
    expectActivityLinkedList(
        $listedIds === $expectedIds,
        'linked-list traversal matches all database IDs in newest-first order'
    );

    $found = $list->search($testLogId);
    expectActivityLinkedList(
        $found !== null && (int) $found->data['log_id'] === $testLogId,
        'LinkedList::search finds an activity by log ID'
    );
    expectActivityLinkedList(
        $list->delete($testLogId),
        'LinkedList::delete removes the activity node'
    );

    $st = $pdo->prepare('SELECT COUNT(*) FROM activity_logs WHERE log_id = ?');
    $st->execute([$testLogId]);
    expectActivityLinkedList(
        (int) $st->fetchColumn() === 1,
        'deleting a linked-list node leaves its database activity record intact'
    );
    expectActivityLinkedList(
        $list->search($testLogId) === null,
        'deleted in-memory node is no longer searchable'
    );

    $reloadedList = ActivityModel::historyLinkedList();
    expectActivityLinkedList(
        $reloadedList->search($testLogId) !== null,
        'a fresh list reconstruction restores the node from persistent database history'
    );
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo 'Database Linked List checks complete; the temporary activity row was rolled back.' . PHP_EOL;
