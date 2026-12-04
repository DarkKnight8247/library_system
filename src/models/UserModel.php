<?php
/**
 * src/models/UserModel.php
 * All database access for accounts (users + members). Every query is a prepared statement.
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

class UserModel
{
    /**
     * Find an account by username OR email, together with its member profile (if any).
     * Returns null when nothing matches.
     */
    public static function findForLogin(string $identifier): ?array
    {
        $column = (strpos($identifier, '@') !== false) ? 'u.email' : 'u.username';
        $st = db()->prepare(
            "SELECT u.user_id, u.username, u.email, u.password_hash, u.full_name, u.role, u.status,
                    m.member_id, m.membership_status
               FROM users u
          LEFT JOIN members m ON m.user_id = u.user_id
              WHERE $column = ?
              LIMIT 1"
        );
        $st->execute([$identifier]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public static function usernameExists(string $username): bool
    {
        return self::exists('users', 'username', $username);
    }

    public static function emailExists(string $email): bool
    {
        return self::exists('users', 'email', $email);
    }

    public static function studentNoExists(string $studentNo): bool
    {
        return self::exists('members', 'student_no', $studentNo);
    }

    /** Table and column names come only from the three methods above (never from user input). */
    private static function exists(string $table, string $column, string $value): bool
    {
        $st = db()->prepare("SELECT 1 FROM `$table` WHERE `$column` = ? LIMIT 1");
        $st->execute([$value]);
        return (bool) $st->fetchColumn();
    }

    public static function touchLastLogin(int $userId): void
    {
        $st = db()->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?');
        $st->execute([$userId]);
    }

    public static function updatePasswordHash(int $userId, string $hash): void
    {
        $st = db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
        $st->execute([$hash, $userId]);
    }

    /**
     * Register a new member: one users row + one members row + one activity log row,
     * all in ONE transaction (either everything is saved or nothing is).
     * $d keys: full_name, student_no, email, username, course, year_level, contact_no, password_hash
     * Returns ['user_id' => int, 'member_id' => int].
     */
    public static function createMember(array $d): array
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                "INSERT INTO users (username, email, password_hash, full_name, role, status)
                 VALUES (?, ?, ?, ?, 'member', 'active')"
            );
            $st->execute([$d['username'], $d['email'], $d['password_hash'], $d['full_name']]);
            $userId = (int) $pdo->lastInsertId();

            $st = $pdo->prepare(
                "INSERT INTO members (user_id, student_no, course, year_level, contact_no, membership_status, max_loans)
                 VALUES (?, ?, ?, ?, ?, 'active', ?)"
            );
            $st->execute([
                $userId,
                $d['student_no'],
                $d['course'],
                (int) $d['year_level'],
                $d['contact_no'] !== '' ? $d['contact_no'] : null,
                DEFAULT_MAX_LOANS,
            ]);
            $memberId = (int) $pdo->lastInsertId();

            log_activity($userId, 'add_member',
                'Registered member ' . $d['full_name'] . ' (' . $d['student_no'] . ')', 'member', $memberId);

            $pdo->commit();
            return ['user_id' => $userId, 'member_id' => $memberId];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}
