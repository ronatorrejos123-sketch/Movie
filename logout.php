<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    logAdminAction($_SESSION['user_id'], 'logged out', 'user', $_SESSION['user_id']);
}

session_destroy();
redirect('/login.php');
