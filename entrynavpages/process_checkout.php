<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['checkout_uid']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['confirm_checkout'])) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['checkout_uid'];

$stmt = $conn->prepare("UPDATE history_logs SET time_out = CURTIME() WHERE user_identifier = ? AND date = CURDATE() AND time_out IS NULL");
$stmt->bind_param("s", $user_id);
$stmt->execute();

$_SESSION['checkout_success_uid'] = $user_id;
unset($_SESSION['checkout_uid']);
unset($_SESSION['checkout_info']);

header("Location: ../index.php?status=checkout_success");
exit();
