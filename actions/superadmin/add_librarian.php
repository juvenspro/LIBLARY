<?php
session_start();
require "../../config/db.php";

// Check authentication and superadmin role
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../public/login.php");
    exit();
}

if ($_SESSION['role'] != 'superadmin') {
    header("Location: ../../public/dashboard.php?error=access_denied");
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../public/superadmin/librarians.php?error=invalid_request");
    exit();
}

// Get form data
$username = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
$password = mysqli_real_escape_string($conn, $_POST['password'] ?? '');
$full_name = mysqli_real_escape_string($conn, $_POST['full_name'] ?? '');
$campus = mysqli_real_escape_string($conn, $_POST['campus'] ?? '');

// Validate required fields
if (empty($username) || empty($password) || empty($full_name) || empty($campus)) {
    header("Location: ../../public/superadmin/librarians.php?error=missing_fields");
    exit();
}

// Check if username already exists
$check_sql = "SELECT id FROM users WHERE username = '$username'";
$check_result = mysqli_query($conn, $check_sql);

if (mysqli_num_rows($check_result) > 0) {
    header("Location: ../../public/superadmin/librarians.php?error=duplicate_username");
    exit();
}

// Hash password with MD5
$hashed_password = md5($password);

// Insert new librarian
$sql = "INSERT INTO users (username, password, full_name, campus, role) 
        VALUES ('$username', '$hashed_password', '$full_name', '$campus', 'campus_admin')";

if (mysqli_query($conn, $sql)) {
    header("Location: ../../public/superadmin/librarians.php?success=1&librarian=" . urlencode($full_name));
} else {
    header("Location: ../../public/superadmin/librarians.php?error=database");
}

// Close connection
mysqli_close($conn);
?>