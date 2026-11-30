<?php
session_start();
require "../config/db.php";

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

// Check if this is an AJAX request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get NFC UID from POST data
$nfc_uid = mysqli_real_escape_string($conn, $_POST['nfc_uid'] ?? '');

if (empty($nfc_uid)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No NFC UID provided']);
    exit();
}

// Look up student by NFC UID
$student_sql = "SELECT * FROM students WHERE nfc_uid = '$nfc_uid'";
$student_result = mysqli_query($conn, $student_sql);

if (mysqli_num_rows($student_result) == 0) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => 'NFC card not registered. Please register student first.'
    ]);
    exit();
}

$student = mysqli_fetch_assoc($student_result);

// Check if student is already checked in (for current campus)
$campus = $_SESSION['campus'];
$check_sql = "SELECT id, action, checkin_time FROM attendance WHERE nfc_uid = '$nfc_uid' AND checkout_time IS NULL AND campus = '$campus'";
$check_result = mysqli_query($conn, $check_sql);

$is_checked_in = mysqli_num_rows($check_result) > 0;
$attendance_record = null;

if ($is_checked_in) {
    $attendance_record = mysqli_fetch_assoc($check_result);
}

// Prepare response
$response = [
    'success' => true,
    'student' => [
        'id' => $student['id'],
        'full_name' => $student['full_name'],
        'reg_number' => $student['reg_number'],
        'faculty' => $student['faculty'],
        'campus' => $student['campus'],
        'status' => $student['status']
    ],
    'is_checked_in' => $is_checked_in,
    'attendance_record' => $attendance_record,
    'message' => $is_checked_in ? 
        'Student is currently checked in. Auto checking out...' : 
        'Student found. Ready to check in.'
];

// Log the NFC scan
$log_sql = "INSERT INTO nfc_sessions (nfc_uid, action, device_info, session_data) 
            VALUES ('$nfc_uid', 'scan_lookup', '" . mysqli_real_escape_string($conn, $_SERVER['HTTP_USER_AGENT']) . "', 
            'Lookup for student: {$student['full_name']}')";
mysqli_query($conn, $log_sql);

header('Content-Type: application/json');
echo json_encode($response);

// Close connection
mysqli_close($conn);
?>