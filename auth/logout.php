<?php
/**
 * auth/logout.php  -  ends the session. Only accepts a POST with a valid CSRF token
 * (the Logout button in the navbar), so another website cannot log a user out by linking here.
 */
require_once __DIR__ . '/../includes/init.php';

if (!is_post() || !csrf_verify()) {
    redirect(is_logged_in() ? dashboard_path_for(user_role()) : 'auth/login.php');
}

$wasAdmin = is_admin();
destroy_session();
start_secure_session();                         // fresh session just to carry the message
flash_set('success', 'You have been logged out.');
redirect($wasAdmin ? 'auth/admin_login.php' : 'auth/login.php');
