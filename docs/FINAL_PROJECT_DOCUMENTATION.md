# Library Management System

**ITC 104 – Data Structures and Algorithms Final Project**  
**Technology:** PHP, MySQL/MariaDB, HTML, CSS, JavaScript, and XAMPP

## 1. Introduction and background

Libraries need a consistent way to track books, members, borrowing requests, loans, returns, and reservations. This project provides a browser-based system for those operations and uses the required data structures and algorithms in real library workflows rather than as disconnected examples.

The application is a PHP server-rendered site backed by MySQL/MariaDB. It has separate administrator/librarian and member areas, a shared database model, and a DSA Lab that rebuilds trees and runs manual algorithms using book records loaded from the database.

## 2. Problem statement

Keeping catalog and circulation details in separate manual records makes it difficult to find books, prevent duplicate requests, process requests in order, and maintain accurate loan history. The system centralizes these records, applies role-based access, and demonstrates how data structures can support common library operations.

## 3. Objectives

- Maintain catalog, member, borrowing, return, reservation, and activity records.
- Limit administrator management functions to authenticated administrators.
- Restrict members to their own profile and circulation information.
- Preserve borrowing and activity history instead of deleting records with dependencies.
- Demonstrate six manually implemented data structures/algorithms with real application data.
- Validate inputs and use database constraints/transactions to maintain consistency.

## 4. Intended users

- **Administrator/librarian:** manages books, categories, members, borrowing requests, returns, reservations, activity logs, and the DSA Lab.
- **Member:** browses books, requests available books, reserves unavailable books, manages permitted profile fields, and views personal circulation history.
- **Project maintainer:** configures the local database, provisions administrator accounts, runs tests, and maintains the system.

## 5. Features and modules

### Authentication and roles

Member registration creates member accounts only. Member and administrator sign-in use separate pages. Passwords are stored as hashes, sessions are regenerated after login, session cookies are HttpOnly/SameSite, forms use CSRF tokens, and page access is checked by role. Logout is a CSRF-protected POST.

### Catalog and member management

Administrators can browse, add, edit, and delete books/categories subject to validation and dependency checks. Member administration supports search, status filtering, edits, activation/deactivation, and views of borrowing/reservation records. Members can browse/search the catalog and update permitted profile fields.

### Circulation

Members submit borrowing requests for books with available copies and reserve unavailable books. Administrators process borrow requests in FIFO order, record returns and fines, and process reservations in waiting order. Request, loan, and reservation states are persisted in the database.

### Activity Logs and Undo

Activity is persisted in `activity_logs`. The Logs page rebuilds an in-memory Stack and Linked List from those rows. Undo is intentionally restricted to eligible add-book/add-category actions that have no dependent records; edits and circulation operations are not undoable.

### DSA Lab

The administrator DSA Lab rebuilds the BST from database books on page load. It also exposes sorting/searching selectors and results. The database query loads deterministic source records; the actual demonstrations are performed by the manual PHP algorithm classes.

## 6. Architecture and technologies

- **PHP:** page controllers, validation, authentication, data models, and manual DSA classes.
- **PDO:** shared MySQL/MariaDB connection with exceptions and native prepared statements.
- **MySQL/MariaDB:** InnoDB tables, keys, foreign keys, checks, and transactions.
- **HTML/CSS/JavaScript:** responsive forms, tables, navigation, confirmations, and client-side convenience validation. Server-side validation remains authoritative.
- **XAMPP:** local Apache/PHP/MySQL development environment.

Bootstrap logic is in `includes/init.php`. Reusable code is grouped under `src/helpers`, `src/models`, and `src/dsa`. Administrator pages are under `admin/`; member pages are under `member/`; authentication pages are under `auth/`.

## 7. Database structure and relationships

The schema has eight primary tables:

| Table | Purpose and key relationships |
| --- | --- |
| `users` | Authentication identity, unique username/email, role, status, password hash. |
| `members` | One member profile per user; unique `user_id` and student number. |
| `categories` | Unique book categories. |
| `books` | Catalog records; unique ISBN and category foreign key; `book_id` is the BST key. |
| `borrow_requests` | Request history; foreign keys to member, book, and processor; generated pending flag enforces one pending member/book request. |
| `transactions` | Loan/return history; foreign keys to member, book, request, and issuing user; generated open flag prevents duplicate open loans. |
| `reservations` | Waiting/ready/fulfilled/cancelled/expired records; generated active flag prevents duplicate live reservations. |
| `activity_logs` | Timestamped actor/action history and Undo metadata; actor may be null if the account is removed. |

Important consistency rule: available copies are total copies less open loans and copies held by ready reservations. Foreign keys use restrictive deletion where circulation history must remain. The SQL import file is for a fresh database: it drops and recreates project tables, so back up existing data and use migrations instead when preserving an installation.

## 8. Data structures and algorithms

All six concepts are manually implemented in `src/dsa/`; no PHP SPL collection or built-in sort/search function replaces their core operations.

### 8.1 Queue — FIFO

`src/dsa/Queue.php` stores elements in an indexed array with `head` and `tail` positions. A borrowing request is enqueued at the tail. The next request is obtained with `peek()` and processed by dequeuing only the head. `LendingModel::pendingBorrowQueue()` rebuilds the pending Queue from persistent request rows; the administrator queue uses that Queue for its displayed order and `LendingModel` rechecks the head in a transaction before processing.

```text
enqueue(item):
    items[tail] = item
    tail = tail + 1

dequeue():
    if empty: return null
    item = items[head]
    remove items[head]
    head = head + 1
    return item
```

FIFO means the first request enqueued is the first request approved/rejected. Core enqueue/dequeue/peek operations are O(1); displaying the queue is O(n).

### 8.2 Stack — LIFO

`src/dsa/Stack.php` uses an indexed array and a `top` index. `ActivityModel::historyStack()` pushes database rows from oldest to newest, so the latest activity is the top. The Undo Stack is reconstructed from eligible logs and uses `peek()` to enforce the newest eligible action, then `pop()` after a successful reversal.

```text
push(item): items[top] = item; top = top + 1
pop():      top = top - 1; return items[top]
```

LIFO means the most recently pushed item is removed first. Core stack operations are O(1); display is O(n).

### 8.3 Singly linked list

`src/dsa/LinkedList.php` defines `Node(data, next)` and a `LinkedList` with a `head` reference. Activity records are inserted at the beginning, then displayed by following `next` pointers. Search and deletion compare activity IDs. Deletion affects only that in-memory list; the next page load reconstructs nodes from the unchanged `activity_logs` table.

```text
insertAtBeginning(data):
    node = new Node(data)
    node.next = head
    head = node

search(id):
    current = head
    while current exists:
        if current.data.id == id: return current
        current = current.next
    return null
```

Beginning insertion is O(1); traversal, search, end insertion, and deletion are O(n).

### 8.4 Binary Search Tree

`src/dsa/BinarySearchTree.php` creates `BSTNode` objects with `book`, `left`, and `right` references. Insertion and search compare `book_id`. The DSA Lab uses the class to search and produce inorder, preorder, and postorder traversals.

```text
insert(book):
    if root is empty: root = node(book)
    otherwise compare book.book_id with current.book_id
    move left for smaller IDs, right for larger IDs
    reject duplicate IDs
```

Inorder is left-root-right (ascending IDs); preorder is root-left-right; postorder is left-right-root. Search/insert are O(log n) on a balanced tree and O(n) in the worst case; this implementation is not self-balancing.

### 8.5 Sorting

`src/dsa/SortingAlgorithms.php` implements:

- **Bubble Sort:** compares adjacent records and swaps out-of-order pairs. Early-exits if a pass makes no swaps.
- **Insertion Sort:** moves each current item left into its correct place in the already-sorted prefix.

Both support ascending/descending order by Book ID, ISBN, title, author, and available copies. Numeric fields compare numerically; text fields compare case-insensitively. Both algorithms are O(n²) worst-case; the implementations preserve the order of equal keys.

```text
for each position i after the first:
    current = records[i]
    shift earlier records right while they compare after current
    place current in the open position
```

### 8.6 Searching

`src/dsa/SearchingAlgorithms.php` implements:

- **Linear Search:** compares each book against the requested key until it finds a match or reaches the end (O(n)).
- **Binary Search:** repeatedly halves an ascending-key range (O(log n) search loop). It rejects data that is not ascending by the selected key and returns the first matching duplicate.

The DSA Lab sorts records using the selected manual sort algorithm before invoking Binary Search. The UI also performs an ascending-order precondition check in `binarySearch`; that check is O(n), separate from the O(log n) binary-search loop.

## 9. Representative source locations

- Queue reconstruction and transactional head check: `src/models/LendingModel.php`.
- Activity history and Undo stack reconstruction: `src/models/ActivityModel.php`.
- Linked-list activity integration and in-memory deletion: `admin/logs/index.php`.
- Database-backed BST rebuild, algorithm forms, and results: `admin/dsa_lab/index.php`.
- Prepared book-row access for the algorithms: `src/models/BookModel.php::allForAlgorithms()`.

## 10. Screenshots

No screenshot image files are included in the repository. The administrator dashboard, member portal, Activity Logs, Request Queue, and DSA Lab are available for live capture during the presentation. Do not label mockups or sample data as screenshots of a verified feature.

## 11. Testing procedures and observed results

### Automated tests

The final local regression run executed all 11 scripts under `tests/`: Queue, Queue database, Stack, activity Stack database, Undo database, Linked List, activity Linked List database, BST, BST database, sorting/searching, and sorting/searching database. Each reported pass. Database tests used temporary records and rolled back or cleaned up their test data. No schema changes were made for this final step.

Additional verification:

- `php -l` passed for all PHP files.
- `git diff --check` passed; Git emitted only line-ending normalization warnings.
- Local `setup_check.php` reported all checks passed before it was disabled by the production-safe `APP_DEBUG=false` default. It verified PHP 8.2.12, MariaDB 10.4.32, all eight tables, the book-copy invariant, and the expected directories/assets.
- Anonymous HTTP requests to administrator/member pages redirected to the appropriate sign-in page. Direct requests to protected source/config/docs/tests paths returned 403.
- Authenticated librarian requests to each administrator module returned HTTP 200 without PHP warning/fatal/database-error text. An administrator visiting a member page was redirected to the administrator dashboard with a permission message.
- DSA Lab browser checks found the existing book “The Hobbit” using both Binary and Linear Search and verified descending available-copy output.

### Limits of the test evidence

The repository does not contain a full browser-driven acceptance suite for every registration, authentication, CRUD, loan/return, and reservation form submission. Those workflows should be manually exercised with authorized test accounts before grading. The audit checklist records which paths were verified and which still require manual acceptance testing.

## 12. Challenges and solutions

- An earlier Linked List delete form used a hidden field named `action`, which shadowed the form's `action` property in JavaScript. The form field was renamed and the handler now reads the form attribute, preserving the in-memory-only delete behavior.
- The DSA Lab initially reused a search-state variable between BST and Step 11 algorithms. The states are now separate so both results can appear in the same response.
- Local diagnostics originally ran with debug output enabled by default. The default is now `APP_DEBUG=false`; detailed setup checks are temporarily available only when explicitly enabled locally.
- Existing history and dependent circulation records are preserved; Undo is limited to actions that can be reversed safely.

## 13. Conclusion and remaining issues

The project integrates the required structures and algorithms into catalog/circulation workflows and provides a database-backed application for librarians and members. The manual DSA classes are covered by unit and database regression tests.

Before any non-classroom deployment, rotate seeded demonstration account credentials, protect database credentials, and use HTTPS. There is no in-app password reset/change workflow; login throttling is session-based rather than a centralized account/IP rate limiter. The exact instructor video duration and participation rubric were not available in the repository or task materials, so use the accompanying script as an adjustable draft and conform it to the official rubric before recording.
