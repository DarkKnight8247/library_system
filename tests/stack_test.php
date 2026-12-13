<?php
require_once __DIR__ . '/../src/dsa/Stack.php';

function expectStackValue($expected, $actual, string $test): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, 'FAIL: ' . $test . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $test . PHP_EOL;
}

$stack = new Stack();
expectStackValue(true, $stack->isEmpty(), 'new stack is empty');
expectStackValue(null, $stack->peek(), 'peek on empty stack returns null');
expectStackValue(null, $stack->pop(), 'pop on empty stack returns null');
expectStackValue([], $stack->display(), 'display on empty stack returns an empty list');

$stack->push('Action A');
expectStackValue(1, $stack->count(), 'single-item stack count');
expectStackValue('Action A', $stack->peek(), 'single-item peek');
expectStackValue('Action A', $stack->pop(), 'single-item pop');
expectStackValue(true, $stack->isEmpty(), 'single-item stack becomes empty');

$stack->push('Action A');
$stack->push('Action B');
$stack->push('Action C');
expectStackValue(['Action C', 'Action B', 'Action A'], $stack->display(), 'display lists top to bottom');
expectStackValue('Action C', $stack->peek(), 'peek returns Action C');
expectStackValue('Action C', $stack->pop(), 'pop removes Action C');
expectStackValue(['Action B', 'Action A'], $stack->display(), 'remaining stack is Action B then Action A');

echo 'All manual Stack tests passed.' . PHP_EOL;
