<?php
$host = getenv('DB_HOST') ?: '127.0.0.1';
$user = getenv('DB_USER') ?: '';
$pass = getenv('DB_PASS') ?: '';
$db   = "library_system";

/*
 * Keep MySQLi exceptions enabled so genuine database problems are visible to
 * the application, but catch connection/schema-repair errors below so users
 * do not see raw fatal errors in normal workflows.
 */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($host, $user, $pass, $db);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    die("Database connection failed. Please make sure MySQL is running and the library_system database exists.");
}

/** Check whether a column exists in the current database. */
if (!function_exists('db_column_exists')) {
    function db_column_exists(mysqli $conn, string $table, string $column): bool
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) {
            return false;
        }

        try {
            $tableEsc = mysqli_real_escape_string($conn, $table);
            $columnEsc = mysqli_real_escape_string($conn, $column);
            $sql = "SELECT COUNT(*) AS c
                    FROM INFORMATION_SCHEMA.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = '$tableEsc'
                      AND COLUMN_NAME = '$columnEsc'";
            $row = mysqli_fetch_assoc(mysqli_query($conn, $sql));
            return $row && (int)$row['c'] > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

/** Add a missing column without interrupting the application if ALTER is unavailable. */
if (!function_exists('db_ensure_column')) {
    function db_ensure_column(mysqli $conn, string $table, string $column, string $definition): bool
    {
        if (db_column_exists($conn, $table, $column)) {
            return true;
        }

        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) {
            return false;
        }

        try {
            mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            return db_column_exists($conn, $table, $column);
        } catch (Throwable $e) {
            // The application contains fallbacks for the tracking columns, so
            // do not break normal use if this database account lacks ALTER.
            $logDir = __DIR__ . '/../logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            @file_put_contents(
                $logDir . '/schema_repair.log',
                date('c') . " - Could not add $table.$column: " . $e->getMessage() . PHP_EOL,
                FILE_APPEND
            );
            return false;
        }
    }
}

/**
 * Keep an existing installation compatible with the current source code.
 * This repairs the older database dump that did not yet contain the staff
 * tracking, item-type and student-photo columns.
 */
if (!function_exists('db_repair_library_schema')) {
    function db_repair_library_schema(mysqli $conn): void
    {
        // Attendance: who recorded/checks in the visitor/student.
        db_ensure_column($conn, 'attendance', 'recorded_by', 'INT NULL AFTER `student_id`');

        // Lending: who issued/received an item and optional computer fields.
        db_ensure_column($conn, 'book_lending', 'recorded_by', 'INT NULL AFTER `campus`');
        db_ensure_column($conn, 'book_lending', 'returned_by', 'INT NULL AFTER `recorded_by`');
        db_ensure_column($conn, 'book_lending', 'item_type', "VARCHAR(50) NOT NULL DEFAULT 'Book' AFTER `returned_by`");
        db_ensure_column($conn, 'book_lending', 'computer_code', 'VARCHAR(50) NULL AFTER `item_type`');
        db_ensure_column($conn, 'book_lending', 'computer_type', 'VARCHAR(100) NULL AFTER `computer_code`');

        // Student registration/import supports an optional photo.
        db_ensure_column($conn, 'students', 'photo', 'VARCHAR(255) NULL AFTER `faculty`');
    }
}

db_repair_library_schema($conn);
?>
