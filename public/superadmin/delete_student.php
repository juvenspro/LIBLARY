<?php
require "../../includes/auth.php";
require "../../config/db.php";

if (!isSuperAdmin()) {
    header('Location: ../dashboard.php');
    exit();
}

$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$studentId || $studentId < 1) {
    header('Location: students.php?deleted=0&error=invalid_student');
    exit();
}

$photoPath = null;

try {
    mysqli_begin_transaction($conn);

    $studentStmt = mysqli_prepare($conn, 'SELECT nfc_uid, photo FROM students WHERE id = ? FOR UPDATE');
    mysqli_stmt_bind_param($studentStmt, 'i', $studentId);
    mysqli_stmt_execute($studentStmt);
    $studentResult = mysqli_stmt_get_result($studentStmt);
    $student = mysqli_fetch_assoc($studentResult);
    mysqli_stmt_close($studentStmt);

    if (!$student) {
        mysqli_rollback($conn);
        header('Location: students.php?deleted=0&error=not_found');
        exit();
    }

    // Keep historical attendance, but remove its link to the deleted student.
    $attendanceStmt = mysqli_prepare($conn, 'UPDATE attendance SET student_id = NULL WHERE student_id = ?');
    mysqli_stmt_bind_param($attendanceStmt, 'i', $studentId);
    mysqli_stmt_execute($attendanceStmt);
    mysqli_stmt_close($attendanceStmt);

    $deleteStmt = mysqli_prepare($conn, 'DELETE FROM students WHERE id = ?');
    mysqli_stmt_bind_param($deleteStmt, 'i', $studentId);
    mysqli_stmt_execute($deleteStmt);
    mysqli_stmt_close($deleteStmt);

    mysqli_commit($conn);
    $photoPath = $student['photo'] ?? null;
} catch (Throwable $e) {
    @mysqli_rollback($conn);
    error_log('Student deletion failed: ' . $e->getMessage());
    header('Location: students.php?deleted=0&error=database');
    exit();
}

if ($photoPath && strpos($photoPath, 'uploads/students/') === 0) {
    $absolutePhotoPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photoPath);
    if (is_file($absolutePhotoPath)) {
        @unlink($absolutePhotoPath);
    }
}

header('Location: students.php?deleted=1');
exit();
