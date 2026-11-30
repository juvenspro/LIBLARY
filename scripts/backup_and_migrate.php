<?php
// Backup book_lending table to SQL file and then perform safe migration to add recorded_by/returned_by if missing.
// Usage: php scripts/backup_and_migrate.php  OR open in browser at /scripts/backup_and_migrate.php
// IMPORTANT: Ensure webserver/PHP has permission to write to scripts/ directory.

require __DIR__ . '/../config/db.php';
// Require authentication and restrict to superadmin
require __DIR__ . '/../includes/auth.php';
if (!function_exists('isSuperAdmin') || !isSuperAdmin()) {
    echo "Access denied. Only superadmin can run this script.";
    exit();
}

function error($msg) {
    echo "ERROR: $msg\n";
    exit(1);
}

// 1) Backup
$timestamp = date('Ymd_His');
$backupFile = __DIR__ . "/backup_book_lending_{$timestamp}.sql";

// Get CREATE TABLE statement
$res = mysqli_query($conn, "SHOW CREATE TABLE book_lending");
if (!$res) error('Unable to get CREATE TABLE: ' . mysqli_error($conn));
$row = mysqli_fetch_assoc($res);
$createSql = $row['Create Table'] ?? null;
if (!$createSql) error('CREATE TABLE statement missing');

$fp = fopen($backupFile, 'w');
if (!$fp) error('Cannot open backup file for writing: ' . $backupFile);

fwrite($fp, "-- Backup of book_lending table\n");
fwrite($fp, "-- Generated: " . date('c') . "\n\n");
fwrite($fp, $createSql . ";\n\n");

// Dump rows as INSERTs in batches
$select = mysqli_query($conn, "SELECT * FROM book_lending");
if (!$select) error('Failed to select data: ' . mysqli_error($conn));

while ($r = mysqli_fetch_assoc($select)) {
    $cols = array_keys($r);
    $vals = array_map(function($v) use ($conn) {
        if (is_null($v)) return 'NULL';
        return "'" . mysqli_real_escape_string($conn, $v) . "'";
    }, array_values($r));
    $line = "INSERT INTO book_lending (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', $vals) . ");\n";
    fwrite($fp, $line);
}

fclose($fp);
echo "Backup written to: $backupFile\n";

// 2) Migration - add recorded_by / returned_by if missing
function runQuery($conn, $sql) {
    $res = mysqli_query($conn, $sql);
    if ($res === false) {
        echo "SQL ERROR: " . mysqli_error($conn) . "\nSQL: $sql\n";
        return false;
    }
    return true;
}

$needed = [];
$checks = ['recorded_by' => "ADD COLUMN recorded_by INT NULL AFTER campus", 'returned_by' => "ADD COLUMN returned_by INT NULL AFTER recorded_by"];

foreach ($checks as $col => $alterFragment) {
    $q = "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'book_lending' AND COLUMN_NAME = '" . mysqli_real_escape_string($conn, $col) . "'";
    $r = mysqli_fetch_assoc(mysqli_query($conn, $q));
    if (!$r) {
        error('Failed to check column ' . $col);
    }
    if (intval($r['c']) === 0) {
        $needed[$col] = $alterFragment;
    } else {
        echo "Column exists: $col\n";
    }
}

if (empty($needed)) {
    echo "No migration needed.\n";
    exit(0);
}

// Perform ALTERs in order
if (isset($needed['recorded_by'])) {
    echo "Adding column recorded_by...\n";
    $sql = "ALTER TABLE book_lending " . $needed['recorded_by'];
    if (!runQuery($conn, $sql)) error('Failed to add recorded_by');
    echo "Added recorded_by\n";
}

if (isset($needed['returned_by'])) {
    echo "Adding column returned_by...\n";
    $sql = "ALTER TABLE book_lending " . $needed['returned_by'];
    if (!runQuery($conn, $sql)) error('Failed to add returned_by');
    echo "Added returned_by\n";
}

echo "Migration completed.\n";

?>