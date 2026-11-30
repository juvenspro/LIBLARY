<?php
session_start();
require "../config/db.php";

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../public/login.php?error=1");
    exit();
}

// Get form data
$campus = mysqli_real_escape_string($conn, $_POST['campus']);
$password = $_POST['password'];

// Validate inputs
if (empty($campus) || empty($password)) {
    header("Location: ../public/login.php?error=1");
    exit();
}

// Hash password with MD5 (as per requirement)
$hashed_password = md5($password);

// Query user from database (campus + password)
$sql = "SELECT * FROM users WHERE campus = '$campus' AND password = '$hashed_password'";
$result = mysqli_query($conn, $sql);

if (!$result) {
    // Database error
    header("Location: ../public/login.php?error=1");
    exit();
}

if (mysqli_num_rows($result) == 1) {
    $row = mysqli_fetch_assoc($result);
    
    // Store user info in session
    $_SESSION['user_id'] = $row['id'];
    $_SESSION['username'] = $row['username'];
    $_SESSION['full_name'] = $row['full_name'];
    $_SESSION['campus'] = $row['campus'];
    $_SESSION['role'] = $row['role'];
    $_SESSION['last_activity'] = time();
    
    // Set mobile device flag
    $_SESSION['is_mobile'] = false;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $mobile_keywords = array('Android', 'iPhone', 'iPad', 'iPod', 'BlackBerry', 'Windows Phone', 'Mobile', 'Tablet');
    foreach ($mobile_keywords as $keyword) {
        if (stripos($user_agent, $keyword) !== false) {
            $_SESSION['is_mobile'] = true;
            break;
        }
    }
    
    // Redirect based on role
    if ($row['role'] == 'superadmin') {
        header("Location: ../public/superadmin/dashboard.php");
    } else {
        header("Location: ../public/dashboard.php");
    }
    exit();
    
} else {
    // Invalid credentials
    header("Location: ../public/login.php?error=1");
    exit();
}

// Close connection
mysqli_close($conn);
?>