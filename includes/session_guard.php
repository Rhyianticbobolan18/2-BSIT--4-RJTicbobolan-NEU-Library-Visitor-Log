<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

const ADMIN_SESSION_TIMEOUT = 1800; // 30 minutes

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

if (isset($_SESSION['admin_last_activity']) && (time() - $_SESSION['admin_last_activity']) > ADMIN_SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    header("Location: login.php?expired=1");
    exit();
}

$_SESSION['admin_last_activity'] = time();
