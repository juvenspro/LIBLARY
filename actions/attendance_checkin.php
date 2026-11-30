<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

$campus = $_SESSION['campus'] ?? '';
$user_id = (int)($_SESSION['user_id'] ?? 0);
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function attendance_json_or_redirect(bool $isAjax, array $payload, string $redirect): void
{
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode($payload);
    } else {
        header('Location: ' . $redirect);
    }
    exit();
}

function attendance_sql_value(mysqli $conn, $value): string
{
    if ($value === null || $value === '') {
        return 'NULL';
    }
    return "'" . mysqli_real_escape_string($conn, (string)$value) . "'";
}

function attendance_log_error(Throwable $e): void
{
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    @file_put_contents(
        $logDir . '/attendance_errors.log',
        date('c') . ' - ' . $e->getMessage() . PHP_EOL,
        FILE_APPEND
    );
}

$attender_type = trim($_POST['attender_type'] ?? '');
$full_name = trim($_POST['full_name'] ?? '');
$action = trim($_POST['action'] ?? '');
$computer_code = trim($_POST['computer_code'] ?? '');
$nfc_uid = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', trim($_POST['nfc_uid'] ?? '')));

try {
    // -------------------- NFC CHECK-IN / CHECK-OUT --------------------
    if ($nfc_uid !== '') {
        if ($action === '') {
            attendance_json_or_redirect(
                $isAjax,
                ['success' => false, 'error' => 'missing_action', 'message' => 'Please select a library activity before checking in.'],
                '../public/attendance.php?error=missing_fields'
            );
        }

        $uidSql = mysqli_real_escape_string($conn, $nfc_uid);
        $student_result = mysqli_query($conn, "SELECT * FROM students WHERE nfc_uid='$uidSql' AND status='active' LIMIT 1");

        if (!$student_result || mysqli_num_rows($student_result) !== 1) {
            attendance_json_or_redirect(
                $isAjax,
                ['success' => false, 'error' => 'nfc_not_found', 'message' => 'NFC card is not registered to an active student.'],
                '../public/attendance.php?error=nfc_not_found'
            );
        }

        $student = mysqli_fetch_assoc($student_result);
        $campusSql = mysqli_real_escape_string($conn, $campus);

        // If there is an open visit for this card at this campus, the next tap closes it.
        $check_result = mysqli_query(
            $conn,
            "SELECT id FROM attendance
             WHERE nfc_uid='$uidSql' AND checkout_time IS NULL AND campus='$campusSql'
             ORDER BY id DESC LIMIT 1"
        );

        if ($check_result && mysqli_num_rows($check_result) > 0) {
            $attendance_row = mysqli_fetch_assoc($check_result);
            $att_id = (int)$attendance_row['id'];
            mysqli_query($conn, "UPDATE attendance SET checkout_time=NOW() WHERE id=$att_id");

            $res = mysqli_query($conn, "SELECT * FROM attendance WHERE id=$att_id");
            $att_row = $res ? mysqli_fetch_assoc($res) : null;

            attendance_json_or_redirect(
                $isAjax,
                ['success' => true, 'action' => 'checked_out', 'name' => $student['full_name'], 'attendance' => $att_row],
                '../public/attendance.php?nfc_action=checked_out&name=' . urlencode($student['full_name'])
            );
        }

        // New NFC visit. recorded_by is used when the database supports it.
        $columns = [
            'attender_type', 'full_name', 'reg_number', 'faculty', 'action', 'computer_code',
            'checkin_time', 'campus', 'nfc_uid', 'student_id'
        ];
        $values = [
            "'Student'",
            attendance_sql_value($conn, $student['full_name'] ?? ''),
            attendance_sql_value($conn, $student['reg_number'] ?? ''),
            attendance_sql_value($conn, $student['faculty'] ?? ''),
            attendance_sql_value($conn, $action),
            attendance_sql_value($conn, $computer_code),
            'NOW()',
            attendance_sql_value($conn, $campus),
            attendance_sql_value($conn, $nfc_uid),
            (string)(int)$student['id']
        ];

        if (db_column_exists($conn, 'attendance', 'recorded_by')) {
            $columns[] = 'recorded_by';
            $values[] = (string)$user_id;
        }

        $insert_sql = 'INSERT INTO attendance (`' . implode('`,`', $columns) . '`) VALUES (' . implode(',', $values) . ')';
        mysqli_query($conn, $insert_sql);

        $insert_id = mysqli_insert_id($conn);
        $res = mysqli_query($conn, "SELECT * FROM attendance WHERE id=" . (int)$insert_id);
        $att_row = $res ? mysqli_fetch_assoc($res) : null;

        attendance_json_or_redirect(
            $isAjax,
            [
                'success' => true,
                'action' => 'checked_in',
                'name' => $student['full_name'],
                'attendance' => $att_row,
                'student' => $student
            ],
            '../public/attendance.php?nfc_action=checked_in&name=' . urlencode($student['full_name'])
        );
    }

    // -------------------- MANUAL CHECK-IN --------------------
    if ($attender_type === '' || $full_name === '' || $action === '') {
        attendance_json_or_redirect(
            $isAjax,
            ['success' => false, 'error' => 'missing_fields', 'message' => 'Required fields are missing.'],
            '../public/attendance.php?error=missing_fields'
        );
    }

    $reg_number = null;
    $faculty = null;
    $visitor_id = null;
    $phone_number = null;
    $occupation = null;
    $occupation_other = null;
    $lecturer_category = null;
    $national_id = null;

    if ($attender_type === 'Student') {
        $reg_number = trim($_POST['reg_number'] ?? '');
        $faculty = trim($_POST['faculty'] ?? '');
    } elseif ($attender_type === 'Lecturer') {
        $lecturer_category = trim($_POST['lecturer_category'] ?? '');
        $national_id = trim($_POST['national_id'] ?? '');
    } elseif ($attender_type === 'Staff') {
        $national_id = trim($_POST['national_id'] ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');
    } elseif ($attender_type === 'Visitor') {
        $visitor_id = trim($_POST['visitor_id'] ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');
        $occupation = trim($_POST['occupation'] ?? '');
        $occupation_other = trim($_POST['occupation_other'] ?? '');
        if ($occupation === 'Other' && $occupation_other !== '') {
            $occupation = $occupation_other;
            $occupation_other = null;
        }
    } elseif ($attender_type === 'Other') {
        $visitor_id = trim($_POST['other_identifier'] ?? '');
        $phone_number = trim($_POST['other_tel'] ?? '');
    }

    $columns = [
        'attender_type', 'full_name', 'reg_number', 'faculty', 'lecturer_category', 'national_id',
        'visitor_id', 'phone_number', 'occupation', 'occupation_other', 'action', 'computer_code',
        'checkin_time', 'campus'
    ];
    $values = [
        attendance_sql_value($conn, $attender_type),
        attendance_sql_value($conn, $full_name),
        attendance_sql_value($conn, $reg_number),
        attendance_sql_value($conn, $faculty),
        attendance_sql_value($conn, $lecturer_category),
        attendance_sql_value($conn, $national_id),
        attendance_sql_value($conn, $visitor_id),
        attendance_sql_value($conn, $phone_number),
        attendance_sql_value($conn, $occupation),
        attendance_sql_value($conn, $occupation_other),
        attendance_sql_value($conn, $action),
        attendance_sql_value($conn, $computer_code),
        'NOW()',
        attendance_sql_value($conn, $campus)
    ];

    if (db_column_exists($conn, 'attendance', 'recorded_by')) {
        $columns[] = 'recorded_by';
        $values[] = (string)$user_id;
    }

    $sql = 'INSERT INTO attendance (`' . implode('`,`', $columns) . '`) VALUES (' . implode(',', $values) . ')';
    mysqli_query($conn, $sql);

    $insert_id = mysqli_insert_id($conn);
    $res = mysqli_query($conn, "SELECT * FROM attendance WHERE id=" . (int)$insert_id);
    $att_row = $res ? mysqli_fetch_assoc($res) : null;

    attendance_json_or_redirect(
        $isAjax,
        ['success' => true, 'message' => 'Attendance recorded', 'attendance' => $att_row],
        '../public/attendance.php?success=1'
    );
} catch (Throwable $e) {
    attendance_log_error($e);
    attendance_json_or_redirect(
        $isAjax,
        ['success' => false, 'error' => 'database_error', 'message' => 'Attendance could not be saved. Please retry.'],
        '../public/attendance.php?error=database'
    );
}
?>
