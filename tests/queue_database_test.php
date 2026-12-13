<?php
require_once __DIR__ . '/../includes/init.php';

function expectDatabaseQueue(bool $condition, string $test): void
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $test . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $test . PHP_EOL;
}

$pdo = db();
$originalIds = $pdo->query(
    "SELECT request_id FROM borrow_requests
      WHERE status = 'pending'
      ORDER BY requested_at, request_id"
)->fetchAll(PDO::FETCH_COLUMN);
$queue = LendingModel::pendingBorrowQueue();
$queuedIds = array_map(static function (array $row): int {
    return (int) $row['request_id'];
}, $queue->display());
expectDatabaseQueue($queuedIds === array_map('intval', $originalIds), 'database rows rebuild in FIFO order');

if (count($originalIds) > 1) {
    $laterId = (int) $originalIds[1];
    $headId = (int) $originalIds[0];
    $idQueue = new Queue();
    foreach ($originalIds as $requestId) {
        $idQueue->enqueue((int) $requestId);
    }
    try {
        LendingModel::assertNextRequestIsHead($idQueue, $laterId);
        expectDatabaseQueue(false, 'processing a later request is rejected');
    } catch (InvalidArgumentException $ex) {
        expectDatabaseQueue(
            strpos($ex->getMessage(), 'next request is #' . $headId) !== false,
            'FIFO guard rejects processing a later request'
        );
    }
} else {
    echo 'SKIP: FIFO processing guard needs at least two pending database rows.' . PHP_EOL;
}

$pending = $pdo->query(
    "SELECT member_id, book_id FROM borrow_requests WHERE status = 'pending' LIMIT 1"
)->fetch();
if ($pending) {
    $pdo->beginTransaction();
    $duplicateRejected = false;
    try {
        $st = $pdo->prepare(
            "INSERT INTO borrow_requests (member_id, book_id, status) VALUES (?, ?, 'pending')"
        );
        $st->execute([(int) $pending['member_id'], (int) $pending['book_id']]);
    } catch (PDOException $ex) {
        $duplicateRejected = (int) ($ex->errorInfo[1] ?? 0) === 1062;
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
    expectDatabaseQueue($duplicateRejected, 'database rejects a duplicate pending member/book request');

    foreach (['cancelled', 'rejected'] as $status) {
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                'UPDATE borrow_requests SET status = ?, processed_at = NOW() WHERE request_id = ?'
            );
            $st->execute([$status, (int) $originalIds[0]]);
            $remainingIds = array_map(static function (array $row): int {
                return (int) $row['request_id'];
            }, LendingModel::pendingBorrowQueue()->display());
            expectDatabaseQueue(
                !in_array((int) $originalIds[0], $remainingIds, true),
                $status . ' request is removed from the rebuilt pending queue'
            );
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }
} else {
    echo 'SKIP: duplicate/cancellation/rejection tests need one pending database row.' . PHP_EOL;
}

echo 'Database Queue checks complete; all test writes were rolled back.' . PHP_EOL;
