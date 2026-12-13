<?php
/**
 * src/models/CategoryModel.php
 * All database access for book categories. Every query is a prepared statement.
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

class CategoryModel
{
    /** All categories in category_id order, each with its number of books. */
    public static function allWithCounts(): array
    {
        return db()->query(
            'SELECT c.category_id, c.name, c.description, c.created_at, COUNT(b.book_id) AS book_count
               FROM categories c
          LEFT JOIN books b ON b.category_id = c.category_id
           GROUP BY c.category_id, c.name, c.description, c.created_at
           ORDER BY c.category_id'
        )->fetchAll();
    }

    /** Plain id + name list (for drop-downs). */
    public static function options(): array
    {
        return db()->query('SELECT category_id, name FROM categories ORDER BY name')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM categories WHERE category_id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function exists(int $id): bool
    {
        return self::find($id) !== null;
    }

    /** The column uses a case-insensitive collation, so "history" and "History" count as the same name. */
    public static function nameTaken(string $name, ?int $exceptId = null): bool
    {
        $st = db()->prepare('SELECT 1 FROM categories WHERE name = ? AND category_id <> ? LIMIT 1');
        $st->execute([$name, $exceptId ?? 0]);
        return (bool) $st->fetchColumn();
    }

    public static function bookCount(int $id): int
    {
        $st = db()->prepare('SELECT COUNT(*) FROM books WHERE category_id = ?');
        $st->execute([$id]);
        return (int) $st->fetchColumn();
    }

    public static function create(array $d, int $adminId): int
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
            $st->execute([$d['name'], $d['description'] !== '' ? $d['description'] : null]);
            $id = (int) $pdo->lastInsertId();
            log_activity($adminId, 'add_category', 'Added category "' . $d['name'] . '"', 'category', $id, true);
            $pdo->commit();
            return $id;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function update(int $id, array $d, int $adminId): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE category_id = ?');
            $st->execute([$d['name'], $d['description'] !== '' ? $d['description'] : null, $id]);
            log_activity($adminId, 'edit_category', 'Updated category "' . $d['name'] . '"', 'category', $id);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    /** Delete only an empty category. Returns null on success, or an error message. */
    public static function delete(int $id, int $adminId): ?string
    {
        $cat = self::find($id);
        if (!$cat) {
            return 'That category no longer exists.';
        }
        $n = self::bookCount($id);
        if ($n > 0) {
            return 'Cannot delete "' . $cat['name'] . '": ' . $n . ' book(s) still use it. '
                 . 'Move those books to another category first (Books > Edit).';
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('DELETE FROM categories WHERE category_id = ?');
            $st->execute([$id]);
            log_activity($adminId, 'delete_category', 'Deleted category "' . $cat['name'] . '"', 'category', $id);
            $pdo->commit();
            return null;
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            if (($ex->errorInfo[1] ?? 0) === 1451) {
                return 'Cannot delete "' . $cat['name'] . '": books now use it.';
            }
            throw $ex;
        }
    }
}
