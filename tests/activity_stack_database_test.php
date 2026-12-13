<?php
require_once __DIR__ . '/../includes/init.php';

$firstLoad = ActivityModel::historyStack();
$secondLoad = ActivityModel::historyStack();
$firstDisplay = $firstLoad->display();
$secondDisplay = $secondLoad->display();
$firstIds = array_map(static function (array $row): int {
    return (int) $row['log_id'];
}, $firstDisplay);
$secondIds = array_map(static function (array $row): int {
    return (int) $row['log_id'];
}, $secondDisplay);

if ($firstIds !== $secondIds) {
    fwrite(STDERR, "FAIL: activity order changed between database reloads.\n");
    exit(1);
}
if ($firstDisplay && (int) $firstLoad->peek()['log_id'] !== (int) $firstDisplay[0]['log_id']) {
    fwrite(STDERR, "FAIL: newest activity is not the top of the Stack.\n");
    exit(1);
}

echo 'PASS: activity history reconstructs in the same LIFO order after reload.' . PHP_EOL;
echo 'PASS: newest log is the Stack top.' . PHP_EOL;
