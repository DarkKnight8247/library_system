<?php
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

class LendingModel
{
    /** Rebuild the live pending-request queue from its persistent database records. */
    public static function pendingBorrowQueue(): Queue
    {
        $st = db()->query(
            "SELECT br.request_id, br.member_id, br.book_id, br.requested_at, br.status,
                    u.full_name, b.title AS book_title
               FROM borrow_requests br
               JOIN members m ON m.member_id = br.member_id
               JOIN users u ON u.user_id = m.user_id
               JOIN books b ON b.book_id = br.book_id
              WHERE br.status = 'pending'
              ORDER BY br.requested_at, br.request_id"
        );
        $queue = new Queue();
        foreach ($st->fetchAll() as $request) {
            $queue->enqueue($request);
        }
        return $queue;
    }

    /** Lock pending queue rows in FIFO order and require the given request to be the head. */
    private static function dequeuePendingHead(PDO $pdo, int $requestId): void
    {
        $st = $pdo->query(
            "SELECT request_id FROM borrow_requests
              WHERE status = 'pending'
              ORDER BY requested_at, request_id
              FOR UPDATE"
        );
        $queue = new Queue();
        foreach ($st->fetchAll() as $row) {
            $queue->enqueue((int) $row['request_id']);
        }

        self::assertNextRequestIsHead($queue, $requestId);
        if ($queue->dequeue() !== $requestId) {
            throw new RuntimeException('Queue processing failed to remove its head request.');
        }
    }

    public static function assertNextRequestIsHead(Queue $queue, int $requestId): void
    {
        $next = $queue->peek();
        if ($next === null) {
            throw new InvalidArgumentException('There are no pending requests in the queue.');
        }
        if ((int) $next !== $requestId) {
            throw new InvalidArgumentException('Process requests in FIFO order. The next request is #' . $next . '.');
        }
    }

    public static function memberStatus(int $memberId): array
    {
        $st = db()->prepare(
            "SELECT m.*, u.status AS account_status, u.full_name,
              (SELECT COUNT(*) FROM transactions WHERE member_id=? AND status='borrowed') AS open_loans,
              (SELECT COUNT(*) FROM transactions WHERE member_id=? AND status='borrowed' AND due_date<CURDATE()) AS overdue
             FROM members m JOIN users u ON u.user_id=m.user_id WHERE m.member_id=?"
        );
        $st->execute([$memberId, $memberId, $memberId]);
        return $st->fetch() ?: [];
    }

    public static function requestBorrow(int $memberId, int $bookId): array
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $m = $pdo->prepare("SELECT m.*, u.status FROM members m JOIN users u ON u.user_id=m.user_id WHERE m.member_id=? FOR UPDATE");
            $m->execute([$memberId]); $member = $m->fetch();
            $b = $pdo->prepare('SELECT * FROM books WHERE book_id=? FOR UPDATE');
            $b->execute([$bookId]); $book = $b->fetch();
            if (!$member || $member['status'] !== 'active' || $member['membership_status'] !== 'active') {
                throw new InvalidArgumentException('Your account is not active.');
            }
            if (!$book) { throw new InvalidArgumentException('That book no longer exists.'); }
            if ((int) $book['available_copies'] < 1) { throw new InvalidArgumentException('This book has no available copies. You can place a reservation instead.'); }

            $pending = $pdo->prepare("SELECT 1 FROM borrow_requests WHERE member_id=? AND book_id=? AND status='pending'");
            $pending->execute([$memberId, $bookId]);
            if ($pending->fetchColumn()) { throw new InvalidArgumentException('You already have a pending request for this book.'); }
            $open = $pdo->prepare("SELECT 1 FROM transactions WHERE member_id=? AND book_id=? AND status='borrowed'");
            $open->execute([$memberId, $bookId]);
            if ($open->fetchColumn()) { throw new InvalidArgumentException('You already have a copy of this book on loan.'); }
            $count = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE member_id=? AND status='borrowed'");
            $count->execute([$memberId]);
            if ((int) $count->fetchColumn() >= (int) $member['max_loans']) { throw new InvalidArgumentException('You have reached your maximum borrowing limit.'); }

            $queue = self::pendingBorrowQueue();
            $queuePosition = $queue->count() + 1;
            $ins = $pdo->prepare('INSERT INTO borrow_requests (member_id, book_id, status) VALUES (?, ?, \'pending\')');
            try {
                $ins->execute([$memberId, $bookId]);
            } catch (PDOException $ex) {
                if ((int) ($ex->errorInfo[1] ?? 0) === 1062) {
                    throw new InvalidArgumentException('You already have a pending request for this book.');
                }
                throw $ex;
            }
            $requestId = (int) $pdo->lastInsertId();
            $queue->enqueue([
                'request_id' => $requestId,
                'member_id' => $memberId,
                'book_id' => $bookId,
                'requested_at' => date('Y-m-d H:i:s'),
                'status' => 'pending',
            ]);
            log_activity((int) $member['user_id'], 'request_borrow', 'Requested to borrow book #' . $bookId . ' "' . $book['title'] . '"', 'borrow_request', $requestId);
            $pdo->commit();
            return ['ok' => true, 'request_id' => $requestId, 'queue_position' => $queuePosition];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function cancelRequest(int $memberId, int $requestId): void
    {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT br.*, b.title FROM borrow_requests br JOIN books b ON b.book_id=br.book_id WHERE br.request_id=? AND br.member_id=? FOR UPDATE");
            $st->execute([$requestId, $memberId]); $r = $st->fetch();
            if (!$r) { throw new InvalidArgumentException('Request not found.'); }
            if ($r['status'] !== 'pending') { throw new InvalidArgumentException('Only pending requests can be cancelled.'); }
            $pdo->prepare("UPDATE borrow_requests SET status='cancelled', processed_at=NOW(), remarks='Cancelled by member' WHERE request_id=?")
                ->execute([$requestId]);
            log_activity((int) ($_SESSION['user_id'] ?? 0), 'cancel_request', 'Cancelled borrow request #' . $requestId . ' for "' . $r['title'] . '"', 'borrow_request', $requestId);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function approveRequest(int $requestId, int $adminId, ?string $remarks = null): void
    {
        $pdo = db(); $pdo->beginTransaction();
        try {
            self::dequeuePendingHead($pdo, $requestId);
            $st = $pdo->prepare("SELECT br.*, b.title, b.available_copies, m.max_loans, u.status AS account_status, m.membership_status
                FROM borrow_requests br
                JOIN books b ON b.book_id=br.book_id
                JOIN members m ON m.member_id=br.member_id
                JOIN users u ON u.user_id=m.user_id
                WHERE br.request_id=? FOR UPDATE");
            $st->execute([$requestId]); $r = $st->fetch();
            if (!$r) { throw new InvalidArgumentException('Borrow request not found.'); }
            if ($r['status'] !== 'pending') { throw new InvalidArgumentException('This request is no longer pending.'); }
            if ($r['account_status'] !== 'active' || $r['membership_status'] !== 'active') { throw new InvalidArgumentException('This member account is inactive.'); }
            if ((int) $r['available_copies'] < 1) { throw new InvalidArgumentException('No copies are available.'); }

            $count = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE member_id=? AND status='borrowed'");
            $count->execute([(int) $r['member_id']]);
            if ((int) $count->fetchColumn() >= (int) $r['max_loans']) { throw new InvalidArgumentException('Member has reached the loan limit.'); }
            $open = $pdo->prepare("SELECT 1 FROM transactions WHERE member_id=? AND book_id=? AND status='borrowed'");
            $open->execute([(int) $r['member_id'], (int) $r['book_id']]);
            if ($open->fetchColumn()) { throw new InvalidArgumentException('Member already has this book on loan.'); }

            $pdo->prepare("UPDATE borrow_requests SET status='approved', processed_at=NOW(), processed_by=?, remarks=? WHERE request_id=?")
                ->execute([$adminId, $remarks ?: 'Approved and issued.', $requestId]);
            $pdo->prepare('UPDATE books SET available_copies=available_copies-1 WHERE book_id=?')
                ->execute([(int) $r['book_id']]);
            $pdo->prepare(
                "INSERT INTO transactions (member_id,book_id,request_id,issued_by,borrow_date,due_date,status)
                 VALUES (?,?,?, ?,CURDATE(),DATE_ADD(CURDATE(),INTERVAL ? DAY),'borrowed')"
            )->execute([(int) $r['member_id'], (int) $r['book_id'], $requestId, $adminId, LOAN_DAYS]);
            $txId = (int) $pdo->lastInsertId();
            log_activity($adminId, 'approve_request', 'Approved borrow request #' . $requestId . ' for "' . $r['title'] . '"', 'borrow_request', $requestId);
            log_activity($adminId, 'issue_book', 'Issued transaction #' . $txId . ' for "' . $r['title'] . '"', 'transaction', $txId);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function rejectRequest(int $requestId, int $adminId, ?string $remarks = null): void
    {
        $pdo = db(); $pdo->beginTransaction();
        try {
            self::dequeuePendingHead($pdo, $requestId);
            $st = $pdo->prepare("SELECT br.*, b.title FROM borrow_requests br JOIN books b ON b.book_id=br.book_id WHERE br.request_id=? FOR UPDATE");
            $st->execute([$requestId]); $r = $st->fetch();
            if (!$r) { throw new InvalidArgumentException('Borrow request not found.'); }
            if ($r['status'] !== 'pending') { throw new InvalidArgumentException('This request is no longer pending.'); }
            $pdo->prepare("UPDATE borrow_requests SET status='rejected', processed_at=NOW(), processed_by=?, remarks=? WHERE request_id=?")
                ->execute([$adminId, $remarks ?: 'Rejected by librarian.', $requestId]);
            log_activity($adminId, 'reject_request', 'Rejected borrow request #' . $requestId . ' for "' . $r['title'] . '"', 'borrow_request', $requestId);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function returnBook(int $transactionId, int $adminId, ?string $returnDate = null): void
    {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT t.*, b.title, b.available_copies, b.total_copies
                FROM transactions t JOIN books b ON b.book_id=t.book_id
                WHERE t.transaction_id=? FOR UPDATE");
            $st->execute([$transactionId]); $t = $st->fetch();
            if (!$t) { throw new InvalidArgumentException('Transaction not found.'); }
            if ($t['status'] !== 'borrowed') { throw new InvalidArgumentException('This transaction has already been closed or voided.'); }

            $date = $returnDate ?: date('Y-m-d');
            if (!is_valid_iso_date($date)
                || $date < $t['borrow_date'] || $date > date('Y-m-d')) {
                throw new InvalidArgumentException('Return date must be on or after the borrow date and not in the future.');
            }
            $overdue = max(0, (int) floor((strtotime($date) - strtotime($t['due_date'])) / 86400));
            $fine = $overdue * (float) FINE_PER_DAY;
            $pdo->prepare("UPDATE transactions SET status='returned', return_date=?, fine_amount=? WHERE transaction_id=?")
                ->execute([$date, $fine, $transactionId]);

            $nextAvailable = min((int) $t['total_copies'], (int) $t['available_copies'] + 1);
            $pdo->prepare('UPDATE books SET available_copies=? WHERE book_id=?')
                ->execute([$nextAvailable, (int) $t['book_id']]);

            $wait = $pdo->prepare(
                "SELECT reservation_id, member_id FROM reservations
                 WHERE book_id=? AND status='waiting' ORDER BY reserved_at,reservation_id LIMIT 1 FOR UPDATE"
            );
            $wait->execute([(int) $t['book_id']]); $res = $wait->fetch();
            if ($res) {
                $pdo->prepare("UPDATE reservations SET status='ready', notified_at=NOW() WHERE reservation_id=?")
                    ->execute([(int) $res['reservation_id']]);
                $heldAvailable = max(0, $nextAvailable - 1);
                $pdo->prepare('UPDATE books SET available_copies=? WHERE book_id=?')
                    ->execute([$heldAvailable, (int) $t['book_id']]);
                log_activity($adminId, 'return_book', 'Processed return for "' . $t['title'] . '" and held it for reservation #' . $res['reservation_id'], 'transaction', $transactionId);
            } else {
                log_activity($adminId, 'return_book', 'Processed return for "' . $t['title'] . '"', 'transaction', $transactionId);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function reserveBook(int $memberId, int $bookId): void
    {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $b = $pdo->prepare('SELECT * FROM books WHERE book_id=? FOR UPDATE');
            $b->execute([$bookId]); $book = $b->fetch();
            $m = $pdo->prepare("SELECT m.*, u.status, u.user_id FROM members m JOIN users u ON u.user_id=m.user_id WHERE m.member_id=?");
            $m->execute([$memberId]); $member = $m->fetch();
            if (!$book) { throw new InvalidArgumentException('Book not found.'); }
            if (!$member || $member['status'] !== 'active' || $member['membership_status'] !== 'active') { throw new InvalidArgumentException('Your account is not active.'); }
            if ((int) $book['available_copies'] > 0) { throw new InvalidArgumentException('This book is available. Submit a borrowing request instead.'); }
            $dup = $pdo->prepare("SELECT 1 FROM reservations WHERE member_id=? AND book_id=? AND status IN ('waiting','ready')");
            $dup->execute([$memberId, $bookId]);
            if ($dup->fetchColumn()) { throw new InvalidArgumentException('You already have an active reservation for this book.'); }

            $st = $pdo->prepare("INSERT INTO reservations (member_id,book_id,status) VALUES (?,?,'waiting')");
            try {
                $st->execute([$memberId, $bookId]);
            } catch (PDOException $ex) {
                if ((int) ($ex->errorInfo[1] ?? 0) === 1062) {
                    throw new InvalidArgumentException('You already have an active reservation for this book.');
                }
                throw $ex;
            }
            $reservationId = (int) $pdo->lastInsertId();
            log_activity((int) $member['user_id'], 'reserve_book', 'Reserved book #' . $bookId . ' "' . $book['title'] . '"', 'reservation', $reservationId);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function cancelReservation(int $memberId, int $reservationId): void
    {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT r.*, b.title FROM reservations r JOIN books b ON b.book_id=r.book_id WHERE r.reservation_id=? AND r.member_id=? FOR UPDATE");
            $st->execute([$reservationId, $memberId]); $r = $st->fetch();
            if (!$r) { throw new InvalidArgumentException('Reservation not found.'); }
            if (!in_array($r['status'], ['waiting','ready'], true)) { throw new InvalidArgumentException('This reservation can no longer be cancelled.'); }
            $pdo->prepare("UPDATE reservations SET status='cancelled' WHERE reservation_id=?")->execute([$reservationId]);
            if ($r['status'] === 'ready') {
                $pdo->prepare('UPDATE books SET available_copies=LEAST(total_copies, available_copies+1) WHERE book_id=?')->execute([(int) $r['book_id']]);
            }
            log_activity((int) ($_SESSION['user_id'] ?? 0), 'cancel_reservation', 'Cancelled reservation #' . $reservationId . ' for "' . $r['title'] . '"', 'reservation', $reservationId);
            $pdo->commit();
            self::processWaiting((int) $r['book_id'], (int) ($_SESSION['user_id'] ?? 0));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function processWaiting(int $bookId, int $adminId): void
    {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $b = $pdo->prepare('SELECT * FROM books WHERE book_id=? FOR UPDATE');
            $b->execute([$bookId]); $book = $b->fetch();
            if (!$book || (int) $book['available_copies'] < 1) { $pdo->commit(); return; }
            $wait = $pdo->prepare("SELECT reservation_id FROM reservations WHERE book_id=? AND status='waiting' ORDER BY reserved_at,reservation_id LIMIT 1 FOR UPDATE");
            $wait->execute([$bookId]); $res = $wait->fetch();
            if (!$res) { $pdo->commit(); return; }
            $pdo->prepare("UPDATE reservations SET status='ready', notified_at=NOW() WHERE reservation_id=?")->execute([(int) $res['reservation_id']]);
            $pdo->prepare('UPDATE books SET available_copies=available_copies-1 WHERE book_id=?')->execute([$bookId]);
            log_activity($adminId, 'reserve_book', 'Marked reservation #' . $res['reservation_id'] . ' ready for pickup', 'reservation', (int) $res['reservation_id']);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function fulfillReservation(int $reservationId, int $adminId): void
    {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT r.*, b.title, m.max_loans, u.status AS account_status, m.membership_status
                FROM reservations r
                JOIN books b ON b.book_id=r.book_id
                JOIN members m ON m.member_id=r.member_id
                JOIN users u ON u.user_id=m.user_id
                WHERE r.reservation_id=? FOR UPDATE");
            $st->execute([$reservationId]); $r = $st->fetch();
            if (!$r) { throw new InvalidArgumentException('Reservation not found.'); }
            if ($r['status'] !== 'ready') { throw new InvalidArgumentException('Only ready reservations can be fulfilled.'); }
            if ($r['account_status'] !== 'active' || $r['membership_status'] !== 'active') { throw new InvalidArgumentException('This member account is inactive.'); }
            $count = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE member_id=? AND status='borrowed'");
            $count->execute([(int) $r['member_id']]);
            if ((int) $count->fetchColumn() >= (int) $r['max_loans']) { throw new InvalidArgumentException('This member has reached the loan limit.'); }
            $open = $pdo->prepare("SELECT 1 FROM transactions WHERE member_id=? AND book_id=? AND status='borrowed'");
            $open->execute([(int) $r['member_id'], (int) $r['book_id']]);
            if ($open->fetchColumn()) { throw new InvalidArgumentException('This member already has this book on loan.'); }
            $pdo->prepare("UPDATE reservations SET status='fulfilled' WHERE reservation_id=?")->execute([$reservationId]);
            $pdo->prepare(
                "INSERT INTO transactions (member_id,book_id,request_id,issued_by,borrow_date,due_date,status)
                 VALUES (?, ?, NULL, ?, CURDATE(), DATE_ADD(CURDATE(),INTERVAL ? DAY), 'borrowed')"
            )->execute([(int) $r['member_id'], (int) $r['book_id'], $adminId, LOAN_DAYS]);
            $txId = (int) $pdo->lastInsertId();
            log_activity($adminId, 'issue_book', 'Fulfilled reservation #' . $reservationId . ' as transaction #' . $txId, 'transaction', $txId);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }
}
