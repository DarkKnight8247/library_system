<?php
/**
 * src/models/BookModel.php
 * All database access for books. Every query is a prepared statement.
 *
 * NOTE FOR THE DSA STEPS: search() below remains ordinary SQL filtering for the admin screen.
 * Manual sorting/searching demonstrations use the DSA classes with records loaded into PHP.
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

class BookModel
{
    public const PER_PAGE = 15;

    /** Columns shown in the book list. ref_count = records that stop the book from being deleted. */
    private const LIST_SQL =
        "SELECT b.book_id, b.isbn, b.title, b.author, b.publisher, b.year_published,
                b.total_copies, b.available_copies, b.category_id, c.name AS category_name,
                ( (SELECT COUNT(*) FROM borrow_requests br WHERE br.book_id = b.book_id)
                + (SELECT COUNT(*) FROM transactions t     WHERE t.book_id  = b.book_id)
                + (SELECT COUNT(*) FROM reservations r     WHERE r.book_id  = b.book_id) ) AS ref_count
           FROM books b
           JOIN categories c ON c.category_id = b.category_id";

    /** Build the WHERE part from the filters. Returns [sqlFragment, params]. */
    private static function where(array $f): array
    {
        $where  = [];
        $params = [];
        $q      = (string) ($f['q'] ?? '');

        if ($q !== '') {
            $like     = '%' . addcslashes($q, '\\%_') . '%';
            $isbnLike = '%' . addcslashes(str_replace(['-', ' '], '', $q), '\\%_') . '%';
            $isId     = ctype_digit($q);

            switch ($f['by'] ?? 'all') {
                case 'id':
                    if ($isId) { $where[] = 'b.book_id = ?'; $params[] = (int) $q; }
                    else       { $where[] = '1 = 0'; }                    // not a number: nothing can match
                    break;
                case 'title':
                    $where[] = 'b.title LIKE ?';  $params[] = $like;
                    break;
                case 'author':
                    $where[] = 'b.author LIKE ?'; $params[] = $like;
                    break;
                default:                                                   // all: title, author, ISBN or exact Book ID
                    $where[]  = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?' . ($isId ? ' OR b.book_id = ?' : '') . ')';
                    $params[] = $like; $params[] = $like; $params[] = $isbnLike;
                    if ($isId) { $params[] = (int) $q; }
            }
        }

        if (!empty($f['category'])) {
            $where[] = 'b.category_id = ?';
            $params[] = (int) $f['category'];
        }
        if (($f['availability'] ?? '') === 'available') {
            $where[] = 'b.available_copies > 0';
        } elseif (($f['availability'] ?? '') === 'unavailable') {
            $where[] = 'b.available_copies = 0';
        }

        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public static function count(array $filters): int
    {
        [$where, $params] = self::where($filters);
        $st = db()->prepare('SELECT COUNT(*) FROM books b' . $where);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    public static function search(array $filters, int $page, int $perPage = self::PER_PAGE): array
    {
        [$where, $params] = self::where($filters);
        $limit  = max(1, $perPage);
        $offset = max(0, ($page - 1) * $limit);
        $st = db()->prepare(self::LIST_SQL . $where . " ORDER BY b.book_id LIMIT $limit OFFSET $offset");   // ints only
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM books WHERE book_id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Return all books in a stable insertion order for the manual Book ID BST. */
    public static function allForBst(): array
    {
        $st = db()->prepare(
            'SELECT book_id, isbn, title, author, publisher, year_published, category_id,
                    total_copies, available_copies
               FROM books
           ORDER BY title ASC, book_id ASC'
        );
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Return the book fields used by the manual sorting and searching demonstrations. */
    public static function allForAlgorithms(): array
    {
        $st = db()->prepare(
            'SELECT book_id, isbn, title, author, available_copies
               FROM books
           ORDER BY book_id ASC'
        );
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function isbnTaken(string $isbn, ?int $exceptId = null): bool
    {
        $st = db()->prepare('SELECT 1 FROM books WHERE isbn = ? AND book_id <> ? LIMIT 1');
        $st->execute([$isbn, $exceptId ?? 0]);
        return (bool) $st->fetchColumn();
    }

    public static function idTaken(int $id): bool
    {
        $st = db()->prepare('SELECT 1 FROM books WHERE book_id = ? LIMIT 1');
        $st->execute([$id]);
        return (bool) $st->fetchColumn();
    }

    /** Duplicate Book ID / ISBN errors (these need the database, so they are not in validation.php). */
    public static function duplicateErrors(array $clean, ?int $exceptId): array
    {
        $err = [];
        if ($exceptId === null && $clean['book_id'] !== '' && self::idTaken((int) $clean['book_id'])) {
            $err['book_id'] = 'Book ID ' . (int) $clean['book_id'] . ' already exists. Use another number or leave it blank.';
        }
        if (!isset($clean['isbn']) || $clean['isbn'] === '') {
            return $err;
        }
        if (self::isbnTaken($clean['isbn'], $exceptId)) {
            $err['isbn'] = 'This ISBN is already registered to another book.';
        }
        return $err;
    }

    /** Turn a duplicate-key error that slipped past the checks (two admins saving at once) into field errors. */
    public static function duplicateFromException(PDOException $ex): ?array
    {
        if (($ex->errorInfo[1] ?? 0) !== 1062) {
            return null;
        }
        return stripos($ex->getMessage(), 'isbn') !== false
            ? ['isbn' => 'This ISBN is already registered to another book.']
            : ['book_id' => 'That Book ID already exists. Use another number or leave it blank.'];
    }

    /** Copies that are physically out or held: open loans + reservations marked ready. */
    public static function heldCopies(int $id): array
    {
        $st = db()->prepare(
            "SELECT (SELECT COUNT(*) FROM transactions  WHERE book_id = ? AND status = 'borrowed') AS loans,
                    (SELECT COUNT(*) FROM reservations  WHERE book_id = ? AND status = 'ready')    AS ready"
        );
        $st->execute([$id, $id]);
        $r = $st->fetch();
        return ['loans' => (int) $r['loans'], 'ready' => (int) $r['ready'], 'total' => (int) $r['loans'] + (int) $r['ready']];
    }

    /** Records that reference a book. Any of them blocks deletion. */
    public static function dependencyCounts(int $id): array
    {
        $st = db()->prepare(
            'SELECT (SELECT COUNT(*) FROM borrow_requests WHERE book_id = ?) AS requests,
                    (SELECT COUNT(*) FROM transactions    WHERE book_id = ?) AS loans,
                    (SELECT COUNT(*) FROM reservations    WHERE book_id = ?) AS reservations'
        );
        $st->execute([$id, $id, $id]);
        $r = $st->fetch();
        return ['requests' => (int) $r['requests'], 'loans' => (int) $r['loans'], 'reservations' => (int) $r['reservations']];
    }

    /** Insert a book (optionally with a chosen Book ID) and log it. Returns the new book_id. */
    public static function create(array $d, int $adminId): int
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $cols = 'isbn, title, author, publisher, year_published, category_id, total_copies, available_copies, shelf_location, description';
            $vals = [
                $d['isbn'], $d['title'], $d['author'],
                $d['publisher'] !== '' ? $d['publisher'] : null,
                (int) $d['year_published'], (int) $d['category_id'],
                (int) $d['total_copies'], (int) $d['available_copies'],
                $d['shelf_location'] !== '' ? $d['shelf_location'] : null,
                $d['description'] !== '' ? $d['description'] : null,
            ];
            if ($d['book_id'] !== '') {
                $cols = 'book_id, ' . $cols;
                array_unshift($vals, (int) $d['book_id']);
            }
            $st = $pdo->prepare('INSERT INTO books (' . $cols . ') VALUES (' . implode(', ', array_fill(0, count($vals), '?')) . ')');
            $st->execute($vals);
            $id = $d['book_id'] !== '' ? (int) $d['book_id'] : (int) $pdo->lastInsertId();

            log_activity($adminId, 'add_book', 'Added book #' . $id . ' "' . $d['title'] . '"', 'book', $id, true);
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
            $st = $pdo->prepare(
                'UPDATE books SET isbn = ?, title = ?, author = ?, publisher = ?, year_published = ?, category_id = ?,
                                  total_copies = ?, available_copies = ?, shelf_location = ?, description = ?
                  WHERE book_id = ?'
            );
            $st->execute([
                $d['isbn'], $d['title'], $d['author'],
                $d['publisher'] !== '' ? $d['publisher'] : null,
                (int) $d['year_published'], (int) $d['category_id'],
                (int) $d['total_copies'], (int) $d['available_copies'],
                $d['shelf_location'] !== '' ? $d['shelf_location'] : null,
                $d['description'] !== '' ? $d['description'] : null,
                $id,
            ]);
            log_activity($adminId, 'edit_book', 'Updated book #' . $id . ' "' . $d['title'] . '"', 'book', $id);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    /**
     * Delete a book only when nothing references it. Returns null on success, or an error message.
     * The foreign keys (ON DELETE RESTRICT) are a second safety net behind this check.
     */
    public static function delete(int $id, int $adminId): ?string
    {
        $book = self::find($id);
        if (!$book) {
            return 'That book no longer exists.';
        }
        $dep = self::dependencyCounts($id);
        if ($dep['requests'] + $dep['loans'] + $dep['reservations'] > 0) {
            $parts = [];
            if ($dep['loans'])        { $parts[] = $dep['loans'] . ' loan record(s)'; }
            if ($dep['requests'])     { $parts[] = $dep['requests'] . ' borrow request(s)'; }
            if ($dep['reservations']) { $parts[] = $dep['reservations'] . ' reservation(s)'; }
            return 'Cannot delete "' . $book['title'] . '": it is used by ' . implode(', ', $parts)
                 . '. Deleting it would break those records.';
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('DELETE FROM books WHERE book_id = ?');
            $st->execute([$id]);
            log_activity($adminId, 'delete_book', 'Deleted book #' . $id . ' "' . $book['title'] . '"', 'book', $id);
            $pdo->commit();
            return null;
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            if (($ex->errorInfo[1] ?? 0) === 1451) {                       // a record appeared at the last moment
                return 'Cannot delete "' . $book['title'] . '": other records now use it.';
            }
            throw $ex;
        }
    }
}
