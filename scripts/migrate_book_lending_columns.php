<?php
// Safe migration: add recorded_by and returned_by columns to book_lending if missing
// Usage: run from browser or CLI while your AMPPS/Apache+MySQL server is running.
// IMPORTANT: Backup the `book_lending` table or database before running.

require __DIR__ . '/../config/db.php';

function runQuery($conn, $sql) {
    $res = mysqli_query($conn, $sql);
    if ($res === false) {
        echo "ERROR: " . mysqli_error($conn) . "\nSQL: $sql\n";
        return false;
    }
    return true;
}

echo "Migration start: checking book_lending columns...\n\n";

$needed = [];
$checks = ['recorded_by' => "ADD COLUMN recorded_by INT NULL AFTER campus", 'returned_by' => "ADD COLUMN returned_by INT NULL AFTER recorded_by"];

foreach ($checks as $col => $alterFragment) {
    $q = "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'book_lending' AND COLUMN_NAME = '" . mysqli_real_escape_string($conn, $col) . "'";
    $r = mysqli_fetch_assoc(mysqli_query($conn, $q));
    if (!$r) {
        echo "Failed to check column $col\n";
        exit(1);
    }
    if (intval($r['c']) === 0) {
        $needed[$col] = $alterFragment;
    } else {
        echo "Column exists: $col\n";
    }
}

if (empty($needed)) {
    echo "Nothing to do. Both columns already exist.\n";
    exit(0);
}

// Execute ALTERs in order: recorded_by first (if present in list)
if (isset($needed['recorded_by'])) {
    echo "Adding column recorded_by...\n";
    $sql = "ALTER TABLE book_lending " . $needed['recorded_by'];
    if (!runQuery($conn, $sql)) exit(1);
    echo "Added recorded_by\n";
}

if (isset($needed['returned_by'])) {
    echo "Adding column returned_by...\n";
    $sql = "ALTER TABLE book_lending " . $needed['returned_by'];
    if (!runQuery($conn, $sql)) exit(1);
    echo "Added returned_by\n";
}

// Optionally show the new columns
echo "\nFinal column check:\n";
$res = mysqli_query($conn, "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'book_lending' AND COLUMN_NAME IN ('recorded_by','returned_by')");
while ($row = mysqli_fetch_assoc($res)) {
    echo " - " . $row['COLUMN_NAME'] . "\n";
}

echo "\nMigration completed.\n";

?>