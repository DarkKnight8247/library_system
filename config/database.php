<?php
/**
 * config/database.php
 * One reusable PDO connection for the whole app.
 * Usage anywhere:   $rows = db()->query('SELECT * FROM books')->fetchAll();
 *                   $st = db()->prepare('SELECT * FROM books WHERE book_id = ?'); $st->execute([$id]);
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

function db(): PDO
{
    static $pdo = null;               // created once, reused afterwards
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // errors throw exceptions
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows come back as arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
    ]);

    // Make MySQL's NOW()/CURDATE() agree with PHP's date().
    $pdo->exec("SET time_zone = '" . DB_TIMEZONE_OFFSET . "'");

    return $pdo;
}
