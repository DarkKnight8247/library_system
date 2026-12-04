<?php
/**
 * setup_check.php  -  open http://localhost/library_system/setup_check.php
 * Verifies PHP, extensions, session, database, tables, assets and folders.
 * Only works while APP_DEBUG is true. Delete it before final submission.
 */
require_once __DIR__ . '/includes/init.php';

if (!APP_DEBUG) {
    http_response_code(404);
    exit('Not found.');
}

$checks = [];   // each: [label, status ok|warn|fail, detail]
$add = function (string $label, string $status, string $detail) use (&$checks) {
    $checks[] = [$label, $status, $detail];
};

// 1. PHP version and extensions
$add('PHP version', version_compare(PHP_VERSION, '7.4.0', '>=') ? 'ok' : 'fail', PHP_VERSION . ' (needs 7.4 or newer)');
foreach (['pdo', 'pdo_mysql', 'session', 'json'] as $ext) {
    $add("Extension: $ext", extension_loaded($ext) ? 'ok' : 'fail', extension_loaded($ext) ? 'loaded' : 'missing - enable it in php.ini');
}
$add('Extension: mbstring', extension_loaded('mbstring') ? 'ok' : 'warn', extension_loaded('mbstring') ? 'loaded' : 'recommended');

// 2. Paths
$add('BASE_PATH (disk)', 'ok', BASE_PATH);
$add('BASE_URL (browser)', 'ok', BASE_URL === '' ? '(site root)' : BASE_URL);
$add('Folder name safe for URLs', preg_match('#^[A-Za-z0-9_\-/]*$#', BASE_URL) ? 'ok' : 'fail',
     preg_match('#^[A-Za-z0-9_\-/]*$#', BASE_URL) ? 'no spaces or special characters'
     : 'rename the project folder to library_system (no spaces) - current URL path: ' . BASE_URL);

// 3. Session
$_SESSION['setup_visits'] = ($_SESSION['setup_visits'] ?? 0) + 1;
$add('Session', session_status() === PHP_SESSION_ACTIVE ? 'ok' : 'fail',
     'ID ' . substr(session_id(), 0, 8) . '... | page visits stored in this session: ' . $_SESSION['setup_visits'] . ' (refresh: it should increase)');

// 4. Time zone
$add('Time zone', 'ok', date_default_timezone_get() . ' | PHP time: ' . date('Y-m-d H:i:s'));

// 5. Database connection
$dbOk = false;
try {
    $pdo = db();
    $ver = $pdo->query('SELECT VERSION()')->fetchColumn();
    $add('Database connection', 'ok', 'Connected to "' . DB_NAME . '" on ' . DB_HOST . ':' . DB_PORT . ' (server ' . $ver . ')');
    $dbOk = true;

    // The schema uses CHECK constraints and generated columns: MySQL 8.0.16+ or MariaDB 10.2.1+ (XAMPP 8.x ships MariaDB 10.4+).
    $cleanVer = preg_replace('/^5\.5\.5-/', '', (string) $ver);
    $isMaria  = stripos($cleanVer, 'mariadb') !== false;
    $verNum   = preg_match('/^(\d+)\.(\d+)\.(\d+)/', $cleanVer, $vm) ? ((int) $vm[1] * 10000 + (int) $vm[2] * 100 + (int) $vm[3]) : 0;
    $verOk    = $verNum >= ($isMaria ? 100201 : 80016);
    $add('Database server version', $verOk ? 'ok' : 'fail',
         ($isMaria ? 'MariaDB ' : 'MySQL ') . $cleanVer . ($verOk ? '' : ' is too old - install a newer XAMPP (8.x) so CHECK constraints and generated columns work'));

    $dbTime = $pdo->query('SELECT NOW()')->fetchColumn();
    $diff = abs(strtotime($dbTime) - time());
    $add('MySQL time matches PHP', $diff < 120 ? 'ok' : 'warn', 'MySQL time: ' . $dbTime);
} catch (PDOException $ex) {
    $hint = strpos($ex->getMessage(), '[1049]') !== false ? ' -> Import database/library_management.sql in phpMyAdmin.'
          : (strpos($ex->getMessage(), '[2002]') !== false ? ' -> Start MySQL in the XAMPP Control Panel.'
          : (strpos($ex->getMessage(), '[1045]') !== false ? ' -> Check DB_USER / DB_PASS in config/config.php.' : ''));
    $add('Database connection', 'fail', $ex->getMessage() . $hint);
}

// 6. Tables
if ($dbOk) {
    foreach (['users', 'members', 'categories', 'books', 'borrow_requests', 'transactions', 'reservations', 'activity_logs'] as $table) {
        try {
            $n = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
            $add("Table: $table", 'ok', $n . ' row(s)');
        } catch (PDOException $ex) {
            $add("Table: $table", 'fail', 'missing - re-import database/library_management.sql');
        }
    }
}

// 6b. Sample-data integrity: available_copies = total - borrowed loans - ready reservations
if ($dbOk) {
    try {
        $bad = (int) $pdo->query(
            "SELECT COUNT(*) FROM books b
              WHERE CAST(b.available_copies AS SIGNED) <>
                    CAST(b.total_copies AS SIGNED)
                    - (SELECT COUNT(*) FROM transactions t  WHERE t.book_id = b.book_id AND t.status = 'borrowed')
                    - (SELECT COUNT(*) FROM reservations r  WHERE r.book_id = b.book_id AND r.status = 'ready')"
        )->fetchColumn();
        $add('Book copy rule', $bad === 0 ? 'ok' : 'warn', $bad === 0 ? 'available_copies matches loans and held reservations for every book' : $bad . ' book(s) do not match - re-import the SQL file');
    } catch (PDOException $ex) {
        $add('Book copy rule', 'warn', 'could not run: ' . $ex->getMessage());
    }
}

// 6c. Authentication readiness
if ($dbOk) {
    $admins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'")->fetchColumn();
    $add('Active librarian account', $admins > 0 ? 'ok' : 'fail', $admins > 0 ? $admins . ' active administrator account(s)' : 'none found - re-import database/library_management.sql');
}
$add('Password hashing (bcrypt)', defined('PASSWORD_BCRYPT') && function_exists('password_hash') ? 'ok' : 'fail', 'password_hash() is available');
$add('Dev preview folder removed', is_dir(BASE_PATH . '/dev') ? 'warn' : 'ok', is_dir(BASE_PATH . '/dev') ? 'delete the /dev folder (it bypasses login)' : 'not present');

// 7. Asset files
foreach (['css/base.css', 'css/layout.css', 'css/components.css', 'css/auth.css', 'js/app.js', 'js/auth.js'] as $f) {
    $add("Asset: $f", is_file(BASE_PATH . '/assets/' . $f) ? 'ok' : 'fail', is_file(BASE_PATH . '/assets/' . $f) ? 'found' : 'missing');
}

// 8. Folders
$folders = ['config', 'includes', 'auth', 'admin', 'member', 'src/dsa', 'src/models', 'src/helpers',
            'assets/css', 'assets/js', 'assets/img', 'database', 'tests', 'docs'];
$missing = array_filter($folders, fn($d) => !is_dir(BASE_PATH . '/' . $d));
$add('Project folders', $missing ? 'fail' : 'ok', $missing ? 'missing: ' . implode(', ', $missing) : count($folders) . ' required folders found');

$fails = count(array_filter($checks, fn($c) => $c[1] === 'fail'));
$warns = count(array_filter($checks, fn($c) => $c[1] === 'warn'));

$pageTitle = 'Setup Check';
$layout    = 'guest';
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header"><h1>Setup Check</h1></div>

<?php if ($fails === 0): ?>
    <div class="alert alert-success"><span><strong>All checks passed.</strong> The project is set up correctly<?= $warns ? " ($warns warning)" : '' ?>.</span></div>
<?php else: ?>
    <div class="alert alert-error"><span><strong><?= $fails ?> check(s) failed.</strong> Fix the red items below, then refresh this page.</span></div>
<?php endif; ?>

<div class="card">
    <ul class="check-list">
<?php foreach ($checks as [$label, $status, $detail]): ?>
        <li>
            <span class="check-status"><span class="badge badge-<?= $status === 'ok' ? 'success' : ($status === 'warn' ? 'warning' : 'danger') ?>"><?= strtoupper($status) ?></span></span>
            <span class="check-label"><?= e($label) ?></span>
            <span class="check-detail"><?= e($detail) ?></span>
        </li>
<?php endforeach; ?>
    </ul>
</div>

<div class="card">
    <h2>Next</h2>
    <p class="muted">The setup is verified. Open a login page to use the system.</p>
    <a class="btn btn-primary" href="<?= e(url('auth/login.php')) ?>">Member login</a>
    <a class="btn btn-secondary" href="<?= e(url('auth/admin_login.php')) ?>">Librarian login</a>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
