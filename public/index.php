<?php
/**
 * Entry point — redirect to login or dashboard
 */
require_once dirname(__DIR__) . '/includes/auth.php';

if (isLoggedIn()) {
    redirectByRole(currentUser()['role']);
}

header('Location: ' . APP_URL . '/public/login.php');
exit;
