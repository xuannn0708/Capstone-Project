<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

if (isset($_SESSION['log_id'])) {
    $conn = new mysqli("localhost", "root", "", "bluebook_db");
    $logout_time = date('Y-m-d H:i:s');
    $log_id = $_SESSION['log_id'];
    $stmt = $conn->prepare("UPDATE log SET logout_time = ? WHERE log_id = ?");
    $stmt->bind_param("si", $logout_time, $log_id);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

// Destroy session and redirect
session_unset();
session_destroy();
header("Location: login.php");
exit; 