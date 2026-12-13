<?php
/**
 * src/models/DashboardModel.php
 * Read-only statistics for the administrator dashboard. Nothing here is hard-coded: every number is a query.
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

class DashboardModel
{
    /**
     * Copy rule used by the whole project: total copies = available + on loan + held for pickup.
     *  total_books       sum of total_copies          (titles = number of book records)
     *  available_books   sum of available_copies
     *  borrowed_books    open loans (transactions.status = 'borrowed'); overdue = open loans past due_date
     *  pending_requests  borrow_requests.status = 'pending'
     *  pending_reservations  reservations.status = 'waiting' (ready_reservations = copy held, waiting for pickup)
     */
    public static function stats(): array
    {
        return db()->query(
            "SELECT
                (SELECT COUNT(*)                          FROM books)                                         AS titles,
                (SELECT COALESCE(SUM(total_copies), 0)     FROM books)                                         AS total_books,
                (SELECT COALESCE(SUM(available_copies), 0) FROM books)                                         AS available_books,
                (SELECT COUNT(*) FROM books WHERE available_copies > 0)                                       AS available_titles,
                (SELECT COUNT(*) FROM transactions WHERE status = 'borrowed')                                 AS borrowed_books,
                (SELECT COUNT(*) FROM transactions WHERE status = 'borrowed' AND due_date < CURDATE())        AS overdue_books,
                (SELECT COUNT(*) FROM members)                                                                AS members,
                (SELECT COUNT(*) FROM members WHERE membership_status = 'active')                             AS active_members,
                (SELECT COUNT(*) FROM borrow_requests WHERE status = 'pending')                               AS pending_requests,
                (SELECT COUNT(*) FROM reservations WHERE status = 'waiting')                                  AS pending_reservations,
                (SELECT COUNT(*) FROM reservations WHERE status = 'ready')                                    AS ready_reservations,
                (SELECT COUNT(*) FROM categories)                                                             AS categories"
        )->fetch();
    }

    /** Newest activity first (the top of the activity-log stack). $limit is cast to int, never user input. */
    public static function recentActivity(int $limit = 10): array
    {
        $limit = max(1, $limit);
        return db()->query(
            "SELECT l.log_id, l.action_type, l.description, l.created_at, u.full_name
               FROM activity_logs l
          LEFT JOIN users u ON u.user_id = l.user_id
           ORDER BY l.log_id DESC
              LIMIT $limit"
        )->fetchAll();
    }
}
