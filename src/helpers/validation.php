<?php
/**
 * src/helpers/validation.php
 * Server-side input reading and the registration rules.
 * (The browser also checks these in assets/js/auth.js, but the server NEVER trusts the browser.)
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

/** Read a text value from an array (e.g. $_POST). Arrays or missing keys become '' (blocks "name[]=x" tricks). */
function input_str(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? $value : '';
}

function post_str(string $key): string
{
    return input_str($_POST, $key);
}

/** Character length (UTF-8 aware when mbstring is available). */
function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function str_sub(string $s, int $start, int $length): string
{
    return function_exists('mb_substr')
        ? mb_substr($s, $start, $length, 'UTF-8')
        : substr($s, $start, $length);
}

function is_valid_iso_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && $date->format('Y-m-d') === $value
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
}

/** Trim and collapse repeated spaces. Invalid UTF-8 becomes '' (then fails the "required" rule). */
function clean_text(string $s): string
{
    $r = preg_replace('/\s+/u', ' ', $s);
    return trim($r ?? '');
}

/** HTML for one field's server-side error message (or '' when there is none). */
function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="form-error">' . e($errors[$key]) . '</div>' : '';
}

/** CSS classes for an input: adds the red border when the field has an error. */
function field_class(array $errors, string $key): string
{
    return 'form-control' . (isset($errors[$key]) ? ' is-invalid' : '');
}

/**
 * Validate the member registration form.
 * Returns [ $clean, $errors ]:  $clean = trimmed values (never contains passwords),
 *                               $errors = ['field' => 'message', ...]  (empty array = valid).
 * Duplicate checks (username / email / student number) need the database, so register.php does those.
 */
function validate_registration(array $in): array
{
    $clean = [
        'full_name'  => clean_text(input_str($in, 'full_name')),
        'student_no' => trim(input_str($in, 'student_no')),
        'email'      => strtolower(trim(input_str($in, 'email'))),
        'username'   => trim(input_str($in, 'username')),
        'course'     => clean_text(input_str($in, 'course')),
        'year_level' => trim(input_str($in, 'year_level')),
        'contact_no' => trim(input_str($in, 'contact_no')),
    ];
    $password = input_str($in, 'password');
    $confirm  = input_str($in, 'password_confirm');
    $err = [];

    // Full name: 2-100 characters, letters / spaces / . ' -
    $len = str_len($clean['full_name']);
    if ($len === 0) {
        $err['full_name'] = 'Full name is required.';
    } elseif ($len < 2 || $len > 100) {
        $err['full_name'] = 'Full name must be 2 to 100 characters.';
    } elseif (!preg_match('/^\p{L}[\p{L} .\'\-]*$/u', $clean['full_name'])) {
        $err['full_name'] = 'Use letters, spaces, periods, apostrophes and hyphens only.';
    }

    // Student number: same format as the sample data, e.g. 2024-00001
    if ($clean['student_no'] === '') {
        $err['student_no'] = 'Student number is required.';
    } elseif (!preg_match('/^\d{4}-\d{5}$/', $clean['student_no'])) {
        $err['student_no'] = 'Use the format YYYY-NNNNN, for example 2024-00123.';
    }

    // Email
    if ($clean['email'] === '') {
        $err['email'] = 'Email is required.';
    } elseif (strlen($clean['email']) > 100
        || !filter_var($clean['email'], FILTER_VALIDATE_EMAIL)
        || strpos(substr(strrchr($clean['email'], '@'), 1), '.') === false) {
        $err['email'] = 'Enter a valid email address (maximum 100 characters).';
    }

    // Username: 4-30 characters, letters / digits / underscore / dot
    if ($clean['username'] === '') {
        $err['username'] = 'Username is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $clean['username'])) {
        $err['username'] = 'Username must be 4 to 30 characters: letters, numbers, underscore or dot.';
    }

    // Course
    $len = str_len($clean['course']);
    if ($len === 0) {
        $err['course'] = 'Course is required.';
    } elseif ($len < 2 || $len > 100) {
        $err['course'] = 'Course must be 2 to 100 characters.';
    }

    // Year level: 1-6
    if ($clean['year_level'] === '') {
        $err['year_level'] = 'Select your year level.';
    } elseif (!ctype_digit($clean['year_level']) || (int) $clean['year_level'] < 1 || (int) $clean['year_level'] > 6) {
        $err['year_level'] = 'Year level must be between 1 and 6.';
    }

    // Contact number: optional
    if ($clean['contact_no'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $clean['contact_no'])) {
        $err['contact_no'] = 'Enter a valid contact number (7 to 20 digits; + - ( ) and spaces allowed).';
    }

    // Password
    $bytes = strlen($password);
    if ($password === '') {
        $err['password'] = 'Password is required.';
    } elseif ($bytes < PASSWORD_MIN_LENGTH) {
        $err['password'] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    } elseif ($bytes > PASSWORD_MAX_LENGTH) {
        $err['password'] = 'Password must not be longer than ' . PASSWORD_MAX_LENGTH . ' characters.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $err['password'] = 'Password must contain at least one letter and one number.';
    } elseif (strcasecmp($password, $clean['username']) === 0 || strcasecmp($password, $clean['student_no']) === 0) {
        $err['password'] = 'Password must not be the same as your username or student number.';
    }

    if ($confirm === '') {
        $err['password_confirm'] = 'Please confirm your password.';
    } elseif (!hash_equals($password, $confirm)) {
        $err['password_confirm'] = 'Passwords do not match.';
    }

    return [$clean, $err];
}

// =============================================================================================
//  STEP 5: book and category validation (server side - the browser checks are only a convenience)
// =============================================================================================

/** True when $digits (digits only) is a valid ISBN-10 or ISBN-13 including its check digit. */
function isbn_checksum_ok(string $digits): bool
{
    $n = strlen($digits);
    if ($n === 13) {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $digits[$i] * ($i % 2 === 0 ? 1 : 3);
        }
        return ((10 - $sum % 10) % 10) === (int) $digits[12];
    }
    if ($n === 10) {
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += (int) $digits[$i] * (10 - $i);
        }
        return $sum % 11 === 0;
    }
    return false;
}

/**
 * Validate the add/edit book form.
 *   $mode      'add' or 'edit'
 *   $heldCopies  edit only: copies that are on loan or held for pickup (the shelf can never have fewer than that missing)
 * Returns [ $clean, $errors ]. Duplicate Book ID / ISBN checks need the database: see BookModel::duplicateErrors().
 */
function validate_book(array $in, string $mode, int $heldCopies = 0): array
{
    $clean = [
        'book_id'          => trim(input_str($in, 'book_id')),
        'isbn'             => preg_replace('/[\s-]+/', '', input_str($in, 'isbn')) ?? '',
        'title'            => clean_text(input_str($in, 'title')),
        'author'           => clean_text(input_str($in, 'author')),
        'category_id'      => trim(input_str($in, 'category_id')),
        'publisher'        => clean_text(input_str($in, 'publisher')),
        'year_published'   => trim(input_str($in, 'year_published')),
        'total_copies'     => trim(input_str($in, 'total_copies')),
        'available_copies' => trim(input_str($in, 'available_copies')),
        'shelf_location'   => clean_text(input_str($in, 'shelf_location')),
        'description'      => trim(str_replace("\r\n", "\n", input_str($in, 'description'))),
    ];
    $err = [];

    // Book ID: only on "add", optional (blank = let MySQL number it)
    if ($mode === 'add' && $clean['book_id'] !== '') {
        if (!ctype_digit($clean['book_id']) || strlen($clean['book_id']) > 9 || (int) $clean['book_id'] < 1) {
            $err['book_id'] = 'Book ID must be a positive whole number (or leave it blank for automatic numbering).';
        }
    }

    // ISBN: digits only, 10 or 13 long, valid check digit (the database stores digits only)
    if ($clean['isbn'] === '') {
        $err['isbn'] = 'ISBN is required.';
    } elseif (!ctype_digit($clean['isbn']) || !in_array(strlen($clean['isbn']), [10, 13], true)) {
        $err['isbn'] = 'ISBN must be 10 or 13 digits (hyphens are fine). An ISBN-10 ending in X is not supported.';
    } elseif (!isbn_checksum_ok($clean['isbn'])) {
        $err['isbn'] = 'This ISBN has an invalid check digit. Please re-check it.';
    }

    // Title / author / publisher / shelf / description
    $len = str_len($clean['title']);
    if ($len === 0)       { $err['title'] = 'Book title is required.'; }
    elseif ($len > 200)   { $err['title'] = 'Title must not be longer than 200 characters.'; }

    $len = str_len($clean['author']);
    if ($len === 0)       { $err['author'] = 'Author is required.'; }
    elseif ($len > 255)   { $err['author'] = 'Author must not be longer than 255 characters.'; }

    if (str_len($clean['publisher']) > 150)      { $err['publisher'] = 'Publisher must not be longer than 150 characters.'; }
    if (str_len($clean['shelf_location']) > 30)  { $err['shelf_location'] = 'Shelf location must not be longer than 30 characters.'; }
    if (str_len($clean['description']) > 2000)   { $err['description'] = 'Description must not be longer than 2000 characters.'; }

    // Category (existence is checked in the page with CategoryModel::exists)
    if ($clean['category_id'] === '') {
        $err['category_id'] = 'Select a category.';
    } elseif (!ctype_digit($clean['category_id']) || (int) $clean['category_id'] < 1) {
        $err['category_id'] = 'Select a valid category.';
    }

    // Publication year: 1000 .. next year (the database allows 1000-2100)
    $maxYear = (int) date('Y') + 1;
    if ($clean['year_published'] === '') {
        $err['year_published'] = 'Publication year is required.';
    } elseif (!ctype_digit($clean['year_published']) || (int) $clean['year_published'] < 1000 || (int) $clean['year_published'] > $maxYear) {
        $err['year_published'] = 'Enter a valid year between 1000 and ' . $maxYear . '.';
    }

    // Copies: total is a positive whole number; available is 0..total
    $total = null;
    if ($clean['total_copies'] === '') {
        $err['total_copies'] = 'Total copies is required.';
    } elseif (!ctype_digit($clean['total_copies']) || (int) $clean['total_copies'] < 1 || (int) $clean['total_copies'] > 1000) {
        $err['total_copies'] = 'Total copies must be a whole number from 1 to 1000.';
    } else {
        $total = (int) $clean['total_copies'];
        if ($mode === 'edit' && $total < $heldCopies) {
            $err['total_copies'] = 'Total copies cannot be lower than the ' . $heldCopies . ' copies currently on loan or held for pickup.';
            $total = null;
        }
    }

    if ($clean['available_copies'] === '') {
        $err['available_copies'] = 'Available copies is required.';
    } elseif (!ctype_digit($clean['available_copies']) || strlen($clean['available_copies']) > 4) {
        $err['available_copies'] = 'Available copies must be a whole number (0 or more).';
    } elseif ($total !== null) {
        $available = (int) $clean['available_copies'];
        if ($available > $total) {
            $err['available_copies'] = 'Available copies cannot be more than total copies (' . $total . ').';
        } elseif ($mode === 'edit' && $available > $total - $heldCopies) {
            $err['available_copies'] = 'Only ' . ($total - $heldCopies) . ' copies can be on the shelf: ' . $heldCopies . ' are on loan or held for pickup.';
        }
    }

    return [$clean, $err];
}

/** Validate the category form. Returns [ $clean, $errors ]. The duplicate-name check is in the page (needs the database). */
function validate_category(array $in): array
{
    $clean = [
        'name'        => clean_text(input_str($in, 'name')),
        'description' => clean_text(input_str($in, 'description')),
    ];
    $err = [];

    $len = str_len($clean['name']);
    if ($len === 0) {
        $err['name'] = 'Category name is required.';
    } elseif ($len < 2 || $len > 80) {
        $err['name'] = 'Category name must be 2 to 80 characters.';
    } elseif (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} &,.\'\/()\-]*$/u', $clean['name'])) {
        $err['name'] = 'Use letters, numbers, spaces and & , . \' / ( ) - only.';
    }

    if (str_len($clean['description']) > 255) {
        $err['description'] = 'Description must not be longer than 255 characters.';
    }

    return [$clean, $err];
}
