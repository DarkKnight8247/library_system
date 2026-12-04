<?php
/** auth/login.php  -  MEMBER login. (Librarians use auth/admin_login.php.) */
require_once __DIR__ . '/../includes/init.php';
guest_only();

$portal = 'member';
[$loginError, $identifier] = process_login_post($portal);   // redirects to the dashboard on success

$pageTitle   = 'Member Login';
$layout      = 'guest';
$pageStyles  = ['css/auth.css'];
$pageScripts = ['js/auth.js'];
include BASE_PATH . '/includes/header.php';
include BASE_PATH . '/includes/login_form.php';
include BASE_PATH . '/includes/footer.php';
