<?php
require_once __DIR__ . '/includes/config.php';

if (isLoggedIn()) {
    logActivity($_SESSION['user_id'], 'logout', 'User logged out');
}
logoutUser();
redirect('/login.php');
