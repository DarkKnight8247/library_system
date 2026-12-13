# Group Video Presentation Script

**Project:** Library Management System — ITC 104 Data Structures and Algorithms  
**Suggested draft duration:** 10 minutes. The instructor's official duration and participation rubric were not available in the repository or task materials, and the request to clarify them was cancelled. Treat these timings as provisional; adjust to the official requirement before recording.  
**Speaker labels:** Replace “Presenter 1”, etc. with your group’s actual speakers. No names are assumed. Ensure every group member has a meaningful speaking part if required by the instructor.

## Before recording

- Use a local demo database or a backup copy; do not demonstrate destructive actions on the only copy of project data.
- Sign in with authorized classroom demo accounts, but do not show passwords or database credentials on screen.
- Close phpMyAdmin, terminal history, and configuration files that contain local secrets.
- Test browser zoom, screen recording, audio, and the localhost application before starting.
- Prepare an available book, an unavailable book with a waiting reservation, and an eligible Undo action. Do not invent a state if the demo database does not contain it.
- If a database-changing action is demonstrated, verify and restore the demo data afterwards.

## Run of show

| Time | Speaker | Section |
| --- | --- | --- |
| 0:00–0:45 | Presenter 1 | Introduction and project overview |
| 0:45–1:25 | Presenter 1 | Problem, objectives, intended users |
| 1:25–2:50 | Presenter 2 | Administrator workflow |
| 2:50–3:45 | Presenter 3 | Member workflow and circulation |
| 3:45–4:35 | Presenter 3 | Queue and FIFO |
| 4:35–5:20 | Presenter 4 | Stack, LIFO, and safe Undo |
| 5:20–6:05 | Presenter 4 | Linked List |
| 6:05–6:50 | Presenter 5 | BST and traversals |
| 6:50–7:40 | Presenter 5 | Bubble Sort and Insertion Sort |
| 7:40–8:25 | Presenter 5 | Linear Search and Binary Search |
| 8:25–9:15 | Presenter 2 or 5 | PHP source walkthrough and testing |
| 9:15–10:00 | Presenter 1 | Challenges and conclusion |

If the group has fewer presenters, combine adjacent sections. If it has more, split module walkthroughs and DSA demonstrations while keeping each person’s speaking time consistent with the instructor’s rubric.

## Script and demonstration cues

### 0:00–0:45 — Introduction and overview (Presenter 1)

> “Hello. We are presenting our Library Management System for ITC 104. It is an existing PHP and MySQL application that supports book catalog management, member accounts, borrowing, returns, reservations, and activity history. We also integrated six manually implemented data structures and algorithms into its real workflows.”

**On screen:** Show the application title and the authenticated dashboard. Do not show credentials.

### 0:45–1:25 — Problem, objectives, users (Presenter 1)

> “Libraries need accurate catalog and circulation records. Separate manual records make it harder to find books, prevent duplicate requests, and process waiting requests consistently. Our objectives are to centralize those records, protect member and administrator functions by role, preserve transaction history, and demonstrate data structures using actual library data. The main users are librarians and members.”

**On screen:** Point out the dashboard summaries and role-based navigation.

### 1:25–2:50 — Administrator walkthrough (Presenter 2)

> “The librarian area provides catalog and circulation management. The administrator can search books, manage categories and members, review borrowing requests, record returns, process reservations, and inspect activity logs.”

**On screen, in this order:**

1. Open Books and show the catalog search/filter and book details.
2. Show Members and member detail/history.
3. Open Borrow Requests and the Request Queue.
4. Point out Returns, Reservations, and Transactions pages.
5. Open Activity Logs and point out timestamp, actor, action description, and eligible Undo information.

> “Deletion is restricted when related circulation records depend on the item. Undo is only offered for supported add actions when the affected record has no dependencies.”

### 2:50–3:45 — Member walkthrough (Presenter 3)

> “Members use a separate login and can only view their own profile and circulation information. They can browse/search the catalog, inspect book availability, request an available book, reserve an unavailable book, view request status, and review their loans and history.”

**On screen:** Use an authorized member account to show the dashboard, catalog, book detail, My Loans, My Reservations, My History, and My Profile. Do not use another member’s private records.

### 3:45–4:35 — Queue and FIFO (Presenter 3)

**Source:** `src/dsa/Queue.php`, `src/models/LendingModel.php`, `admin/queue/index.php`.

> “The borrow-request Queue is manually implemented using an indexed array with head and tail positions. A new request is enqueued at the tail. The administrator peeks at the head and can process only that request. FIFO means First In, First Out.”

**Demonstrate with the Queue page or a prepared test sequence:**

```text
Enqueue A, B, C  -> A, B, C
Peek             -> A
Dequeue          -> A
Remaining        -> B, C
```

> “The persistent request records remain in MySQL. The PHP Queue is rebuilt from pending rows, and the transaction rechecks that the selected request is still the head.”

### 4:35–5:20 — Stack, LIFO, and Undo (Presenter 4)

**Source:** `src/dsa/Stack.php`, `src/models/ActivityModel.php`, `admin/logs/index.php`.

> “The Stack stores activity items using a top index. The newest activity is pushed last, so peek returns the newest activity and pop removes the most recently pushed item. That is LIFO: Last In, First Out.”

```text
Push Action A, B, C -> top is C
Peek                 -> C
Pop                  -> C
Remaining            -> B, A
```

> “Activity records are persistent in the database. Undo uses a separate eligible-action Stack and performs only supported, dependency-checked reversals inside a transaction.”

**On screen:** Show the latest log and, if safe on the demo copy, undo an eligible newly added book/category that has no dependent records. Do not claim edits or circulation actions can be undone.

### 5:20–6:05 — Linked List (Presenter 4)

**Source:** `src/dsa/LinkedList.php`, `src/models/ActivityModel.php`, `admin/logs/index.php`.

> “Each Linked List node contains activity data and a reference to the next node. The list has a head reference. We insert records, traverse from the head, search by activity ID, and delete a node by reconnecting references.”

**On screen:** Search for an activity ID; traverse the list; use Delete Node on the in-memory list; refresh and show the original database activity returns.

> “The delete demonstration changes only this page’s in-memory list. It does not delete the activity row from MySQL.”

### 6:05–6:50 — Binary Search Tree (Presenter 5)

**Source:** `src/dsa/BinarySearchTree.php`, `admin/dsa_lab/index.php`.

> “The BST inserts book nodes by comparing Book IDs. Smaller IDs go left and larger IDs go right. Searching follows those comparisons. Inorder visits left-root-right and returns ascending IDs; preorder visits root-left-right; postorder visits left-right-root.”

**On screen:** Search for a known Book ID and a missing ID; show all three traversal sections. If the demo database still contains the tested record, Book ID 7 was “The Hobbit”; otherwise choose an existing ID shown in the catalog.

### 6:50–7:40 — Sorting (Presenter 5)

**Source:** `src/dsa/SortingAlgorithms.php`, `admin/dsa_lab/index.php`.

> “Bubble Sort repeatedly compares neighboring records and swaps out-of-order pairs. Insertion Sort places each record into the already sorted prefix. Both are manually written loops; they can sort actual books by ID, ISBN, title, author, or available copies, ascending or descending.”

**On screen:** Run Bubble Sort by Available Copies descending, then Insertion Sort by Title ascending. Point to the algorithm label and sorted table.

### 7:40–8:25 — Searching (Presenter 5)

**Source:** `src/dsa/SearchingAlgorithms.php`, `src/models/BookModel.php::allForAlgorithms()`.

> “Linear Search compares each record in sequence. Binary Search repeatedly halves an ascending range, so it first requires the records to be sorted by the selected search key. Our page sorts them with the selected manual sort algorithm before calling Binary Search.”

**On screen:** Search a known title/author with Linear Search, then a Book ID or ISBN with Binary Search. Show a missing-value result too.

### 8:25–9:15 — Source code and test evidence (Presenter 2 or 5)

> “The database model loads book rows with prepared statements. The algorithm classes then operate on those PHP arrays. The DSA regression suite covers empty and duplicate data, ordering, search hits and misses, invalid IDs, database-backed book records, and earlier Queue, Stack, Linked List, BST, and Undo behavior.”

> “In our final local run, all 11 existing test scripts passed, PHP syntax checks passed for all project PHP files, and `git diff --check` passed. The local setup checker also reported all checks passed before it was disabled by the safe debug default.”

**On screen:** Show the test output summary, not terminal history or credentials. Do not describe this as a complete automated UI test: the repository does not include one for every registration, CRUD, and circulation form.

### 9:15–10:00 — Challenges and conclusion (Presenter 1)

> “Two issues we fixed were a Linked List form field that shadowed the form action in JavaScript, and a shared search-state variable that could hide BST results when the algorithm search was also used. The state handling is now separate, and refreshing the Linked List page reconstructs it from the database.”

> “The system brings library operations and the six required DSA concepts together: Queue, Stack, Linked List, Binary Search Tree, sorting, and searching. Thank you for watching.”

## Final recording checklist

- Replace all presenter labels with the group’s actual speakers.
- Confirm each group member participates according to the instructor’s official rules.
- Adjust the draft timing to the official time limit; that limit was not supplied with the project files or request.
- Use only authorized accounts and demo data.
- Keep secrets out of the recording.
- Verify demonstrated operations and restore the demo database afterwards.
