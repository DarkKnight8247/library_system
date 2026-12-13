<?php
/**
 * config/config.php
 * Central settings for the whole application. Change values HERE only.
 */

// ---- Application -------------------------------------------------------------
define('APP_NAME',       'Library Management System');
define('APP_SHORT_NAME', 'LibraryMS');
define('APP_VERSION',    '0.3.0 (admin dashboard and book management)');
define('APP_DEBUG',      true);            // true while developing; set false for final submission
define('APP_TIMEZONE',   'Asia/Manila');
define('DB_TIMEZONE_OFFSET', '+08:00');    // must match APP_TIMEZONE

// ---- Database (XAMPP defaults: user "root", empty password) -------------------
define('DB_HOST',    '127.0.0.1');
define('DB_PORT',    3306);
define('DB_NAME',    'library_management');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ---- Library rules (used by later modules) ------------------------------------
define('LOAN_DAYS',         7);      // days a book can be borrowed
define('FINE_PER_DAY',      5.00);   // pesos per overdue day
define('DEFAULT_MAX_LOANS', 3);      // books a member may borrow at once

// ---- Session --------------------------------------------------------------------
define('SESSION_NAME',    'LMS_SESSION');
define('SESSION_TIMEOUT', 1800);     // seconds of inactivity before auto logout (30 min)

// ---- Authentication --------------------------------------------------------------
define('LOGIN_MAX_ATTEMPTS',    5);      // wrong passwords allowed before a temporary lock
define('LOGIN_LOCKOUT_SECONDS', 300);    // length of that lock (5 minutes)
define('PASSWORD_MIN_LENGTH',   8);
define('PASSWORD_MAX_LENGTH',   72);     // bcrypt only uses the first 72 bytes of a password

// ---- Paths ----------------------------------------------------------------------
// BASE_PATH = folder on disk      (used by PHP include/require)
// BASE_URL  = folder in the URL   (used in links, CSS, JS, redirects)
define('BASE_PATH', str_replace('\\', '/', realpath(dirname(__DIR__))));

// Leave empty to auto-detect. Only set it if links break (e.g. '/library_system').
define('BASE_URL_OVERRIDE', '');

function lms_detect_base_url(): string
{
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($docRoot !== false) {
        $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
        if (stripos(BASE_PATH, $docRoot) === 0) {
            return rtrim(substr(BASE_PATH, strlen($docRoot)), '/');
        }
    }
    return '/library_system';   // fallback
}

define('BASE_URL', BASE_URL_OVERRIDE !== '' ? rtrim(BASE_URL_OVERRIDE, '/') : lms_detect_base_url());

// ---- PHP runtime ------------------------------------------------------------------
date_default_timezone_set(APP_TIMEZONE);

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
