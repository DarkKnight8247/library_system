<?php
require_once __DIR__ . '/../src/dsa/Queue.php';

function expectQueueValue($expected, $actual, string $test): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, 'FAIL: ' . $test . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $test . PHP_EOL;
}

$queue = new Queue();
expectQueueValue(true, $queue->isEmpty(), 'new queue is empty');
expectQueueValue(null, $queue->peek(), 'peek on empty queue returns null');
expectQueueValue(null, $queue->dequeue(), 'dequeue on empty queue returns null');
expectQueueValue([], $queue->display(), 'display on empty queue returns an empty list');

$queue->enqueue('Request A');
expectQueueValue(1, $queue->count(), 'single-item queue count');
expectQueueValue('Request A', $queue->peek(), 'single-item peek');
expectQueueValue('Request A', $queue->dequeue(), 'single-item dequeue');
expectQueueValue(true, $queue->isEmpty(), 'single-item queue becomes empty');

$queue->enqueue('Request A');
$queue->enqueue('Request B');
$queue->enqueue('Request C');
expectQueueValue(['Request A', 'Request B', 'Request C'], $queue->display(), 'enqueue keeps FIFO order');
expectQueueValue('Request A', $queue->peek(), 'peek does not remove the head');
expectQueueValue('Request A', $queue->dequeue(), 'dequeue removes the first item');
expectQueueValue(['Request B', 'Request C'], $queue->display(), 'remaining queue after dequeue');
expectQueueValue('Request B', $queue->peek(), 'second item becomes the head');
expectQueueValue('Request B', $queue->dequeue(), 'second dequeue follows FIFO');
expectQueueValue(['Request C'], $queue->display(), 'one request remains after two dequeues');

echo 'All manual Queue tests passed.' . PHP_EOL;
