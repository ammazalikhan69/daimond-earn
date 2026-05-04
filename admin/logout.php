<?php
require_once __DIR__ . '/../includes/config.php';
session_unset();
session_destroy();
redirect('/admin/login.php');
