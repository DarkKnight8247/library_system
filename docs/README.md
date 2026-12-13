# Library Management System (ITC 104 Final Project)

PHP + MySQL + HTML/CSS/JavaScript, run with XAMPP.
Status: **Step 5 - admin dashboard, book management and categories done.** Members, borrowing and the data structures come in later steps.

## Requirements
* XAMPP 8.x (PHP 8.x and MariaDB 10.4+). Older XAMPP (MariaDB below 10.2.1) cannot import the schema.

## Run it
1. Copy the `library_system` folder to `C:\xampp\htdocs\`  (the folder name must have **no spaces**).
2. Open the XAMPP Control Panel and **Start Apache and MySQL**.
3. Open `http://localhost/phpmyadmin` > **Import** (top menu, server level) > choose `database/library_management.sql` > **Import**.
4. Open `http://localhost/library_system/setup_check.php` - every row must say OK.
5. Open `http://localhost/library_system/`.

## Demo logins (login pages: `auth/login.php` for members, `auth/admin_login.php` for librarians)
| Role | Username | Password |
| --- | --- | --- |
| Librarian (admin) | `admin` or `librarian` | `admin123` |
| Member | `msantos`, `jdelacruz`, `areyes` ... | `member123` |
| Suspended member (cannot log in) | `cnavarro` | `member123` |

## How authentication works
* **Two login pages, one engine** (`src/helpers/auth.php`): members use `auth/login.php`, librarians use `auth/admin_login.php`. A correct password on the wrong page is refused, so a member can never enter the librarian area.
* **Registration** (`auth/register.php`) only ever creates **members**. Librarian accounts exist only in the database (never self-service).
* **Passwords** are stored with `password_hash()` (bcrypt) and checked with `password_verify()`. Plain passwords are never stored or logged.
* **Sessions**: new session ID at login, HttpOnly + SameSite cookies, 30-minute inactivity timeout, CSRF token on every form, logout is a POST.
* **Brute-force lock**: 5 wrong passwords lock that browser session for 5 minutes (`LOGIN_MAX_ATTEMPTS`, `LOGIN_LOCKOUT_SECONDS` in `config/config.php`).
* **Access control (default-deny)**: `includes/init.php` protects every file in `/admin` (librarians only) and `/member` (members only) automatically. Each request also re-checks that the account still exists, is active and keeps the same role.
* **SQL**: every query uses prepared statements. Output is escaped with `e()`.

## Settings
Everything configurable lives in `config/config.php` (database user/password, timezone, loan rules, debug mode).
Set `APP_DEBUG` to `false` and delete `setup_check.php` before final submission.

## Folder structure
```
library_system/
|-- index.php                  entry point: sends visitors to login or their dashboard
|-- setup_check.php            self-test page (development only)
|-- config/                    config.php (settings), database.php (db() PDO connection)
|-- includes/                  init.php (bootstrap), header.php, navbar.php, sidebar.php, footer.php, auth_guard.php, login_form.php
|-- src/
|   |-- helpers/               session.php, functions.php, validation.php, activity.php, auth.php
|   |-- models/                UserModel.php (more in later steps)
|   `-- dsa/                   Queue, Stack, LinkedList, BST, sorting, searching (later steps)
|-- auth/                      login.php (member), admin_login.php (librarian), register.php, logout.php
|-- admin/                     librarian pages (books, categories, members, borrowing, returns, reservations, transactions, logs, dsa_lab)
|-- member/                    member pages
|-- assets/                    css/ (base, layout, components, auth), js/ (app.js, auth.js), img/
|-- database/                  library_management.sql
|-- tests/, docs/
```
`config/`, `includes/`, `src/`, `database/`, `docs/` and `tests/` contain an `.htaccess` that blocks direct browser access.

## Page template (every new page follows this)
```php
<?php
require_once __DIR__ . '/../includes/init.php';   // adjust ../ to the folder depth (admin/books/ needs ../../)
require_role('admin');                            // or 'member' / require_login()
$pageTitle = 'Books'; $activeMenu = 'books';
// $pageStyles = ['css/books.css']; $pageScripts = ['js/books.js'];   // optional per-page files
include BASE_PATH . '/includes/header.php';
?>
... page content ...
<?php include BASE_PATH . '/includes/footer.php'; ?>
```

## Coding rules used everywhere
* Print database/user text only through `e()`. Build links with `url()` and assets with `asset()`.
* Every `<form method="post">` contains `<?= csrf_field() ?>`; every POST handler starts with `csrf_verify()`.
* All SQL uses `db()` with prepared statements (`prepare` + `execute`), never string concatenation.
* Messages to the next page: `flash_set('success'|'error'|'warning'|'info', '...')`.

## Setup test checklist (run all before moving to the next step)
| # | Do this | Expected result |
| --- | --- | --- |
| 1 | Open `setup_check.php` | Green "All checks passed". Rows: PHP, extensions, folder name, session, time zone, DB connection, server version, 8 tables, book copy rule, assets, folders |
| 2 | Refresh `setup_check.php` twice | The session row's visit counter goes up each time |
| 3 | Click **Preview as Librarian** | Admin dashboard with sidebar; tiles show **42** titles, **12** members, **11** active loans, **4** pending requests |
| 4 | Look at the sidebar | Only "Dashboard" is clickable; other items are greyed with "soon" |
| 5 | Open `setup_check.php`, click **Preview as Member** | Member dashboard (Maria Angelica Santos) showing **3** books currently borrowed |
| 6 | While signed in as the member, open `/library_system/admin/dashboard.php` | Redirected to the member dashboard with a red "no permission" message |
| 7 | Click **Logout** | Login page with a green "You have been logged out." message |
| 8 | Signed out, open `/library_system/admin/dashboard.php` | Redirected to login with "Please log in to continue." |
| 9 | Make the browser window narrower than 900 px | A menu button appears; it opens and closes the sidebar |
| 10 | Open `/library_system/config/config.php` in the browser | "403 Forbidden" |
| 11 | Stop MySQL in XAMPP, reload `setup_check.php` | Database row is red with the hint "Start MySQL in the XAMPP Control Panel". Start MySQL again |

## Troubleshooting
| Problem | Fix |
| --- | --- |
| CSS missing / links 404 | Folder is not at `htdocs/library_system`; rename it, or set `BASE_URL_OVERRIDE` in `config/config.php` |
| "Unknown database" | Import `database/library_management.sql` (step 3 above) |
| "Access denied for user" | Check `DB_USER` / `DB_PASS` in `config/config.php` |
| Import fails near CHECK / GENERATED | XAMPP is too old; install XAMPP 8.x |
| MySQL will not start (port 3306 busy) | Stop the other MySQL service, or change the port in XAMPP and in `DB_PORT` |


## Step 4 test checklist (authentication)
| # | Do this | Expected result |
| --- | --- | --- |
| 1 | Open `setup_check.php` | All OK, including "Active librarian account" and "Dev preview folder removed" |
| 2 | Register: submit the empty form | Red messages under every required field, nothing is sent |
| 3 | Register with weak data: password `abcdefgh`, mismatched confirm, bad student number `24-1` | Specific messages under each field |
| 4 | Register using an existing username `msantos`, student number `2024-00001` or email `admin@library.example.edu` | "already taken / already registered" messages |
| 5 | Register a valid new student | Redirect to member login with a green success message. In phpMyAdmin: new rows in `users` (role member, hash starts with `$2y$`), `members`, and `activity_logs` |
| 6 | Log in as the new student | Member dashboard, name and "Member" badge in the top bar |
| 7 | Log in as `msantos` / `member123` | Member dashboard showing 3 books |
| 8 | Wrong password 5 times | Attempts-left message, then a 5-minute lock message |
| 9 | Librarian login `admin` / `admin123` | Librarian dashboard (42 / 12 / 11 / 4). A new `login` row appears in `activity_logs` |
| 10 | Use `msantos` on the Librarian page, and `admin` on the Member page | Refused with a message pointing to the right login page |
| 11 | Log in as `cnavarro` / `member123` | "This account is inactive" |
| 12 | Logged out: open `admin/dashboard.php` and `member/dashboard.php` directly | Sent to the login page with "Please log in to continue." |
| 13 | Logged in as a member: open `admin/dashboard.php` | Back to the member dashboard with a red permission message |
| 14 | Logged in as a librarian: open `member/dashboard.php` | Back to the librarian dashboard with a red permission message |
| 15 | Open `/admin/books/`, `/includes/header.php`, `/config/config.php` | Blocked (403 or "Direct access not allowed"), no file listing |
| 16 | Click Logout, then press the browser Back button | Login page with "logged out"; Back does not show the dashboard |
| 17 | While logged in, set that user's `status` to `inactive` in phpMyAdmin and refresh | Logged out on the next click. Set the status back to `active` afterwards |


## Step 5: admin dashboard, books and categories
**Database change:** `books` gets a `description` column. Fresh install: re-import `database/library_management.sql` (resets data). Existing data: run `database/migrations/step5_add_book_description.sql` in phpMyAdmin.

New/changed files: `admin/dashboard.php`, `admin/books/{index,add,edit,delete}.php`, `admin/categories/{index,edit,delete}.php`, `includes/{book_form,category_form}.php`, `src/models/{BookModel,CategoryModel,DashboardModel}.php`, `src/helpers/validation.php` (book/category rules appended), `assets/css/admin.css`, `assets/js/books.js`.

Rules: Book ID is optional on Add (blank = automatic) and cannot change later; ISBN is 10/13 digits with a valid check digit; a book cannot be deleted while any loan, borrow request or reservation refers to it; a category cannot be deleted while books use it; on Edit, available copies can never exceed total minus copies on loan or held for pickup.
The search box on Books is plain SQL filtering. The manual Searching Algorithm for ITC 104 is NOT done yet (later step, `src/dsa/`).

| # | Do this | Expected |
| --- | --- | --- |
| 1 | Log in at `auth/admin_login.php` (admin / admin123) | Dashboard: 101 total copies (42 titles), 89 available, 11 borrowed, 12 members, 4 pending requests, 3 pending reservations, 10 recent activities |
| 2 | Books > Add Book, fill the form | Green "added" message; row appears; new entry in Recent Activities |
| 3 | Add again with the same ISBN, or same Book ID | Red message under the field; nothing saved |
| 4 | Search "orwell" (Search by Title, author or ISBN); search Book ID 7; search "zzz" | 2 results; The Hobbit; "No books match your search" |
| 5 | Filter category and availability | Table narrows; Clear resets |
| 6 | Edit a book, save | Green "updated" message |
| 7 | Delete a book that has loans | Delete button is greyed out |
| 8 | Delete a new test book | Confirm dialog, then it is removed |
| 9 | Categories: add, edit, delete "Self-Help" | Works; categories with books have Delete greyed out |
| 10 | Log in as a member and open `admin/books/index.php` | Redirected with a permission message |
