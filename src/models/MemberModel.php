<?php
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

class MemberModel
{
    public static function count(array $filters): int
    {
        [$where, $params] = self::where($filters);
        $st = db()->prepare("SELECT COUNT(*) FROM members m JOIN users u ON u.user_id = m.user_id" . $where);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    private static function where(array $f): array
    {
        $where = [];
        $params = [];
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR m.student_no LIKE ?' . (ctype_digit($q) ? ' OR m.member_id = ?' : '') . ')';
            $params[] = $like; $params[] = $like; $params[] = $like;
            if (ctype_digit($q)) { $params[] = (int) $q; }
        }
        $status = (string) ($f['status'] ?? '');
        if (in_array($status, ['active', 'inactive', 'suspended'], true)) {
            if ($status === 'suspended') {
                $where[] = 'm.membership_status = ?'; $params[] = 'suspended';
            } elseif ($status === 'inactive') {
                $where[] = 'u.status = ?'; $params[] = 'inactive';
            } else {
                $where[] = '(u.status = ? AND m.membership_status = ?)';
                $params[] = 'active'; $params[] = 'active';
            }
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public static function search(array $filters, int $page = 1, int $perPage = 15): array
    {
        [$where, $params] = self::where($filters);
        $limit = max(1, $perPage);
        $offset = max(0, ($page - 1) * $limit);
        $st = db()->prepare(
            "SELECT m.member_id, m.user_id, m.student_no, m.course, m.year_level, m.contact_no,
                    m.membership_status, m.max_loans, m.date_registered,
                    u.username, u.email, u.full_name, u.status
               FROM members m JOIN users u ON u.user_id = m.user_id" .
            $where . " ORDER BY m.member_id DESC LIMIT $limit OFFSET $offset"
        );
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function find(int $memberId): ?array
    {
        $st = db()->prepare(
            "SELECT m.*, u.username, u.email, u.full_name, u.status
               FROM members m JOIN users u ON u.user_id = m.user_id
              WHERE m.member_id = ?"
        );
        $st->execute([$memberId]);
        return $st->fetch() ?: null;
    }

    public static function emailTaken(string $email, int $exceptUserId): bool
    {
        $st = db()->prepare('SELECT 1 FROM users WHERE email = ? AND user_id <> ? LIMIT 1');
        $st->execute([$email, $exceptUserId]);
        return (bool) $st->fetchColumn();
    }

    public static function usernameTaken(string $username, int $exceptUserId): bool
    {
        $st = db()->prepare('SELECT 1 FROM users WHERE username = ? AND user_id <> ? LIMIT 1');
        $st->execute([$username, $exceptUserId]);
        return (bool) $st->fetchColumn();
    }

    public static function studentNoTaken(string $studentNo, int $exceptMemberId): bool
    {
        $st = db()->prepare('SELECT 1 FROM members WHERE student_no = ? AND member_id <> ? LIMIT 1');
        $st->execute([$studentNo, $exceptMemberId]);
        return (bool) $st->fetchColumn();
    }

    public static function updateProfile(int $memberId, array $d, int $actorId): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $m = self::find($memberId);
            if (!$m) { throw new InvalidArgumentException('Member not found.'); }
            $st = $pdo->prepare(
                'UPDATE users SET username = ?, email = ?, full_name = ? WHERE user_id = ?'
            );
            $st->execute([$d['username'], $d['email'], $d['full_name'], (int) $m['user_id']]);
            $st = $pdo->prepare(
                'UPDATE members SET student_no = ?, course = ?, year_level = ?, contact_no = ?, max_loans = ? WHERE member_id = ?'
            );
            $st->execute([
                $d['student_no'], $d['course'], (int) $d['year_level'],
                $d['contact_no'] !== '' ? $d['contact_no'] : null, (int) $d['max_loans'], $memberId
            ]);
            log_activity($actorId, 'edit_member', 'Updated member #' . $memberId . ' ' . $d['full_name'], 'member', $memberId);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function setStatus(int $memberId, string $status, int $actorId): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $m = self::find($memberId);
            if (!$m) { throw new InvalidArgumentException('Member not found.'); }
            $status = $status === 'active' ? 'active' : 'inactive';
            $pdo->prepare('UPDATE users SET status = ? WHERE user_id = ?')->execute([$status, (int) $m['user_id']]);
            $pdo->prepare('UPDATE members SET membership_status = ? WHERE member_id = ?')
                ->execute([$status === 'active' ? 'active' : 'suspended', $memberId]);
            log_activity($actorId, 'suspend_member',
                ($status === 'active' ? 'Activated' : 'Deactivated') . ' member #' . $memberId . ' ' . $m['full_name'],
                'member', $memberId);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }

    public static function borrowingInfo(int $memberId): array
    {
        $borrowed = db()->prepare(
            "SELECT t.*, b.title, b.isbn, b.author FROM transactions t JOIN books b ON b.book_id=t.book_id
              WHERE t.member_id=? AND t.status='borrowed' ORDER BY t.due_date"
        ); $borrowed->execute([$memberId]);
        $history = db()->prepare(
            "SELECT t.*, b.title, b.isbn FROM transactions t JOIN books b ON b.book_id=t.book_id
              WHERE t.member_id=? ORDER BY t.borrow_date DESC, t.transaction_id DESC"
        ); $history->execute([$memberId]);
        $requests = db()->prepare(
            "SELECT br.*, b.title FROM borrow_requests br JOIN books b ON b.book_id=br.book_id
              WHERE br.member_id=? ORDER BY br.requested_at DESC"
        ); $requests->execute([$memberId]);
        $reservations = db()->prepare(
            "SELECT r.*, b.title FROM reservations r JOIN books b ON b.book_id=r.book_id
              WHERE r.member_id=? ORDER BY r.reserved_at DESC"
        ); $reservations->execute([$memberId]);
        return [
            'borrowed' => $borrowed->fetchAll(), 'history' => $history->fetchAll(),
            'requests' => $requests->fetchAll(), 'reservations' => $reservations->fetchAll()
        ];
    }

    public static function updateOwnProfile(int $memberId, int $userId, array $d): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET full_name=?, email=? WHERE user_id=?')
                ->execute([$d['full_name'], $d['email'], $userId]);
            $pdo->prepare('UPDATE members SET course=?, year_level=?, contact_no=? WHERE member_id=?')
                ->execute([$d['course'], (int) $d['year_level'], $d['contact_no'] !== '' ? $d['contact_no'] : null, $memberId]);
            log_activity($userId, 'edit_member', 'Member updated their profile', 'member', $memberId);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
    }
}
