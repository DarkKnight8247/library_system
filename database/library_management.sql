-- ============================================================================
--  LIBRARY MANAGEMENT SYSTEM  |  ITC 104 Final Project
--  File     : library_management.sql
--  Database : library_management  (MySQL / MariaDB, InnoDB, utf8mb4)
--  Import   : phpMyAdmin > Import (server level), or run in the SQL tab.
--             The script creates the database, the tables, and sample data.
--             Re-importing is safe: existing project tables are dropped first.
--
--  TABLES (8)
--    users, members, categories, books,
--    borrow_requests, transactions, reservations, activity_logs
--
--  HOW THE TABLES SUPPORT THE DATA STRUCTURES (built in PHP, later steps)
--    Queue        borrow_requests (status='pending', ORDER BY requested_at, request_id)
--                 reservations    (status='waiting' per book, ORDER BY reserved_at, reservation_id)
--    Stack        activity_logs   (ORDER BY log_id; undo stack = is_undoable=1 AND is_undone=0)
--    Linked List  categories      (nodes in category_id order)
--                 transactions    (a member's active loans: status='borrowed')
--    BST          books.isbn      (UNIQUE, so every BST key is distinct)
--    Sort/Search  books, users/members, transactions (loaded, then sorted and searched in PHP)
--
--  BOOK COPY RULE (maintained by the PHP code, verified by setup_check.php)
--    available_copies = total_copies
--                       - loans with status 'borrowed'
--                       - reservations with status 'ready' (copy held for pickup)
--
--  DEMO LOGINS (sample data only; change before any real use)
--    admin     / admin123      (administrator)
--    librarian / admin123      (administrator)
--    msantos   / member123     (member; also jdelacruz, areyes, ... all use member123)
--    cnavarro  / member123     (SUSPENDED member: account is inactive, cannot log in)
--
--  Sample dates are relative to the day you import (CURDATE() / NOW()), so there
--  are always overdue loans, loans due soon, and a fresh queue to demonstrate.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS library_management
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE library_management;

DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS borrow_requests;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
--  1. USERS  (login accounts for administrators and members)
-- ============================================================================
CREATE TABLE users (
  user_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  username       VARCHAR(50)   NOT NULL,
  email          VARCHAR(100)  NOT NULL,
  password_hash  VARCHAR(255)  NOT NULL,              -- password_hash() output, never plain text
  full_name      VARCHAR(100)  NOT NULL,
  role           ENUM('admin','member') NOT NULL DEFAULT 'member',
  status         ENUM('active','inactive') NOT NULL DEFAULT 'active',  -- inactive = cannot log in
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login     DATETIME      NULL DEFAULT NULL,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT chk_users_username CHECK (CHAR_LENGTH(username) >= 4),
  CONSTRAINT chk_users_email    CHECK (email LIKE '%_@_%._%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
--  2. MEMBERS  (student profile; exactly one per member-role user)
-- ============================================================================
CREATE TABLE members (
  member_id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id            INT UNSIGNED NOT NULL,
  student_no         VARCHAR(20)  NOT NULL,
  course             VARCHAR(100) NOT NULL,
  year_level         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  contact_no         VARCHAR(20)  NULL DEFAULT NULL,
  membership_status  ENUM('active','suspended') NOT NULL DEFAULT 'active',
  max_loans          TINYINT UNSIGNED NOT NULL DEFAULT 3,
  date_registered    DATE         NOT NULL DEFAULT (CURRENT_DATE),
  PRIMARY KEY (member_id),
  UNIQUE KEY uq_members_user (user_id),                -- one profile per account
  UNIQUE KEY uq_members_student_no (student_no),
  CONSTRAINT fk_members_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT chk_members_year  CHECK (year_level BETWEEN 1 AND 6),
  CONSTRAINT chk_members_loans CHECK (max_loans BETWEEN 1 AND 10)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
--  3. CATEGORIES  (Linked List: nodes follow category_id order)
-- ============================================================================
CREATE TABLE categories (
  category_id  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name         VARCHAR(80)   NOT NULL,
  description  VARCHAR(255)  NULL DEFAULT NULL,
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (category_id),
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
--  4. BOOKS  (isbn is UNIQUE: it is the BST key)
-- ============================================================================
CREATE TABLE books (
  book_id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  isbn              VARCHAR(13)   NOT NULL,            -- digits only, no hyphens
  title             VARCHAR(200)  NOT NULL,
  author            VARCHAR(255)  NOT NULL,
  publisher         VARCHAR(150)  NULL DEFAULT NULL,
  year_published    SMALLINT UNSIGNED NOT NULL,
  category_id       INT UNSIGNED  NOT NULL,
  total_copies      INT UNSIGNED  NOT NULL DEFAULT 1,
  available_copies  INT UNSIGNED  NOT NULL DEFAULT 1,
  shelf_location    VARCHAR(30)   NULL DEFAULT NULL,
  description       TEXT          NULL DEFAULT NULL,   -- added in Step 5 (book description)
  created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (book_id),
  UNIQUE KEY uq_books_isbn (isbn),
  KEY idx_books_title (title),
  KEY idx_books_author (author(100)),
  KEY idx_books_category (category_id),
  CONSTRAINT fk_books_category FOREIGN KEY (category_id)
    REFERENCES categories (category_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_books_isbn   CHECK (isbn REGEXP '^[0-9]{10}([0-9]{3})?$'),
  CONSTRAINT chk_books_year   CHECK (year_published BETWEEN 1000 AND 2100),
  CONSTRAINT chk_books_total  CHECK (total_copies >= 1),
  CONSTRAINT chk_books_avail  CHECK (available_copies <= total_copies)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
--  5. BORROW_REQUESTS  (Queue: pending rows ordered by requested_at, request_id)
-- ============================================================================
CREATE TABLE borrow_requests (
  request_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  member_id     INT UNSIGNED NOT NULL,
  book_id       INT UNSIGNED NOT NULL,
  status        ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  requested_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at  DATETIME     NULL DEFAULT NULL,
  processed_by  INT UNSIGNED NULL DEFAULT NULL,        -- librarian who approved/rejected
  remarks       VARCHAR(255) NULL DEFAULT NULL,
  -- helper column: 1 only while pending, NULL otherwise. Combined with the unique key
  -- below it blocks a duplicate PENDING request for the same member + book,
  -- while still allowing the same member to request the book again later.
  pending_flag  TINYINT UNSIGNED GENERATED ALWAYS AS (IF(status = 'pending', 1, NULL)) STORED,
  PRIMARY KEY (request_id),
  UNIQUE KEY uq_requests_one_pending (member_id, book_id, pending_flag),
  KEY idx_requests_queue (status, requested_at),
  KEY idx_requests_book (book_id),
  KEY idx_requests_processed_by (processed_by),
  CONSTRAINT fk_requests_member FOREIGN KEY (member_id)
    REFERENCES members (member_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_requests_book FOREIGN KEY (book_id)
    REFERENCES books (book_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_requests_processed_by FOREIGN KEY (processed_by)
    REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_requests_processed CHECK (
    (status = 'pending' AND processed_at IS NULL) OR
    (status <> 'pending' AND processed_at IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
--  6. TRANSACTIONS  (every loan: borrow -> return; also the history source)
--     status: borrowed = currently out | returned = closed | voided = undone issue
--     Overdue is calculated: status='borrowed' AND due_date < CURDATE()
-- ============================================================================
CREATE TABLE transactions (
  transaction_id  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  member_id       INT UNSIGNED  NOT NULL,
  book_id         INT UNSIGNED  NOT NULL,
  request_id      INT UNSIGNED  NULL DEFAULT NULL,     -- set when the loan came from a request
  issued_by       INT UNSIGNED  NOT NULL,              -- librarian who issued the book
  borrow_date     DATE          NOT NULL,
  due_date        DATE          NOT NULL,
  return_date     DATE          NULL DEFAULT NULL,
  fine_amount     DECIMAL(8,2)  NOT NULL DEFAULT 0.00,
  status          ENUM('borrowed','returned','voided') NOT NULL DEFAULT 'borrowed',
  -- helper column: 1 only while the loan is open. With the unique key below, a member
  -- cannot hold two open loans of the same book, but may borrow it again after returning.
  open_flag       TINYINT UNSIGNED GENERATED ALWAYS AS (IF(status = 'borrowed', 1, NULL)) STORED,
  PRIMARY KEY (transaction_id),
  UNIQUE KEY uq_tx_request (request_id),               -- one request creates at most one loan
  UNIQUE KEY uq_tx_one_open_loan (member_id, book_id, open_flag),
  KEY idx_tx_book (book_id),
  KEY idx_tx_issued_by (issued_by),
  KEY idx_tx_status_due (status, due_date),
  KEY idx_tx_borrow_date (borrow_date),
  CONSTRAINT fk_tx_member FOREIGN KEY (member_id)
    REFERENCES members (member_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_tx_book FOREIGN KEY (book_id)
    REFERENCES books (book_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_tx_request FOREIGN KEY (request_id)
    REFERENCES borrow_requests (request_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_tx_issued_by FOREIGN KEY (issued_by)
    REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_tx_due     CHECK (due_date >= borrow_date),
  CONSTRAINT chk_tx_return  CHECK (return_date IS NULL OR return_date >= borrow_date),
  CONSTRAINT chk_tx_fine    CHECK (fine_amount >= 0),
  CONSTRAINT chk_tx_state   CHECK (
    (status = 'returned' AND return_date IS NOT NULL) OR
    (status <> 'returned' AND return_date IS NULL AND fine_amount = 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
--  7. RESERVATIONS  (Queue per book: 'waiting' rows ordered by reserved_at, reservation_id)
--     waiting -> ready (copy held, member notified) -> fulfilled | expired | cancelled
-- ============================================================================
CREATE TABLE reservations (
  reservation_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  member_id       INT UNSIGNED NOT NULL,
  book_id         INT UNSIGNED NOT NULL,
  status          ENUM('waiting','ready','fulfilled','cancelled','expired') NOT NULL DEFAULT 'waiting',
  reserved_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  notified_at     DATETIME     NULL DEFAULT NULL,      -- when the copy became ready
  -- helper column: 1 while the reservation is still alive (waiting or ready).
  -- Blocks the same member from standing in the same book's queue twice.
  alive_flag      TINYINT UNSIGNED GENERATED ALWAYS AS (IF(status IN ('waiting','ready'), 1, NULL)) STORED,
  PRIMARY KEY (reservation_id),
  UNIQUE KEY uq_res_one_alive (member_id, book_id, alive_flag),
  KEY idx_res_queue (book_id, status, reserved_at),
  CONSTRAINT fk_res_member FOREIGN KEY (member_id)
    REFERENCES members (member_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_res_book FOREIGN KEY (book_id)
    REFERENCES books (book_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_res_notified CHECK (status <> 'waiting' OR notified_at IS NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
--  8. ACTIVITY_LOGS  (Stack: newest row = top of stack)
--     Recent-activity stack : all rows, ORDER BY log_id DESC
--     Undo stack            : rows WHERE is_undoable = 1 AND is_undone = 0
--     action_type values    : login, add_book, edit_book, delete_book, add_category,
--       delete_category, add_member, edit_member, suspend_member, request_borrow,
--       approve_request, reject_request, issue_book, return_book, reserve_book,
--       cancel_reservation, expire_reservation, undo_action
--     entity_type / entity_id point to the affected record (e.g. 'transaction', 12),
--     which is what the Undo operation needs to reverse the change.
-- ============================================================================
CREATE TABLE activity_logs (
  log_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NULL DEFAULT NULL,
  action_type  VARCHAR(40)  NOT NULL,
  description  VARCHAR(255) NOT NULL,
  entity_type  VARCHAR(30)  NULL DEFAULT NULL,
  entity_id    INT UNSIGNED NULL DEFAULT NULL,
  is_undoable  TINYINT(1)   NOT NULL DEFAULT 0,
  is_undone    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY idx_logs_user (user_id),
  KEY idx_logs_created (created_at),
  KEY idx_logs_undo (is_undoable, is_undone, log_id),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT chk_logs_flags CHECK (is_undoable IN (0,1) AND is_undone IN (0,1)
                                   AND (is_undone = 0 OR is_undoable = 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
--  SAMPLE DATA
-- ============================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- Users: 2 administrators + 12 members
INSERT INTO users (user_id, username, email, password_hash, full_name, role, status, created_at, last_login) VALUES
(1, 'admin', 'admin@library.example.edu', '$2y$10$7ggO9Kl20sGDzYA3o8v.meEx3bw2y8IUS/Y.JJ8FJNQwKwQgfAeZy', 'Elena R. Marquez', 'admin', 'active', NOW() - INTERVAL 129600 MINUTE, NOW() - INTERVAL 20 MINUTE),
(2, 'librarian', 'librarian@library.example.edu', '$2y$10$7ggO9Kl20sGDzYA3o8v.meEx3bw2y8IUS/Y.JJ8FJNQwKwQgfAeZy', 'Ramon T. Cruz', 'admin', 'active', NOW() - INTERVAL 129600 MINUTE, NOW() - INTERVAL 300 MINUTE),
(3, 'msantos', 'msantos@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Maria Angelica Santos', 'member', 'active', NOW() - INTERVAL 85900 MINUTE, NOW() - INTERVAL 197 MINUTE),
(4, 'jdelacruz', 'jdelacruz@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Juan Miguel Dela Cruz', 'member', 'active', NOW() - INTERVAL 85400 MINUTE, NOW() - INTERVAL 334 MINUTE),
(5, 'areyes', 'areyes@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Ana Patricia Reyes', 'member', 'active', NOW() - INTERVAL 84900 MINUTE, NOW() - INTERVAL 471 MINUTE),
(6, 'jgarcia', 'jgarcia@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Jose Carlo Garcia', 'member', 'active', NOW() - INTERVAL 84400 MINUTE, NOW() - INTERVAL 608 MINUTE),
(7, 'kmendoza', 'kmendoza@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Kristine Joy Mendoza', 'member', 'active', NOW() - INTERVAL 83900 MINUTE, NOW() - INTERVAL 745 MINUTE),
(8, 'mramos', 'mramos@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Mark Anthony Ramos', 'member', 'active', NOW() - INTERVAL 83400 MINUTE, NOW() - INTERVAL 882 MINUTE),
(9, 'sbautista', 'sbautista@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Sofia Isabel Bautista', 'member', 'active', NOW() - INTERVAL 82900 MINUTE, NOW() - INTERVAL 1019 MINUTE),
(10, 'paquino', 'paquino@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Paolo Gabriel Aquino', 'member', 'active', NOW() - INTERVAL 82400 MINUTE, NOW() - INTERVAL 1156 MINUTE),
(11, 'jvillanueva', 'jvillanueva@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Jasmine Faith Villanueva', 'member', 'active', NOW() - INTERVAL 81900 MINUTE, NOW() - INTERVAL 1293 MINUTE),
(12, 'rcastillo', 'rcastillo@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Rafael Luis Castillo', 'member', 'active', NOW() - INTERVAL 81400 MINUTE, NOW() - INTERVAL 1430 MINUTE),
(13, 'atorres', 'atorres@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Angelo Dave Torres', 'member', 'active', NOW() - INTERVAL 80900 MINUTE, NOW() - INTERVAL 1567 MINUTE),
(14, 'cnavarro', 'cnavarro@student.example.edu', '$2y$10$7S2K6QI9Kxq9VxJ7kluYBuPxpwoV6KqKPGxxCHJn6eIsYzfqQpGiS', 'Camille Rose Navarro', 'member', 'inactive', NOW() - INTERVAL 80400 MINUTE, NULL);

-- Members
INSERT INTO members (member_id, user_id, student_no, course, year_level, contact_no, membership_status, max_loans, date_registered) VALUES
(1, 3, '2024-00001', 'BS Information Technology', 2, '09171230001', 'active', 3, CURDATE() - INTERVAL 59 DAY),
(2, 4, '2023-00014', 'BS Information Technology', 3, '09171230002', 'active', 3, CURDATE() - INTERVAL 58 DAY),
(3, 5, '2025-00027', 'BS Computer Science', 1, '09171230003', 'active', 3, CURDATE() - INTERVAL 57 DAY),
(4, 6, '2022-00008', 'BS Computer Science', 4, '09171230004', 'active', 3, CURDATE() - INTERVAL 56 DAY),
(5, 7, '2024-00033', 'BS Education', 2, '09171230005', 'active', 3, CURDATE() - INTERVAL 55 DAY),
(6, 8, '2023-00041', 'BS Business Administration', 3, '09171230006', 'active', 3, CURDATE() - INTERVAL 54 DAY),
(7, 9, '2025-00052', 'BS Nursing', 1, '09171230007', 'active', 3, CURDATE() - INTERVAL 53 DAY),
(8, 10, '2024-00060', 'BS Civil Engineering', 2, '09171230008', 'active', 3, CURDATE() - INTERVAL 52 DAY),
(9, 11, '2023-00072', 'BS Accountancy', 3, '09171230009', 'active', 3, CURDATE() - INTERVAL 51 DAY),
(10, 12, '2025-00085', 'BS Information Technology', 1, '09171230010', 'active', 3, CURDATE() - INTERVAL 50 DAY),
(11, 13, '2022-00019', 'BS Hospitality Management', 4, '09171230011', 'active', 3, CURDATE() - INTERVAL 49 DAY),
(12, 14, '2024-00094', 'BS Psychology', 2, '09171230012', 'suspended', 3, CURDATE() - INTERVAL 48 DAY);

-- Categories (Linked List nodes, in this order). 'Self-Help' has no books so it can be deleted in the demo.
INSERT INTO categories (category_id, name, description) VALUES
(1, 'Fiction', 'Novels and short stories, classic and contemporary.'),
(2, 'Computer Science', 'Programming, algorithms, databases, networks and software engineering.'),
(3, 'Mathematics', 'Calculus, algebra, statistics and discrete mathematics.'),
(4, 'Science', 'Physics, chemistry, biology and general science.'),
(5, 'History', 'World history and Philippine history.'),
(6, 'Philippine Literature', 'Works by Filipino authors in English and Filipino.'),
(7, 'Reference', 'Dictionaries, style manuals and atlases for in-library use.'),
(8, 'Self-Help', 'Personal development and study skills.');

-- Books: 42 titles. ISBNs are valid-format sample values for testing.
-- (Rows are intentionally NOT in ISBN order, so the BST has to place them.)
INSERT INTO books (book_id, isbn, title, author, publisher, year_published, category_id, total_copies, available_copies, shelf_location) VALUES
(1, '9780336502027', '1984', 'George Orwell', 'Secker & Warburg', 1949, 1, 3, 3, 'FIC-01'),
(2, '9781211550393', 'To Kill a Mockingbird', 'Harper Lee', 'J. B. Lippincott & Co.', 1960, 1, 3, 3, 'FIC-02'),
(3, '9784659246071', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Charles Scribner''s Sons', 1925, 1, 2, 2, 'FIC-03'),
(4, '9787834290104', 'Pride and Prejudice', 'Jane Austen', 'T. Egerton', 1813, 1, 2, 1, 'FIC-04'),
(5, '9789124865153', 'The Alchemist', 'Paulo Coelho', 'HarperCollins', 1993, 1, 3, 3, 'FIC-05'),
(6, '9789831078723', 'Harry Potter and the Sorcerer''s Stone', 'J. K. Rowling', 'Scholastic', 1998, 1, 2, 0, 'FIC-06'),
(7, '9783228208601', 'The Hobbit', 'J. R. R. Tolkien', 'George Allen & Unwin', 1937, 1, 2, 1, 'FIC-07'),
(8, '9782723971027', 'Animal Farm', 'George Orwell', 'Secker & Warburg', 1945, 1, 3, 3, 'FIC-08'),
(9, '9781023117982', 'Introduction to Algorithms', 'Thomas H. Cormen, Charles E. Leiserson, Ronald L. Rivest, Clifford Stein', 'MIT Press', 2022, 2, 3, 2, 'CS-01'),
(10, '9786878364000', 'Data Structures and Algorithm Analysis in C++', 'Mark Allen Weiss', 'Pearson', 2013, 2, 2, 2, 'CS-02'),
(11, '9787880904031', 'Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 2, 3, 2, 'CS-03'),
(12, '9787711393911', 'Database System Concepts', 'Abraham Silberschatz, Henry F. Korth, S. Sudarshan', 'McGraw-Hill', 2019, 2, 3, 2, 'CS-04'),
(13, '9789419210637', 'PHP and MySQL Web Development', 'Luke Welling, Laura Thomson', 'Addison-Wesley', 2016, 2, 4, 4, 'CS-05'),
(14, '9782658231234', 'Computer Networking: A Top-Down Approach', 'James F. Kurose, Keith W. Ross', 'Pearson', 2021, 2, 2, 2, 'CS-06'),
(15, '9783391306838', 'Operating System Concepts', 'Abraham Silberschatz, Peter B. Galvin, Greg Gagne', 'Wiley', 2018, 2, 3, 3, 'CS-07'),
(16, '9788837370145', 'Artificial Intelligence: A Modern Approach', 'Stuart Russell, Peter Norvig', 'Pearson', 2020, 2, 2, 2, 'CS-08'),
(17, '9789163810701', 'The Pragmatic Programmer', 'David Thomas, Andrew Hunt', 'Addison-Wesley', 2019, 2, 3, 3, 'CS-09'),
(18, '9786369974183', 'Introduction to the Design and Analysis of Algorithms', 'Anany Levitin', 'Pearson', 2011, 2, 2, 2, 'CS-10'),
(19, '9782850927027', 'Discrete Mathematics and Its Applications', 'Kenneth H. Rosen', 'McGraw-Hill', 2018, 3, 4, 3, 'MATH-01'),
(20, '9788460458708', 'Calculus: Early Transcendentals', 'James Stewart', 'Cengage Learning', 2015, 3, 3, 3, 'MATH-02'),
(21, '9782227140400', 'Linear Algebra and Its Applications', 'David C. Lay', 'Pearson', 2015, 3, 2, 2, 'MATH-03'),
(22, '9781751387152', 'Elementary Statistics', 'Mario F. Triola', 'Pearson', 2018, 3, 1, 0, 'MATH-04'),
(23, '9783141557763', 'Introductory Combinatorics', 'Richard A. Brualdi', 'Pearson', 2010, 3, 2, 2, 'MATH-05'),
(24, '9788393295210', 'A Brief History of Time', 'Stephen Hawking', 'Bantam Books', 1988, 4, 2, 2, 'SCI-01'),
(25, '9789526493336', 'Cosmos', 'Carl Sagan', 'Random House', 1980, 4, 2, 2, 'SCI-02'),
(26, '9781859223055', 'Campbell Biology', 'Lisa A. Urry, Michael L. Cain, Steven A. Wasserman', 'Pearson', 2020, 4, 3, 2, 'SCI-03'),
(27, '9782304972313', 'Chemistry: The Central Science', 'Theodore L. Brown, H. Eugene LeMay, Bruce E. Bursten', 'Pearson', 2017, 4, 3, 3, 'SCI-04'),
(28, '9788420489025', 'University Physics', 'Hugh D. Young, Roger A. Freedman', 'Pearson', 2019, 4, 2, 2, 'SCI-05'),
(29, '9786198316536', 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 'Harper', 2015, 5, 3, 2, 'HIST-01'),
(30, '9782831857466', 'Guns, Germs, and Steel', 'Jared Diamond', 'W. W. Norton & Company', 1997, 5, 2, 2, 'HIST-02'),
(31, '9785707499067', 'The Philippines: A Past Revisited', 'Renato Constantino', 'Tala Publishing', 1975, 5, 3, 3, 'HIST-03'),
(32, '9785826154823', 'A Question of Heroes', 'Nick Joaquin', 'Ayala Museum', 1977, 5, 2, 2, 'HIST-04'),
(33, '9789719040705', 'Noli Me Tángere', 'José Rizal', 'Penguin Classics', 2006, 6, 4, 3, 'PHL-01'),
(34, '9789718834916', 'El Filibusterismo', 'José Rizal', 'Penguin Classics', 2011, 6, 3, 3, 'PHL-02'),
(35, '9789710417117', 'Dekada ''70', 'Lualhati Bautista', 'Anvil Publishing', 1983, 6, 2, 2, 'PHL-03'),
(36, '9789715969239', 'Mga Ibong Mandaragit', 'Amado V. Hernandez', NULL, 1969, 6, 2, 2, 'PHL-04'),
(37, '9789715590556', 'Ilustrado', 'Miguel Syjuco', 'Farrar, Straus and Giroux', 2010, 6, 2, 2, 'PHL-05'),
(38, '9789711340117', 'Banaag at Sikat', 'Lope K. Santos', NULL, 1906, 6, 1, 1, 'PHL-06'),
(39, '9787316880144', 'Merriam-Webster''s Collegiate Dictionary', 'Merriam-Webster', 'Merriam-Webster', 2003, 7, 2, 2, 'REF-01'),
(40, '9782991385137', 'The Chicago Manual of Style', 'University of Chicago Press Staff', 'University of Chicago Press', 2017, 7, 1, 1, 'REF-02'),
(41, '9783903026988', 'Publication Manual of the American Psychological Association', 'American Psychological Association', 'American Psychological Association', 2019, 7, 2, 2, 'REF-03'),
(42, '9785391531296', 'National Geographic Atlas of the World', 'National Geographic', 'National Geographic', 2019, 7, 1, 1, 'REF-04');

-- Borrow requests: #1-#4 approved (became loans), #5 rejected, #6 cancelled,
-- #7-#10 pending. #7, #8, #9 are three members asking for the SAME book (FIFO demo).
INSERT INTO borrow_requests (request_id, member_id, book_id, status, requested_at, processed_at, processed_by, remarks) VALUES
(1, 3, 6, 'approved', NOW() - INTERVAL 7380 MINUTE, NOW() - INTERVAL 7200 MINUTE, 1, 'Approved and issued.'),
(2, 5, 33, 'approved', NOW() - INTERVAL 1620 MINUTE, NOW() - INTERVAL 1440 MINUTE, 2, 'Approved and issued.'),
(3, 6, 29, 'approved', NOW() - INTERVAL 5940 MINUTE, NOW() - INTERVAL 5760 MINUTE, 2, 'Approved and issued.'),
(4, 9, 4, 'approved', NOW() - INTERVAL 4500 MINUTE, NOW() - INTERVAL 4320 MINUTE, 1, 'Approved and issued.'),
(5, 10, 39, 'rejected', NOW() - INTERVAL 3120 MINUTE, NOW() - INTERVAL 2880 MINUTE, 1, 'Reference materials are for in-library use only.'),
(6, 11, 42, 'cancelled', NOW() - INTERVAL 8940 MINUTE, NOW() - INTERVAL 8760 MINUTE, NULL, 'Cancelled by member.'),
(7, 10, 17, 'pending', NOW() - INTERVAL 180 MINUTE, NULL, NULL, NULL),
(8, 11, 17, 'pending', NOW() - INTERVAL 120 MINUTE, NULL, NULL, NULL),
(9, 8, 17, 'pending', NOW() - INTERVAL 90 MINUTE, NULL, NULL, NULL),
(10, 2, 16, 'pending', NOW() - INTERVAL 30 MINUTE, NULL, NULL, NULL);

-- Transactions: 10 returned (3 with fines), 11 borrowed (3 overdue, 1 member at the loan limit), 1 voided (undone issue).
INSERT INTO transactions (transaction_id, member_id, book_id, request_id, issued_by, borrow_date, due_date, return_date, fine_amount, status) VALUES
(1, 8, 27, NULL, 1, CURDATE() - INTERVAL 45 DAY, CURDATE() - INTERVAL 38 DAY, CURDATE() - INTERVAL 40 DAY, 0.00, 'returned'),
(2, 1, 1, NULL, 1, CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 33 DAY, CURDATE() - INTERVAL 35 DAY, 0.00, 'returned'),
(3, 6, 30, NULL, 2, CURDATE() - INTERVAL 35 DAY, CURDATE() - INTERVAL 28 DAY, CURDATE() - INTERVAL 29 DAY, 0.00, 'returned'),
(4, 2, 13, NULL, 1, CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 23 DAY, CURDATE() - INTERVAL 20 DAY, 15.00, 'returned'),
(5, 3, 20, NULL, 2, CURDATE() - INTERVAL 28 DAY, CURDATE() - INTERVAL 21 DAY, CURDATE() - INTERVAL 22 DAY, 0.00, 'returned'),
(6, 4, 15, NULL, 1, CURDATE() - INTERVAL 25 DAY, CURDATE() - INTERVAL 18 DAY, CURDATE() - INTERVAL 14 DAY, 20.00, 'returned'),
(7, 11, 25, NULL, 1, CURDATE() - INTERVAL 22 DAY, CURDATE() - INTERVAL 15 DAY, CURDATE() - INTERVAL 9 DAY, 30.00, 'returned'),
(8, 5, 8, NULL, 2, CURDATE() - INTERVAL 20 DAY, CURDATE() - INTERVAL 13 DAY, CURDATE() - INTERVAL 15 DAY, 0.00, 'returned'),
(9, 7, 26, NULL, 1, CURDATE() - INTERVAL 15 DAY, CURDATE() - INTERVAL 8 DAY, NULL, 0.00, 'borrowed'),
(10, 2, 35, NULL, 2, CURDATE() - INTERVAL 14 DAY, CURDATE() - INTERVAL 7 DAY, CURDATE() - INTERVAL 9 DAY, 0.00, 'returned'),
(11, 1, 11, NULL, 1, CURDATE() - INTERVAL 12 DAY, CURDATE() - INTERVAL 5 DAY, NULL, 0.00, 'borrowed'),
(12, 4, 12, NULL, 2, CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 3 DAY, NULL, 0.00, 'borrowed'),
(13, 9, 5, NULL, 1, CURDATE() - INTERVAL 8 DAY, CURDATE() - INTERVAL 1 DAY, NULL, 0.00, 'voided'),
(14, 10, 22, NULL, 1, CURDATE() - INTERVAL 8 DAY, CURDATE() - INTERVAL 1 DAY, CURDATE() - INTERVAL 1 DAY, 0.00, 'returned'),
(15, 8, 19, NULL, 2, CURDATE() - INTERVAL 6 DAY, CURDATE() + INTERVAL 1 DAY, NULL, 0.00, 'borrowed'),
(16, 3, 6, 1, 1, CURDATE() - INTERVAL 5 DAY, CURDATE() + INTERVAL 2 DAY, NULL, 0.00, 'borrowed'),
(17, 6, 29, 3, 2, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 3 DAY, NULL, 0.00, 'borrowed'),
(18, 1, 9, NULL, 1, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 4 DAY, NULL, 0.00, 'borrowed'),
(19, 9, 4, 4, 1, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 4 DAY, NULL, 0.00, 'borrowed'),
(20, 2, 6, NULL, 2, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 5 DAY, NULL, 0.00, 'borrowed'),
(21, 1, 7, NULL, 1, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 5 DAY, NULL, 0.00, 'borrowed'),
(22, 5, 33, 2, 2, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 6 DAY, NULL, 0.00, 'borrowed');

-- Reservations: Harry Potter has no free copy, so 3 members wait in FIFO order (#5, #6, #7).
-- #4 is 'ready' (a returned copy is being held). #1-#3 are expired / cancelled / fulfilled history.
INSERT INTO reservations (reservation_id, member_id, book_id, status, reserved_at, notified_at) VALUES
(1, 11, 29, 'expired', NOW() - INTERVAL 43200 MINUTE, NOW() - INTERVAL 28800 MINUTE),
(2, 7, 37, 'cancelled', NOW() - INTERVAL 28800 MINUTE, NULL),
(3, 1, 7, 'fulfilled', NOW() - INTERVAL 14400 MINUTE, NOW() - INTERVAL 4320 MINUTE),
(4, 6, 22, 'ready', NOW() - INTERVAL 7200 MINUTE, NOW() - INTERVAL 1440 MINUTE),
(5, 4, 6, 'waiting', NOW() - INTERVAL 4320 MINUTE, NULL),
(6, 5, 6, 'waiting', NOW() - INTERVAL 2880 MINUTE, NULL),
(7, 6, 6, 'waiting', NOW() - INTERVAL 1440 MINUTE, NULL);

-- Activity logs (oldest first, so the highest log_id is the top of the Stack).
-- The return that triggered a reservation hold is not undoable; one issue was already undone.
INSERT INTO activity_logs (log_id, user_id, action_type, description, entity_type, entity_id, is_undoable, is_undone, created_at) VALUES
(1, 1, 'add_category', 'Added category "Fiction"', 'category', 1, 0, 0, NOW() - INTERVAL 86400 MINUTE),
(2, 1, 'add_category', 'Added category "Self-Help"', 'category', 8, 0, 0, NOW() - INTERVAL 86370 MINUTE),
(3, 1, 'add_book', 'Added book "1984" (ISBN 9780336502027)', 'book', 1, 0, 0, NOW() - INTERVAL 84960 MINUTE),
(4, 1, 'add_member', 'Registered member Maria Angelica Santos (2024-00001)', 'member', 1, 0, 0, NOW() - INTERVAL 72000 MINUTE),
(5, 1, 'login', 'Administrator logged in', NULL, NULL, 0, 0, NOW() - INTERVAL 43200 MINUTE),
(6, 13, 'reserve_book', 'Reserved "Sapiens: A Brief History of Humankind"', 'reservation', 1, 0, 0, NOW() - INTERVAL 43190 MINUTE),
(7, 9, 'reserve_book', 'Reserved "Ilustrado"', 'reservation', 2, 0, 0, NOW() - INTERVAL 28800 MINUTE),
(8, 2, 'expire_reservation', 'Reservation expired: "Sapiens: A Brief History of Humankind" for Angelo Dave Torres', 'reservation', 1, 0, 0, NOW() - INTERVAL 28740 MINUTE),
(9, 9, 'cancel_reservation', 'Cancelled reservation for "Ilustrado"', 'reservation', 2, 0, 0, NOW() - INTERVAL 27360 MINUTE),
(10, 1, 'issue_book', 'Issued "Campbell Biology" to Sofia Isabel Bautista', 'transaction', 9, 1, 0, NOW() - INTERVAL 21600 MINUTE),
(11, 1, 'return_book', 'Returned "Operating System Concepts" from Jose Carlo Garcia (late 4 days, fine P20.00)', 'transaction', 6, 1, 0, NOW() - INTERVAL 20160 MINUTE),
(12, 1, 'issue_book', 'Issued "Clean Code" to Maria Angelica Santos', 'transaction', 11, 1, 0, NOW() - INTERVAL 17280 MINUTE),
(13, 2, 'issue_book', 'Issued "Database System Concepts" to Jose Carlo Garcia', 'transaction', 12, 1, 0, NOW() - INTERVAL 14400 MINUTE),
(14, 2, 'return_book', 'Returned "Dekada ''70" from Juan Miguel Dela Cruz', 'transaction', 10, 1, 0, NOW() - INTERVAL 13020 MINUTE),
(15, 1, 'return_book', 'Returned "Cosmos" from Angelo Dave Torres (late 6 days, fine P30.00)', 'transaction', 7, 1, 0, NOW() - INTERVAL 12960 MINUTE),
(16, 1, 'issue_book', 'Issued "The Alchemist" to Jasmine Faith Villanueva', 'transaction', 13, 1, 1, NOW() - INTERVAL 11550 MINUTE),
(17, 1, 'undo_action', 'Undid issue of "The Alchemist" to Jasmine Faith Villanueva', 'transaction', 13, 0, 0, NOW() - INTERVAL 11520 MINUTE),
(18, 2, 'issue_book', 'Issued "Discrete Mathematics and Its Applications" to Paolo Gabriel Aquino', 'transaction', 15, 1, 0, NOW() - INTERVAL 8640 MINUTE),
(19, 8, 'reserve_book', 'Reserved "Elementary Statistics"', 'reservation', 4, 0, 0, NOW() - INTERVAL 7320 MINUTE),
(20, 5, 'request_borrow', 'Requested "Harry Potter and the Sorcerer''s Stone"', 'request', 1, 0, 0, NOW() - INTERVAL 7260 MINUTE),
(21, 1, 'approve_request', 'Approved request #1 and issued "Harry Potter and the Sorcerer''s Stone" to Ana Patricia Reyes', 'transaction', 16, 1, 0, NOW() - INTERVAL 7200 MINUTE),
(22, 2, 'approve_request', 'Approved request #3 and issued "Sapiens: A Brief History of Humankind" to Mark Anthony Ramos', 'transaction', 17, 1, 0, NOW() - INTERVAL 5760 MINUTE),
(23, 6, 'reserve_book', 'Reserved "Harry Potter and the Sorcerer''s Stone"', 'reservation', 5, 0, 0, NOW() - INTERVAL 4440 MINUTE),
(24, 1, 'issue_book', 'Issued "Introduction to Algorithms" to Maria Angelica Santos', 'transaction', 18, 1, 0, NOW() - INTERVAL 4320 MINUTE),
(25, 1, 'approve_request', 'Approved request #4 and issued "Pride and Prejudice" to Jasmine Faith Villanueva', 'transaction', 19, 1, 0, NOW() - INTERVAL 4315 MINUTE),
(26, 7, 'reserve_book', 'Reserved "Harry Potter and the Sorcerer''s Stone"', 'reservation', 6, 0, 0, NOW() - INTERVAL 2940 MINUTE),
(27, 2, 'issue_book', 'Issued "Harry Potter and the Sorcerer''s Stone" to Juan Miguel Dela Cruz', 'transaction', 20, 1, 0, NOW() - INTERVAL 2880 MINUTE),
(28, 1, 'issue_book', 'Issued "The Hobbit" to Maria Angelica Santos (reservation fulfilled)', 'transaction', 21, 1, 0, NOW() - INTERVAL 2875 MINUTE),
(29, 1, 'reject_request', 'Rejected request #5: reference materials are for in-library use only', 'request', 5, 0, 0, NOW() - INTERVAL 2820 MINUTE),
(30, 8, 'reserve_book', 'Reserved "Harry Potter and the Sorcerer''s Stone"', 'reservation', 7, 0, 0, NOW() - INTERVAL 1560 MINUTE),
(31, 1, 'return_book', 'Returned "Elementary Statistics" from Rafael Luis Castillo; copy held for next reservation', 'transaction', 14, 0, 0, NOW() - INTERVAL 1500 MINUTE),
(32, 2, 'approve_request', 'Approved request #2 and issued "Noli Me Tángere" to Kristine Joy Mendoza', 'transaction', 22, 1, 0, NOW() - INTERVAL 1440 MINUTE),
(33, 2, 'login', 'Librarian logged in', NULL, NULL, 0, 0, NOW() - INTERVAL 300 MINUTE),
(34, 12, 'request_borrow', 'Requested "The Pragmatic Programmer"', 'request', 7, 0, 0, NOW() - INTERVAL 180 MINUTE),
(35, 13, 'request_borrow', 'Requested "The Pragmatic Programmer"', 'request', 8, 0, 0, NOW() - INTERVAL 120 MINUTE),
(36, 10, 'request_borrow', 'Requested "The Pragmatic Programmer"', 'request', 9, 0, 0, NOW() - INTERVAL 90 MINUTE),
(37, 4, 'request_borrow', 'Requested "Artificial Intelligence: A Modern Approach"', 'request', 10, 0, 0, NOW() - INTERVAL 30 MINUTE),
(38, 1, 'login', 'Administrator logged in', NULL, NULL, 0, 0, NOW() - INTERVAL 20 MINUTE);

SET FOREIGN_KEY_CHECKS = 1;

-- Keep AUTO_INCREMENT counters aligned after the explicit-id sample inserts.
ALTER TABLE users           AUTO_INCREMENT = 15;
ALTER TABLE members         AUTO_INCREMENT = 13;
ALTER TABLE categories      AUTO_INCREMENT = 9;
ALTER TABLE books           AUTO_INCREMENT = 43;
ALTER TABLE borrow_requests AUTO_INCREMENT = 11;
ALTER TABLE transactions    AUTO_INCREMENT = 23;
ALTER TABLE reservations    AUTO_INCREMENT = 8;
ALTER TABLE activity_logs   AUTO_INCREMENT = 39;

-- ============================ END OF library_management.sql ============================
