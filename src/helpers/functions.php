<?php
/**
 * src/helpers/functions.php
 * Small reusable helpers used by every page.
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

/** Escape text before printing it in HTML (prevents XSS). ALWAYS use on user/database data. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a URL inside the project:  url('admin/dashboard.php')  ->  /library_system/admin/dashboard.php */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** URL of a file in /assets with a cache-busting version:  asset('css/base.css') */
function asset(string $path): string
{
    $file = BASE_PATH . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return BASE_URL . '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

/** Redirect to a project path (or a full URL) and stop the script. */
function redirect(string $path): void
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function format_date(?string $date, string $format = 'M d, Y'): string
{
    return $date ? date($format, strtotime($date)) : '—';
}

function format_datetime(?string $dt): string
{
    return $dt ? date('M d, Y g:i A', strtotime($dt)) : '—';
}

function format_money($amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

/** Friendly error page for any uncaught exception (registered in includes/init.php). */
function lms_exception_handler(Throwable $e): void
{
    error_log('[LMS] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }

    $title = ($e instanceof PDOException) ? 'Database error' : 'Something went wrong';
    $hint  = '';
    if ($e instanceof PDOException) {
        $msg = $e->getMessage();
        if (strpos($msg, '[2002]') !== false)      { $hint = 'MySQL is not running. Open the XAMPP Control Panel and click Start next to MySQL.'; }
        elseif (strpos($msg, '[1049]') !== false)  { $hint = 'The database does not exist yet. Import database/library_management.sql in phpMyAdmin.'; }
        elseif (strpos($msg, '[1045]') !== false)  { $hint = 'Wrong MySQL username or password. Check DB_USER and DB_PASS in config/config.php.'; }
        elseif (strpos($msg, "Unknown column 'description'") !== false) { $hint = 'The books table needs the new description column. Import database/library_management.sql again, or run database/migrations/step5_add_book_description.sql in phpMyAdmin.'; }
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>' . e($title) . '</title>'
       . '<style>body{font-family:system-ui,Arial,sans-serif;background:#f3f5f9;color:#1f2937;margin:0;padding:3rem 1rem}'
       . '.box{max-width:640px;margin:auto;background:#fff;border-left:5px solid #c0392b;border-radius:8px;padding:1.5rem 2rem;box-shadow:0 2px 10px rgba(0,0,0,.08)}'
       . 'code{background:#f1f3f7;padding:2px 6px;border-radius:4px;word-break:break-word}</style></head><body><div class="box">'
       . '<h2 style="margin-top:0">' . e($title) . '</h2>';
    if ($hint !== '') {
        echo '<p><strong>' . e($hint) . '</strong></p>';
    }
    if (APP_DEBUG) {
        echo '<p>Details (visible because APP_DEBUG is true):</p><p><code>' . e($e->getMessage()) . '</code></p>';
    } else {
        echo '<p>Please try again later or contact the librarian.</p>';
    }
    echo '</div></body></html>';
}
