<?php
require_once __DIR__ . '/../includes/init.php';

function expectUndoTest(bool $condition, string $test): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $test);
    }
    echo 'PASS: ' . $test . PHP_EOL;
}

$pdo = db();
$adminId = (int) $pdo->query("SELECT user_id FROM users WHERE role='admin' AND status='active' ORDER BY user_id LIMIT 1")->fetchColumn();
$categoryId = (int) $pdo->query('SELECT category_id FROM categories ORDER BY category_id LIMIT 1')->fetchColumn();
$memberId = (int) $pdo->query('SELECT member_id FROM members ORDER BY member_id LIMIT 1')->fetchColumn();
if (!$adminId || !$categoryId || !$memberId) {
    fwrite(STDERR, "Database test requires one active admin, category, and member.\n");
    exit(1);
}

$testCategories = [];
$testBooks = [];
$testTransactions = [];
$testOriginalLogs = [];
$testUndoLogs = [];
$failure = null;

$findLogId = static function (string $action, string $entityType, int $entityId) use ($pdo): int {
    $st = $pdo->prepare(
        'SELECT log_id FROM activity_logs WHERE action_type=? AND entity_type=? AND entity_id=? ORDER BY log_id DESC LIMIT 1'
    );
    $st->execute([$action, $entityType, $entityId]);
    return (int) $st->fetchColumn();
};

$createBook = static function (string $title, int $bookCategoryId) use ($adminId): int {
    do {
        $isbn = '979' . str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
    } while (BookModel::isbnTaken($isbn));

    return BookModel::create([
        'book_id' => '',
        'isbn' => $isbn,
        'title' => $title,
        'author' => 'Stack Undo Integration Test',
        'publisher' => '',
        'year_published' => (int) date('Y'),
        'category_id' => $bookCategoryId,
        'total_copies' => '1',
        'available_copies' => '1',
        'shelf_location' => 'TEST',
        'description' => '',
    ], $adminId);
};

try {
    $safeCategoryName = 'Stack Test ' . bin2hex(random_bytes(5));
    $safeCategoryId = CategoryModel::create(['name' => $safeCategoryName, 'description' => null], $adminId);
    $testCategories[] = $safeCategoryId;
    $safeCategoryLogId = $findLogId('add_category', 'category', $safeCategoryId);
    $testOriginalLogs[] = $safeCategoryLogId;
    ActivityModel::undoLatest($adminId, $safeCategoryLogId);
    expectUndoTest(CategoryModel::find($safeCategoryId) === null, 'undo removes a newly added empty category');
    $st = $pdo->prepare('SELECT is_undone FROM activity_logs WHERE log_id=?');
    $st->execute([$safeCategoryLogId]);
    expectUndoTest((int) $st->fetchColumn() === 1, 'undo marks the original category action as undone');
    $undoLogId = $findLogId('undo_action', 'activity_log', $safeCategoryLogId);
    if ($undoLogId) { $testUndoLogs[] = $undoLogId; }

    $repeatBlocked = false;
    try {
        ActivityModel::undoLatest($adminId, $safeCategoryLogId);
    } catch (InvalidArgumentException $ex) {
        $repeatBlocked = true;
    }
    expectUndoTest($repeatBlocked, 'an already-undone action cannot be undone again');

    $safeBookTitle = 'Stack Undo Test ' . bin2hex(random_bytes(5));
    $safeBookId = $createBook($safeBookTitle, $categoryId);
    $testBooks[] = $safeBookId;
    $safeBookLogId = $findLogId('add_book', 'book', $safeBookId);
    $testOriginalLogs[] = $safeBookLogId;
    ActivityModel::undoLatest($adminId, $safeBookLogId);
    expectUndoTest(BookModel::find($safeBookId) === null, 'undo removes a newly added book with no dependent records');
    $undoLogId = $findLogId('undo_action', 'activity_log', $safeBookLogId);
    if ($undoLogId) { $testUndoLogs[] = $undoLogId; }

    $unsafeBookTitle = 'Stack Unsafe Test ' . bin2hex(random_bytes(5));
    $unsafeBookId = $createBook($unsafeBookTitle, $categoryId);
    $testBooks[] = $unsafeBookId;
    $unsafeBookLogId = $findLogId('add_book', 'book', $unsafeBookId);
    $testOriginalLogs[] = $unsafeBookLogId;
    $transaction = $pdo->prepare(
        "INSERT INTO transactions
            (member_id, book_id, issued_by, borrow_date, due_date, return_date, fine_amount, status)
         VALUES (?, ?, ?, CURDATE(), CURDATE(), CURDATE(), 0, 'returned')"
    );
    $transaction->execute([$memberId, $unsafeBookId, $adminId]);
    $testTransactions[] = (int) $pdo->lastInsertId();

    $unsafeBlocked = false;
    try {
        ActivityModel::undoLatest($adminId, $unsafeBookLogId);
    } catch (InvalidArgumentException $ex) {
        $unsafeBlocked = strpos($ex->getMessage(), 'loan record(s)') !== false
            && strpos($ex->getMessage(), 'No data was changed') !== false;
    }
    expectUndoTest($unsafeBlocked, 'undo refuses a book with transaction history');
    expectUndoTest(BookModel::find($unsafeBookId) !== null, 'unsafe undo leaves the book unchanged');
    $st = $pdo->prepare('SELECT is_undone FROM activity_logs WHERE log_id=?');
    $st->execute([$unsafeBookLogId]);
    expectUndoTest((int) $st->fetchColumn() === 0, 'unsafe undo leaves the original log eligible');
} catch (Throwable $ex) {
    $failure = $ex;
} finally {
    try {
        $pdo->beginTransaction();
        foreach ($testTransactions as $id) {
            $pdo->prepare('DELETE FROM transactions WHERE transaction_id=?')->execute([$id]);
        }
        foreach ($testBooks as $id) {
            $pdo->prepare('DELETE FROM books WHERE book_id=?')->execute([$id]);
        }
        foreach ($testCategories as $id) {
            $pdo->prepare('DELETE FROM categories WHERE category_id=?')->execute([$id]);
        }
        foreach (array_merge($testUndoLogs, $testOriginalLogs) as $id) {
            if ($id > 0) {
                $pdo->prepare('DELETE FROM activity_logs WHERE log_id=?')->execute([$id]);
            }
        }
        $pdo->commit();
    } catch (Throwable $cleanupError) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        if ($failure === null) { $failure = $cleanupError; }
    }
}

if ($failure !== null) {
    fwrite(STDERR, $failure->getMessage() . PHP_EOL);
    exit(1);
}
echo 'Undo database checks complete; temporary records were cleaned up.' . PHP_EOL;
