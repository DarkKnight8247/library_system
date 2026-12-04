<?php
/** auth/admin_login.php  -  LIBRARIAN / administrator login. */
require_once __DIR__ . '/../includes/init.php';
guest_only();

$portal = 'admin';
[$loginError, $identifier] = process_login_post($portal);   // redirects to the dashboard on success

$pageTitle   = 'Librarian Login';
$layout      = 'guest';
$pageStyles  = ['css/auth.css'];
$pageScripts = ['js/auth.js'];
include BASE_PATH . '/includes/header.php';
include BASE_PATH . '/includes/login_form.php';
include BASE_PATH . '/includes/footer.php';
