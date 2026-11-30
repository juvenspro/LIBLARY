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
    header("Location: ../../public/superadmin/students.php?error=invalid_request");
    exit();
}

// Get form data
$nfc_uid = mysqli_real_escape_string($conn, $_POST['nfc_uid'] ?? '');
$full_name = mysqli_real_escape_string($conn, $_POST['full_name'] ?? '');
$reg_number = mysqli_real_escape_string($conn, $_POST['reg_number'] ?? '');
$faculty = mysqli_real_escape_string($conn, $_POST['faculty'] ?? '');
$campus = mysqli_real_escape_string($conn, $_POST['campus'] ?? '');
$registered_by = $_SESSION['user_id'];

// Validate required fields
if (empty($nfc_uid) || empty($full_name) || empty($reg_number) || empty($campus)) {
    header("Location: ../../public/superadmin/students.php?error=missing_fields");
    exit();
}

// Check if NFC UID already exists
$check_sql = "SELECT id FROM students WHERE nfc_uid = '$nfc_uid'";
$check_result = mysqli_query($conn, $check_sql);

if (mysqli_num_rows($check_result) > 0) {
    header("Location: ../../public/superadmin/students.php?error=duplicate_nfc");
    exit();
}

// Check if registration number already exists for same campus
$check_reg_sql = "SELECT id FROM students WHERE reg_number = '$reg_number' AND campus = '$campus'";
$check_reg_result = mysqli_query($conn, $check_reg_sql);

if (mysqli_num_rows($check_reg_result) > 0) {
    header("Location: ../../public/superadmin/students.php?error=duplicate_reg&campus=$campus");
    exit();
}

// Insert new student
$sql = "INSERT INTO students (nfc_uid, full_name, reg_number, faculty, campus, registered_by, status) 
        VALUES ('$nfc_uid', '$full_name', '$reg_number', '$faculty', '$campus', '$registered_by', 'active')";

if (mysqli_query($conn, $sql)) {
    // Log the registration
    $log_sql = "INSERT INTO nfc_sessions (nfc_uid, action, session_data) 
                VALUES ('$nfc_uid', 'register_student', 'Student registered: $full_name ($reg_number)')";
    mysqli_query($conn, $log_sql);
    
    header("Location: ../../public/superadmin/students.php?success=1&student=" . urlencode($full_name));
} else {
    header("Location: ../../public/superadmin/students.php?error=database");
}

// Close connection
mysqli_close($conn);
?>