<?php
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

class ActivityModel
{
    /** Rebuild the complete activity history, with the newest log at the stack top. */
    public static function historyStack(): Stack
    {
        $st = db()->query(
            "SELECT l.*, COALESCE(u.full_name, 'System') AS actor_name
               FROM activity_logs l
          LEFT JOIN users u ON u.user_id = l.user_id
           ORDER BY l.log_id ASC"
        );
        $stack = new Stack();
        foreach ($st->fetchAll() as $row) {
            $stack->push($row);
        }
        return $stack;
    }

    /** Rebuild activity history as a linked list, newest activity at the head. */
    public static function historyLinkedList(): LinkedList
    {
        $st = db()->query(
            "SELECT l.*, COALESCE(u.full_name, 'System') AS actor_name
               FROM activity_logs l
          LEFT JOIN users u ON u.user_id = l.user_id
           ORDER BY l.log_id ASC"
        );
        $list = new LinkedList();
        foreach ($st->fetchAll() as $row) {
            $list->insertAtBeginning($row);
        }
        return $list;
    }

    /** Rebuild the Undo Stack; newest eligible action is its top. */
    public static function undoStack(): Stack
    {
        $st = db()->query(
            "SELECT l.*, COALESCE(u.full_name, 'System') AS actor_name
               FROM activity_logs l
          LEFT JOIN users u ON u.user_id = l.user_id
              WHERE l.is_undoable = 1 AND l.is_undone = 0
           ORDER BY l.log_id ASC"
        );
        $stack = new Stack();
        foreach ($st->fetchAll() as $row) {
            $stack->push($row);
        }
        return $stack;
    }

    /** Reverse the newest eligible action, if its effects can still be safely removed. */
    public static function undoLatest(int $adminId, int $expectedLogId): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->query(
                "SELECT * FROM activity_logs
                  WHERE is_undoable = 1 AND is_undone = 0
                  ORDER BY log_id ASC
                  FOR UPDATE"
            );
            $stack = new Stack();
            foreach ($st->fetchAll() as $row) {
                $stack->push($row);
            }

            $top = $stack->peek();
            if ($top === null) {
                throw new InvalidArgumentException('There are no actions currently eligible for undo.');
            }
            if ((int) $top['log_id'] !== $expectedLogId) {
                throw new InvalidArgumentException(
                    'Undo follows LIFO order. The newest eligible action is #' . (int) $top['log_id'] . '.'
                );
            }

            $description = self::reverseSupportedAction($pdo, $top);
            $popped = $stack->pop();
            if (!$popped || (int) $popped['log_id'] !== $expectedLogId) {
                throw new RuntimeException('Undo Stack failed to pop its top activity.');
            }

            $update = $pdo->prepare(
                'UPDATE activity_logs SET is_undone = 1
                  WHERE log_id = ? AND is_undoable = 1 AND is_undone = 0'
            );
            $update->execute([$expectedLogId]);
            if ($update->rowCount() !== 1) {
                throw new InvalidArgumentException('This action was already undone or is no longer eligible.');
            }

            log_activity($adminId, 'undo_action', 'Undid ' . $description, 'activity_log', $expectedLogId);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    private static function reverseSupportedAction(PDO $pdo, array $log): string
    {
        $entityId = (int) ($log['entity_id'] ?? 0);

        if ($log['action_type'] === 'add_book' && $log['entity_type'] === 'book' && $entityId > 0) {
            $st = $pdo->prepare('SELECT title FROM books WHERE book_id = ? FOR UPDATE');
            $st->execute([$entityId]);
            $book = $st->fetch();
            if (!$book) {
                throw new InvalidArgumentException('Cannot undo this action: the added book no longer exists.');
            }

            $dependencies = BookModel::dependencyCounts($entityId);
            $total = $dependencies['requests'] + $dependencies['loans'] + $dependencies['reservations'];
            if ($total > 0) {
                throw new InvalidArgumentException(
                    'Cannot undo adding "' . $book['title'] . '": it has ' .
                    $dependencies['requests'] . ' request(s), ' . $dependencies['loans'] .
                    ' loan record(s), and ' . $dependencies['reservations'] .
                    ' reservation(s). No data was changed.'
                );
            }

            try {
                $pdo->prepare('DELETE FROM books WHERE book_id = ?')->execute([$entityId]);
            } catch (PDOException $ex) {
                if ((int) ($ex->errorInfo[1] ?? 0) === 1451) {
                    throw new InvalidArgumentException(
                        'Cannot undo adding this book: another record now depends on it. No data was changed.'
                    );
                }
                throw $ex;
            }
            return 'adding book "' . $book['title'] . '"';
        }

        if ($log['action_type'] === 'add_category' && $log['entity_type'] === 'category' && $entityId > 0) {
            $st = $pdo->prepare('SELECT name FROM categories WHERE category_id = ? FOR UPDATE');
            $st->execute([$entityId]);
            $category = $st->fetch();
            if (!$category) {
                throw new InvalidArgumentException('Cannot undo this action: the added category no longer exists.');
            }

            $bookCount = CategoryModel::bookCount($entityId);
            if ($bookCount > 0) {
                throw new InvalidArgumentException(
                    'Cannot undo adding category "' . $category['name'] . '": ' . $bookCount .
                    ' book(s) still use it. No data was changed.'
                );
            }

            try {
                $pdo->prepare('DELETE FROM categories WHERE category_id = ?')->execute([$entityId]);
            } catch (PDOException $ex) {
                if ((int) ($ex->errorInfo[1] ?? 0) === 1451) {
                    throw new InvalidArgumentException(
                        'Cannot undo adding this category: a book now depends on it. No data was changed.'
                    );
                }
                throw $ex;
            }
            return 'adding category "' . $category['name'] . '"';
        }

        throw new InvalidArgumentException(
            'Undo is not supported for this action. No data was changed.'
        );
    }
}
