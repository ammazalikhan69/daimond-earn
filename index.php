<?php
require_once __DIR__ . '/includes/config.php';

if (isLoggedIn()) {
    redirect('/dashboard.php');
} elseif (isAdminLoggedIn()) {
    redirect('/admin/index.php');
} else {
    redirect('/login.php');
}
