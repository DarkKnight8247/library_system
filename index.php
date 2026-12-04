<?php
/** index.php  -  entry point: send each visitor to the right place. */
require_once __DIR__ . '/includes/init.php';

if (is_logged_in()) {
    redirect(dashboard_path_for(user_role()));
}
redirect('auth/login.php');
