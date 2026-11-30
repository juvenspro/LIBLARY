<?php
session_start();
require "../config/db.php";

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

// Get attendance ID
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$campus = $_SESSION['campus'];

// Validate ID
if ($id <= 0) {
    header("Location: ../public/attendance.php?error=invalid_id");
    exit();
}

// Check if attendance record exists and belongs to current campus
$check_sql = "SELECT id FROM attendance WHERE id = $id AND campus = '$campus'";
$check_result = mysqli_query($conn, $check_sql);

if (mysqli_num_rows($check_result) == 0) {
    header("Location: ../public/attendance.php?error=not_found");
    exit();
}

// Update checkout time
$sql = "UPDATE attendance SET checkout_time = NOW() WHERE id = $id AND campus = '$campus'";

if (mysqli_query($conn, $sql)) {
    header("Location: ../public/attendance.php?checked_out=1");
} else {
    header("Location: ../public/attendance.php?error=checkout_failed");
}

// Close connection
mysqli_close($conn);
?>