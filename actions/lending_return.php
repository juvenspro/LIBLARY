<?php
require "../includes/auth.php";
require "../config/db.php";

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$campus = $_SESSION['campus'] ?? '';
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$today = date("Y-m-d");

if ($id <= 0 || $campus === '') {
    header("Location: ../pages/returns.php?msg=invalid");
    exit();
}

try {
    // Only modify an active lending record from the current campus.
    $idSql = (int)$id;
    $campusSql = mysqli_real_escape_string($conn, $campus);

    if (db_column_exists($conn, 'book_lending', 'returned_by') && $user_id > 0) {
        $sql = "UPDATE book_lending
                SET date_returned='$today', returned_by=$user_id
                WHERE id=$idSql AND campus='$campusSql' AND date_returned IS NULL";
    } else {
        // Graceful fallback for a database account that cannot run ALTER TABLE.
        $sql = "UPDATE book_lending
                SET date_returned='$today'
                WHERE id=$idSql AND campus='$campusSql' AND date_returned IS NULL";
    }

    mysqli_query($conn, $sql);

    if (mysqli_affected_rows($conn) > 0) {
        header("Location: ../pages/returns.php?msg=returned");
    } else {
        header("Location: ../pages/returns.php?msg=not_found");
    }
} catch (Throwable $e) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    @file_put_contents(
        $logDir . '/return_errors.log',
        date('c') . " - Return failed for id=$id: " . $e->getMessage() . PHP_EOL,
        FILE_APPEND
    );
    header("Location: ../pages/returns.php?msg=error");
}
exit();
?>
