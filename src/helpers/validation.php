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
