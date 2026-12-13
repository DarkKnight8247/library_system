# Library Management System

**ITC 104 – Data Structures and Algorithms**
PHP, MySQL/MariaDB, HTML, CSS, and JavaScript
Final project scope: Steps 1–12, including the six required manually implemented DSA concepts.

## Requirements

- Windows with XAMPP (Apache, PHP 8.x, and MySQL/MariaDB).
- PHP extensions `pdo`, `pdo_mysql`, `session`, and `json`.
- A modern browser.

## XAMPP installation

1. Copy the project folder into `C:\xampp\htdocs\library_system`. Keep the folder name URL-safe and without spaces. If it is installed elsewhere below `htdocs`, check `BASE_URL` detection and set `BASE_URL_OVERRIDE` in `config/config.php` only if needed.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. For a **new, empty installation only**, open phpMyAdmin and import `database/library_management.sql`. The script creates the database and sample tables/data. **It drops the project tables before recreating them and therefore deletes existing project data. Back up first.** Do not re-import this file over a database you need to preserve.
4. For an existing installation, keep the current database and apply only a required migration after backing up. The migration files are under `database/migrations/`; the Step 5 migration adds the book description column and the Step 8 migration adjusts legacy Undo flags.
5. Review the local database settings in `config/config.php` (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS`). Do not commit machine-specific passwords or publish them.
6. Keep `APP_DEBUG` set to `false` for normal use. To use the development-only `setup_check.php`, temporarily set it to `true` on the local machine, open the check page, then restore `false`. Remove `setup_check.php` before any public deployment.
7. Open `http://localhost/library_system/`. The public landing page routes to the member or librarian sign-in page.

### Accounts

The SQL file seeds classroom demonstration accounts with password hashes; this guide intentionally does not publish usernames or passwords. Obtain local demo credentials separately from the project owner. Member self-registration is available at `auth/register.php`; it creates member accounts only. Administrator accounts must be provisioned by an authorized project/database administrator. There is no in-app password reset/change workflow. Replace demonstration credentials before deploying anywhere outside a private classroom environment.

## Main modules

- **Authentication and roles:** separate member and librarian sign-in pages, member registration, CSRF-protected logout, session timeout, and role checks.
- **Catalog administration:** book and category listing, validation, search, add/edit/delete, and dependency checks.
- **Member administration:** member search/status filters, profile changes, account activation/deactivation, and member circulation history.
- **Member portal:** dashboard, catalog/book details, borrowing requests, reservations, profile, loans, and history.
- **Circulation:** request approval/rejection, returns and fines, and reservation waiting/ready/fulfilled statuses.
- **Activity Logs:** recent activity and in-memory linked-list demonstration; safe Undo is limited to eligible added books/categories with no dependent records.
- **DSA Lab:** actual book records are loaded from MySQL and processed by manual PHP implementations.

## DSA implementation map

| Concept | Implementation | System connection |
| --- | --- | --- |
| Queue (FIFO) | `src/dsa/Queue.php` | Pending borrow requests are rebuilt and processed from the head in `admin/queue/index.php` and `src/models/LendingModel.php`. |
| Stack (LIFO) | `src/dsa/Stack.php` | Activity history and eligible Undo actions are reconstructed from `activity_logs` in `src/models/ActivityModel.php`. |
| Singly linked list | `src/dsa/LinkedList.php` | Activity history nodes are inserted, traversed, searched, and deleted in memory; node deletion does not delete the database row. |
| Binary Search Tree | `src/dsa/BinarySearchTree.php` | The DSA Lab rebuilds a tree from current books using `book_id`, then searches/traverses the tree. |
| Sorting | `src/dsa/SortingAlgorithms.php` | Bubble Sort and Insertion Sort order actual book rows by supported fields. |
| Searching | `src/dsa/SearchingAlgorithms.php` | Linear Search checks actual book rows; Binary Search runs on rows manually sorted ascending by its key. |

The book catalog page's filter is a normal prepared SQL query; the DSA Lab is the manual algorithm demonstration. No PHP built-in sorting or searching function is used for those demonstrations.

## Database

The schema in `database/library_management.sql` contains eight InnoDB tables: `users`, `members`, `categories`, `books`, `borrow_requests`, `transactions`, `reservations`, and `activity_logs`. Foreign keys connect member profiles to users; books to categories; requests, loans, and reservations to members/books; issued/processed records to users; and activity records to users. Unique keys prevent duplicate usernames/emails, ISBNs, student numbers, pending requests, open duplicate loans, and active duplicate reservations. Generated columns support the conditional uniqueness rules.

Book availability is maintained by circulation transactions: available copies equal total copies less open loans and copies held for ready reservations. Database tests and `setup_check.php` validate this invariant. No Step 12 schema changes were made.

## Automated tests

Run commands from the project root in PowerShell. The database-backed tests require Apache/MySQL's database service to be running and valid local settings in `config/config.php`.

```powershell
php tests\queue_test.php
php tests\queue_database_test.php
php tests\stack_test.php
php tests\activity_stack_database_test.php
php tests\activity_undo_database_test.php
php tests\linked_list_test.php
php tests\activity_linked_list_database_test.php
php tests\bst_test.php
php tests\bst_database_test.php
php tests\sorting_searching_test.php
php tests\sorting_searching_database_test.php
```

Database tests use temporary records and roll back or clean up their test data. Review the output and database state after running them. Syntax-check all PHP files with `php -l` and run `git diff --check` for whitespace errors.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| Page redirects incorrectly or CSS/JS is missing | Confirm the project folder is directly under `htdocs`, has no spaces, and `BASE_URL_OVERRIDE` is appropriate. |
| “Unknown database” | Create/import the database for a fresh installation; do not overwrite an existing database without a backup. |
| “Access denied” or database connection fails | Check the local `DB_*` values and confirm MySQL is running. |
| A schema column is missing | Check whether the appropriate migration has been applied; back up before changing an existing database. |
| `setup_check.php` says not found | It is disabled when `APP_DEBUG` is false. Enable it only temporarily on a local development machine. |
| Direct access to source/config/docs/tests is denied | This is intentional; the `.htaccess` rules protect internal project directories. |
| A user cannot enter the other role's portal | Use the correct member or librarian sign-in page; registration cannot create administrator accounts. |

## Known limitations

- There is no in-app password reset/change feature. Seed/demo accounts are for local classroom use and should be rotated before deployment.
- Login attempt throttling is stored in the PHP session, not in a centralized account/IP rate-limit store.
- The repository has unit and database regression tests for DSA/Undo behavior, but not a full automated browser suite for every authentication, CRUD, and circulation workflow. Follow the project documentation checklist for manual acceptance testing.
- The instructor's video duration/participation rubric was not available in the repository or supplied in the task. The presentation script is therefore time-adjustable and should be aligned with the instructor's actual rules before recording.
