<?php
/**
 * includes/init.php  -  THE bootstrap file. Every page starts with ONE line:
 *
 *     require_once __DIR__ . '/../includes/init.php';      (page one folder deep)
 *     require_once __DIR__ . '/../../includes/init.php';   (page two folders deep)
 *
 * It loads settings, database function, helpers, models and the auth guard, sends security
 * headers, starts the session and applies the role rules for /admin and /member.
 * (The database is only contacted when a page actually calls db().)
 */
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/src/helpers/session.php';
require_once BASE_PATH . '/src/helpers/functions.php';
require_once BASE_PATH . '/src/helpers/validation.php';
require_once BASE_PATH . '/src/helpers/activity.php';
require_once BASE_PATH . '/src/dsa/Queue.php';
require_once BASE_PATH . '/src/dsa/Stack.php';
require_once BASE_PATH . '/src/dsa/LinkedList.php';
require_once BASE_PATH . '/src/dsa/BinarySearchTree.php';
require_once BASE_PATH . '/src/dsa/SortingAlgorithms.php';
require_once BASE_PATH . '/src/dsa/SearchingAlgorithms.php';
require_once BASE_PATH . '/src/models/UserModel.php';
require_once BASE_PATH . '/src/models/BookModel.php';
require_once BASE_PATH . '/src/models/CategoryModel.php';
require_once BASE_PATH . '/src/models/DashboardModel.php';
require_once BASE_PATH . '/src/models/MemberModel.php';
require_once BASE_PATH . '/src/models/LendingModel.php';
require_once BASE_PATH . '/src/models/ActivityModel.php';
require_once BASE_PATH . '/src/helpers/auth.php';
require_once BASE_PATH . '/includes/auth_guard.php';

set_exception_handler('lms_exception_handler');

// Security headers + never cache pages (so the Back button cannot show a page after logout).
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

start_secure_session();
enforce_session_timeout();
enforce_area_access();
