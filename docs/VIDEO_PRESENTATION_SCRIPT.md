# Group Video Presentation Flow & Script (4 Presenters)

**Course:** ITC 104 – Data Structures and Algorithms  
**Project:** Library Management System (PHP, MySQL/MariaDB, HTML, CSS, JavaScript)  
**Target Duration:** **13:30** *(strictly within the official 15-minute maximum limit; leaves a 90-second safety buffer)*  
**Format:** Single MP4 screen recording with clear audio, readable browser/VS Code zoom (110%–125%), and live working system input/output.

---

## 1. Guidelines Compliance Map (100-Point Rubric)

| Official Requirement (ITC 104 Guidelines) | Where Covered in Video | Lead Speaker |
| --- | --- | --- |
| **1. Introduction** (title, all 4 member names & roles, purpose, problem) | `0:00 – 1:15` | Member 1 (all 4 introduce themselves) |
| **2. System Walkthrough** (live Member & Admin features with sample data + validation) | `1:15 – 4:45` | Member 1 & Member 2 |
| **3. Data Structures** — Queue (FIFO: enqueue, dequeue, peek/display) | `4:45 – 6:30` | Member 2 |
| **3. Data Structures** — Stack (LIFO: push, pop, peek + Undo) | `6:30 – 8:10` | Member 3 |
| **3. Data Structures** — Linked List (node connection, insert, traverse, search, delete) | `8:10 – 9:50` | Member 3 |
| **3. Data Structures** — Tree / BST (insert, search, inorder/preorder/postorder) | `9:50 – 11:15` | Member 4 |
| **4. Algorithms** — Sorting (Bubble & Insertion) & Searching (Linear & Binary) | `11:15 – 12:40` | Member 4 |
| **5. Code Explanation** (actual PHP core logic, not just textbook definitions) | Integrated in each DSA segment (`src/dsa/*.php`) | Members 2, 3, & 4 |
| **6. Conclusion** (summary, tests, challenges, closing) | `12:40 – 13:30` | Member 4 (with quick group sign-off) |

---

## 2. Team Role Distribution (Balanced ~3m 20s Each)

Replace `[Member 1–4 Name]` with your actual names before recording. Every member speaks, demonstrates live system operations, and explains their assigned contribution:

- **Member 1 (`[Name]` — UI/UX & Member Portal Lead):** Introduction, problem & objectives, live Member Portal walkthrough (auth, catalog, borrowing/reserving, loans, history, validation).
- **Member 2 (`[Name]` — Circulation, Admin CRUD & Queue Lead):** Live Librarian Dashboard & CRUD (adds a temporary demo book for Member 3's Undo), **Queue (FIFO)** live demo + `src/dsa/Queue.php` code walkthrough.
- **Member 3 (`[Name]` — Activity Logs, Stack & Linked List Lead):** **Stack (LIFO)** & safe Undo live demo + `src/dsa/Stack.php` code walkthrough; **Singly Linked List** live demo (traversal, search, in-memory node deletion) + `src/dsa/LinkedList.php` code walkthrough.
- **Member 4 (`[Name]` — DSA Lab, Tree, Algorithms & QA Lead):** **Binary Search Tree** live demo + `src/dsa/BinarySearchTree.php` code walkthrough; **Sorting & Searching** live demo + `src/dsa/SortingAlgorithms.php` & `src/dsa/SearchingAlgorithms.php` code walkthrough; testing, challenges & conclusion.

---

## 3. Pre-Recording Setup Checklist

1. **Start XAMPP:** Confirm **Apache** and **MySQL** are running.
2. **Fresh demo state:** Make sure there are pending borrow requests in the queue (seeded data has 4 pending requests) and at least one unavailable book (*Harry Potter and the Sorcerer's Stone*, 0 copies) for reservation demo.
3. **Browser & Editor ready:**
   - Open `http://localhost/library_system/auth/login.php` at **110% zoom**.
   - Open VS Code with these 6 files pre-opened in tabs (font size 16–18px so code is clearly readable in the recording):
     1. `src/dsa/Queue.php`
     2. `src/dsa/Stack.php`
     3. `src/dsa/LinkedList.php`
     4. `src/dsa/BinarySearchTree.php`
     5. `src/dsa/SortingAlgorithms.php`
     6. `src/dsa/SearchingAlgorithms.php`
4. **Keep credentials off-screen:** Type passwords quickly or stay logged in on a second browser profile if preferred; do not display `config/config.php` or phpMyAdmin credentials.
5. **Handoff trick:** During Member 2's Admin CRUD demo, add one test book (e.g., ISBN `9780132350884`, title *"Demo Book for Undo"*). That automatically pushes an eligible Undo entry onto the top of the Stack so Member 3 can click **Undo Top Action** live—proving Stack LIFO and keeping the database clean!

---

## 4. Complete Run of Show & Word-for-Word Script

### PART 1 — Introduction & Member Portal Walkthrough (`0:00 – 3:15`)
**Speaker:** Member 1 *(with brief self-introductions from Members 2, 3, and 4)*

#### `0:00 – 1:15` | Introduction, Team Roles & Problem Statement
- **On screen:** Browser open on `http://localhost/library_system/auth/login.php` (showing the Ink & Leaf split login page).
- **Script:**
  > **Member 1:** "Good day, Sir/Ma'am. We are presenting our final project for ITC 104 – Data Structures and Algorithms: the **Library Management System**, built with PHP, MySQL, HTML, CSS, and JavaScript. Before we begin, let's introduce our group and our roles. I'm **[Member 1 Name]**, responsible for the frontend interface and Member Portal."
  > **Member 2:** "I'm **[Member 2 Name]**, responsible for librarian catalog management, circulation workflows, and the Queue implementation."
  > **Member 3:** "I'm **[Member 3 Name]**, responsible for Activity Logs, the Stack Undo feature, and the Singly Linked List implementation."
  > **Member 4:** "And I'm **[Member 4 Name]**, responsible for the Binary Search Tree, manual Sorting and Searching algorithms, and system testing."
  > **Member 1:** "Many school libraries still track books, borrowing requests, and waitlists manually, which leads to misplaced records, duplicate borrowing, and unfair request handling. Our system solves this by centralizing catalog and circulation records in MySQL with role-based access for **Members** and **Librarians**, while integrating all six required data structures and algorithms directly into working library features—not as disconnected examples."

#### `1:15 – 3:15` | Live Member Portal Walkthrough
- **On screen actions (Member 1):**
  1. Show the Member ↔ Librarian sliding role toggle on `auth/login.php`. Briefly show client/server validation (optional: show the Register page link, then log in as `msantos`).
  2. On `member/dashboard.php`: point out the editorial hero banner, reading summary bar, **Explore Categories** carousel, **Curated Favourites** book grid with real covers, and **Loans & Recent Activity**.
  3. Click **Catalog** (`member/catalog.php`): search `"Hobbit"`, click into **The Hobbit** (`member/book.php?id=7`) to show the shared cover transition, ISBN, shelf location, and available copies.
  4. Return to Catalog, click **Request Borrow** on an available book (e.g., *1984*) to show the live confirmation message with its **FIFO queue position**.
  5. Briefly open **My Loans** (`member/my_loans.php`), **Reservations** (`member/my_reservations.php`), and **History** (`member/my_history.php`), then click **Logout** (CSRF-protected POST).
- **Script:**
  > **Member 1:** "Let's start with the Member experience. Our login page separates Member and Librarian portals and protects every form with CSRF tokens, password hashing, and session timeouts. I'll sign in as a student member, Maria Santos.
  > On the Member Dashboard, Maria immediately sees her borrowing overview—available titles, active loans, pending requests, reservations, and any overdue notice—followed by our category carousel and curated book grid with real book covers.
  > Moving to the Catalog, members can filter by category, availability, or search by title, author, or ISBN. Clicking a title opens its full details—ISBN, shelf location, total and available copies. If a copy is available, the member can submit a **Borrow Request**. Let's request one now—notice the system confirms the request ID and its current **FIFO queue position**. If a book has zero available copies, the button automatically changes to **Reserve**, placing the student on the waiting list.
  > Members can also track their active due dates under **My Loans**, cancel pending requests under **Reservations**, and review past transactions under **History**. I'll log out now and hand over to **[Member 2 Name]** for the Librarian portal and Queue implementation."

---

### PART 2 — Librarian Walkthrough & Queue (FIFO) (`3:15 – 6:30`)
**Speaker:** Member 2

#### `3:15 – 4:45` | Live Librarian Dashboard & Catalog CRUD
- **On screen actions (Member 2):**
  1. Switch to the **Librarian** tab (`auth/admin_login.php`) and sign in as `admin`.
  2. Show `admin/dashboard.php`: point out the live KPI cards (Total Books, Available, Borrowed, Members, Pending Borrow Requests, Pending Reservations) and Recent Activities.
  3. Open **Books** (`admin/books/index.php`): show the searchable table with cover thumbnails, Edit, and disabled Delete buttons on books that have active history (dependency protection).
  4. Click **+ Add Book** (`admin/books/add.php`): quickly demonstrate validation (e.g., invalid ISBN or empty title shows error), then add a valid temporary book (e.g., ISBN `9780134685991`, Title `Effective Java Demo`, Author `Joshua Bloch`, Category `Computer Science`, Year `2018`, Total `2`, Available `2`) and click **Add Book**.
  5. Briefly click **Categories**, **Members**, **Return Book**, and **Reservations** in the sidebar to show complete CRUD and circulation coverage.
- **Script:**
  > **Member 2:** "Thank you, **[Member 1 Name]**. I'm now logging in through the Librarian portal.
  > The Librarian Dashboard gives staff a live MySQL-backed snapshot of all 42 titles, active loans, overdue counts, registered members, and pending queues.
  > Under **Books**, librarians can search, filter, add, edit, and delete catalog items. Notice that books with existing loan or reservation history have their Delete button disabled—our backend enforces foreign-key dependency checks so circulation history is never broken.
  > Let's add a new book to demonstrate creation and input validation. Our form validates 10- or 13-digit ISBNs, valid publication years, and copy rules so available copies can never exceed total copies. Once saved, the book appears immediately in the catalog and is logged in Activity Logs—which **[Member 3 Name]** will use shortly for the Undo Stack demo.
  > Librarians can also manage **Categories**, activate or edit **Members**, record **Book Returns** with automatic overdue fine calculation at 5 pesos per day, and process **Reservations**."

#### `4:45 – 6:30` | Queue (FIFO) Live Demo + PHP Code Explanation
- **On screen actions (Member 2):**
  1. Open **Request Queue** (`admin/queue/index.php`). Point out the ordered list (Position 1 `(next)`, Position 2, Position 3, etc.) and the **Next Request** panel.
  2. Click **Process Next: Approve** (or **Reject**) on Position 1 and confirm. Show that Position 1 is dequeued and the former Position 2 automatically becomes the new head (`Position 1 (next)`).
  3. Switch to VS Code and open **`src/dsa/Queue.php`** (lines 1–60) and briefly mention **`src/models/LendingModel.php::pendingBorrowQueue()`**.
- **Script:**
  > **Member 2:** "Now let's demonstrate our first required data structure: the **Queue**, which enforces **FIFO — First In, First Out** order for pending borrow requests.
  > On the **Request Queue** page, all pending requests are ordered from earliest to latest. Notice that the librarian can only process the **head** of the queue—Position 1—shown in the Next Request box. Let's click **Process Next: Approve**. The head request is dequeued, a loan transaction is created, available copies decrease by one, and the second request automatically moves up to Position 1.
  > Switching to our source code in `src/dsa/Queue.php`, we implemented this manually without using PHP's SPL Queue. We maintain an internal `$items` array along with integer `$head` and `$tail` pointers.
  > - `enqueue($item)` inserts at `$this->items[$this->tail]` and increments `$tail` in **O(1)** time.
  > - `peek()` returns `$this->items[$this->head]` without removing it, which tells the UI and backend who is strictly next in line.
  > - `dequeue()` retrieves the element at `$head`, unsets it, increments `$head` in **O(1)** time, and resets the pointers if the queue becomes empty.
  > In `LendingModel::pendingBorrowQueue()`, we rebuild this Queue from pending MySQL rows and re-verify inside a database transaction that the request being processed is still the queue's `peek()` head. I'll now pass to **[Member 3 Name]** for Stack and Linked List."

---

### PART 3 — Stack (LIFO) & Singly Linked List (`6:30 – 9:50`)
**Speaker:** Member 3

#### `6:30 – 8:10` | Stack (LIFO) & Safe Undo Live Demo + PHP Code Explanation
- **On screen actions (Member 3):**
  1. Open **Activity Logs** (`admin/logs/index.php`). Point out the **Undo Stack Preview** card at the top showing the test book Member 2 just added as `Top action #...` (`Undoable · top`).
  2. Click **Undo Top Action** and confirm. Show the green success banner (`The action was undone successfully`), the new `undo_action` log on top, and that the test book's log is now marked `Undone` (and the book is cleanly removed).
  3. Switch to VS Code and open **`src/dsa/Stack.php`** (show `push`, `pop`, `peek`, `$top` index) and briefly mention `ActivityModel::undoStack()`.
- **Script:**
  > **Member 3:** "Thank you, **[Member 2 Name]**. I'll now demonstrate our second and third data structures—**Stack** and **Singly Linked List**—both integrated into the **Activity Logs** module.
  > First, the **Stack** follows **LIFO — Last In, First Out**. Every system event is recorded in `activity_logs`, and eligible newly added books or categories without dependent circulation records are pushed onto our **Undo Stack**.
  > Right here in **Undo Stack Preview**, you can see the top eligible action is the exact book **[Member 2 Name]** just added. Because a stack only pops from the top, Undo processes only this newest eligible action. When I click **Undo Top Action**, the system safely reverses that insert inside a transaction, marks the log as undone, and records the undo event on top of the activity history.
  > Looking at `src/dsa/Stack.php`, we implemented the stack manually using an indexed `$items` array and a `$top` pointer:
  > - `push($item)` places the item at `$this->items[$this->top]` and increments `$top` in **O(1)** time.
  > - `peek()` returns `$this->items[$this->top - 1]` so `ActivityModel` can verify the exact newest eligible log.
  > - `pop()` decrements `$top`, removes the top element, and returns it in **O(1)** time.
  > And `display()` iterates backward from `$top - 1` down to `0` so the newest activity always appears first."

#### `8:10 – 9:50` | Singly Linked List Live Demo + PHP Code Explanation
- **On screen actions (Member 3):**
  1. Scroll down on `admin/logs/index.php` to **Activity History · Linked List Traversal**. Point out the node count badge and the live `HEAD → #... → NULL` chain.
  2. Enter an existing Log ID into **Search linked list by activity ID** and click **Search** to show the `LinkedList::search()` hit message.
  3. Click **Delete node** on one row and confirm. Point out that the row disappears immediately via AJAX, the `HEAD → ... → NULL` chain reconnects around it, and the node count drops by 1.
  4. **Refresh the page (`F5`)** to prove the database record was NOT deleted and the linked list rebuilds from MySQL.
  5. Switch to VS Code and open **`src/dsa/LinkedList.php`** (show `Node` class with `$data` & `$next`, `insertAtBeginning`, `traverse`, `search`, and `delete`).
- **Script:**
  > **Member 3:** "Directly below the Undo Stack is our **Singly Linked List** demonstration. On page load, activity records are read oldest-first and inserted at the beginning of a singly linked list, producing the `HEAD → #ID → ... → NULL` chain you see here.
  > Let's test **Search** by entering an activity ID—this calls `LinkedList::search()`, walking node by node until it matches the log ID.
  > Next, let's click **Delete node** on a row. Notice the node is removed from the table and the `HEAD` chain immediately reconnects the previous node to the next node. Because this is an in-memory linked-list demonstration, refreshing the page rebuilds the complete list from our unchanged MySQL table.
  > In `src/dsa/LinkedList.php`, each element is a `Node` object holding `$data` and a `$next` reference to the following node, starting from `$this->head`:
  > - `insertAtBeginning($data)` creates a new `Node`, points `$node->next = $this->head`, and moves `$this->head = $node` in **O(1)** time.
  > - `traverse()` and `search($id)` follow `$current = $current->next` until `null` in **O(n)** time.
  > - `delete($id)` handles the head case by moving `$this->head = $this->head->next`, or for interior nodes, relinks `$previous->next = $current->next` to bypass the removed node cleanly.
  > I'll now hand over to **[Member 4 Name]** for our Binary Search Tree, Sorting and Searching algorithms, and conclusion."

---

### PART 4 — Binary Search Tree, Sorting & Searching Algorithms, and Conclusion (`9:50 – 13:30`)
**Speaker:** Member 4

#### `9:50 – 11:15` | Binary Search Tree (BST) Live Demo + PHP Code Explanation
- **On screen actions (Member 4):**
  1. Open **DSA Lab** (`admin/dsa_lab/index.php`). Point out the book count badge in **Book Binary Search Tree**.
  2. Search Book ID **`7`** (*The Hobbit*) → show the green found result table. Then briefly search a missing ID **`999`** → show the not-found message.
  3. Scroll to **Tree Traversals** showing **Inorder** (strictly ascending Book IDs `1..42`), **Preorder**, and **Postorder**, and briefly expand **Tree Structure** (`<details>`) to show the nested left/right children.
  4. Switch to VS Code and open **`src/dsa/BinarySearchTree.php`** (show `BSTNode` with `$book`, `$left`, `$right`, `insert()`, `search()`, and `inOrderTraversal()`).
- **Script:**
  > **Member 4:** "Thank you, **[Member 3 Name]**. In the **DSA Lab**, all 42 books are loaded from MySQL and processed by our manual Tree, Sorting, and Searching implementations.
  > First is our **Binary Search Tree**, keyed by `book_id`. When I search for Book ID **7**, the BST locates *The Hobbit* by comparing IDs and stepping left for smaller IDs or right for larger IDs. Searching for a missing ID like **999** cleanly reports that it is not in the tree.
  > Below, we display all three depth-first traversals: **Inorder** (left-root-right), which outputs every book in strictly ascending Book ID order; **Preorder** (root-left-right); and **Postorder** (left-right-root), along with the expandable nested node structure.
  > In `src/dsa/BinarySearchTree.php`, each `BSTNode` stores `$book`, `$left`, and `$right`. `insert()` rejects duplicate IDs and walks down the left or right branch until it finds a null child slot. `search()` follows the same comparison loop in **O(log n)** average time, and each traversal uses a recursive helper visiting subtrees in its respective order."

#### `11:15 – 12:40` | Sorting & Searching Algorithms Live Demo + PHP Code Explanation
- **On screen actions (Member 4):**
  1. Scroll to **Manual Sorting and Searching Algorithms** on `admin/dsa_lab/index.php`.
  2. Run **Bubble Sort** by **Available Copies (Descending)** → show the sorted results table.
  3. Run **Insertion Sort** by **Title (Ascending)** → show the alphabetically sorted table.
  4. Under **Searching**, run **Linear Search** by **Title** for `The Hobbit` → show the match.
  5. Then switch to **Binary Search** by **Book ID** for `11` (*Clean Code*) → point out the note that Binary Search first sorts ascending using our manual sort algorithm before halving the range.
  6. Switch to VS Code and briefly show **`src/dsa/SortingAlgorithms.php`** (Bubble Sort swap loop + early-exit flag; Insertion Sort key shifting) and **`src/dsa/SearchingAlgorithms.php`** (Linear Search loop + Binary Search `$low`/`$high`/`$mid` loop with ascending precondition check).
- **Script:**
  > **Member 4:** "Next are our manual **Sorting** and **Searching** algorithms—written without using PHP's built-in `sort()`, `usort()`, or `array_search()`.
  > Let's run **Bubble Sort** on Available Copies descending, and then **Insertion Sort** on Title ascending. Both algorithms work on real database book records, compare numeric fields numerically and text fields case-insensitively, and preserve stability for equal keys.
  > For searching, **Linear Search** scans each record sequentially in **O(n)** time—here it finds *The Hobbit* by title. Switching to **Binary Search** on Book ID **11**, our page first sorts the dataset ascending using our manual sorting algorithm, then repeatedly halves the search range in **O(log n)** time to locate *Clean Code*.
  > In `src/dsa/SortingAlgorithms.php`, `bubbleSort()` compares adjacent pairs, swaps out-of-order elements, and exits early if a full pass makes no swaps; `insertionSort()` shifts larger elements right to insert each item into the sorted prefix. In `src/dsa/SearchingAlgorithms.php`, `binarySearch()` verifies ascending order, computes `$mid = intdiv($low + $high, 2)`, and narrows `$low` or `$high` until it finds the first matching record."

#### `12:40 – 13:30` | Testing, Challenges & Conclusion
- **On screen actions (Member 4):**
  - Briefly show the PowerShell terminal output of running the automated tests (or show the summary slide/dashboard while concluding), then bring all 4 presenters on camera (or wave/sign off).
- **Script:**
  > **Member 4:** "To verify correctness, we wrote 12 automated unit and database regression test scripts under `tests/` covering empty datasets, duplicates, FIFO guards, Undo safety, BST traversals, and sorting/searching—all 12 pass with zero errors.
  > Along the way, we solved real engineering challenges, such as preventing duplicate pending requests and open loans using MySQL generated columns, keeping book availability accurate across loans and reservations, and ensuring our in-memory Linked List node deletion never corrupts persistent audit logs.
  > In summary, our Library Management System combines a clean, responsive PHP and MySQL application with practical, manually coded implementations of Queue, Stack, Linked List, Binary Search Tree, Sorting, and Searching.
  > **All / Member 4:** Thank you for watching our presentation!"

---

## 5. Final Submission Checklist (Before Uploading)

- [ ] Export video as **MP4** and confirm total runtime is **under 15:00**.
- [ ] Check audio levels across all 4 speakers so no one is too quiet.
- [ ] Confirm all 4 member names and roles are stated clearly in the intro.
- [ ] Confirm every DSA operation was shown **live** with real input/output and its matching PHP source code was shown and explained.
- [ ] Bundle your **MP4 video**, **complete PHP source code + `database/library_management.sql`**, and **project documentation (`docs/FINAL_PROJECT_DOCUMENTATION.md`)** together for submission.
