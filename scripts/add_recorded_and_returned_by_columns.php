<?php
/**
 * Migration Script: Add recorded_by and returned_by columns to book_lending table
 * Run this once to update the database schema
 */

require "../config/db.php";

echo "<h2>Database Migration: Adding tracking columns</h2>";

// Check if columns already exist
$result = mysqli_query($conn, "SELECT COUNT(*) as c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='book_lending' AND COLUMN_NAME='recorded_by'");
$has_recorded_by = mysqli_fetch_assoc($result)['c'] > 0;

$result = mysqli_query($conn, "SELECT COUNT(*) as c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='book_lending' AND COLUMN_NAME='returned_by'");
$has_returned_by = mysqli_fetch_assoc($result)['c'] > 0;

$result = mysqli_query($conn, "SELECT COUNT(*) as c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='book_lending' AND COLUMN_NAME='item_type'");
$has_item_type = mysqli_fetch_assoc($result)['c'] > 0;

$result = mysqli_query($conn, "SELECT COUNT(*) as c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='book_lending' AND COLUMN_NAME='computer_code'");
$has_computer_code = mysqli_fetch_assoc($result)['c'] > 0;

$result = mysqli_query($conn, "SELECT COUNT(*) as c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='book_lending' AND COLUMN_NAME='computer_type'");
$has_computer_type = mysqli_fetch_assoc($result)['c'] > 0;

// Add recorded_by column
if (!$has_recorded_by) {
    echo "<p>Adding <strong>recorded_by</strong> column...</p>";
    if (mysqli_query($conn, "ALTER TABLE book_lending ADD COLUMN recorded_by INT DEFAULT NULL AFTER national_id")) {
        echo "✓ <strong>recorded_by</strong> column added successfully<br>";
    } else {
        echo "✗ Error adding recorded_by: " . mysqli_error($conn) . "<br>";
    }
} else {
    echo "✓ <strong>recorded_by</strong> column already exists<br>";
}

// Add returned_by column
if (!$has_returned_by) {
    echo "<p>Adding <strong>returned_by</strong> column...</p>";
    if (mysqli_query($conn, "ALTER TABLE book_lending ADD COLUMN returned_by INT DEFAULT NULL AFTER recorded_by")) {
        echo "✓ <strong>returned_by</strong> column added successfully<br>";
    } else {
        echo "✗ Error adding returned_by: " . mysqli_error($conn) . "<br>";
    }
} else {
    echo "✓ <strong>returned_by</strong> column already exists<br>";
}

// Add item_type column
if (!$has_item_type) {
    echo "<p>Adding <strong>item_type</strong> column...</p>";
    if (mysqli_query($conn, "ALTER TABLE book_lending ADD COLUMN item_type VARCHAR(50) DEFAULT 'Book' AFTER returned_by")) {
        echo "✓ <strong>item_type</strong> column added successfully<br>";
    } else {
        echo "✗ Error adding item_type: " . mysqli_error($conn) . "<br>";
    }
} else {
    echo "✓ <strong>item_type</strong> column already exists<br>";
}

// Add computer_code column
if (!$has_computer_code) {
    echo "<p>Adding <strong>computer_code</strong> column...</p>";
    if (mysqli_query($conn, "ALTER TABLE book_lending ADD COLUMN computer_code VARCHAR(50) DEFAULT NULL AFTER item_type")) {
        echo "✓ <strong>computer_code</strong> column added successfully<br>";
    } else {
        echo "✗ Error adding computer_code: " . mysqli_error($conn) . "<br>";
    }
} else {
    echo "✓ <strong>computer_code</strong> column already exists<br>";
}

// Add computer_type column
if (!$has_computer_type) {
    echo "<p>Adding <strong>computer_type</strong> column...</p>";
    if (mysqli_query($conn, "ALTER TABLE book_lending ADD COLUMN computer_type VARCHAR(100) DEFAULT NULL AFTER computer_code")) {
        echo "✓ <strong>computer_type</strong> column added successfully<br>";
    } else {
        echo "✗ Error adding computer_type: " . mysqli_error($conn) . "<br>";
    }
} else {
    echo "✓ <strong>computer_type</strong> column already exists<br>";
}

echo "<p style='margin-top: 20px; padding: 10px; background: #e8f5e9; border-left: 4px solid #4caf50;'>";
echo "<strong>Migration Complete!</strong><br>";
echo "All required columns have been added or already exist in the book_lending table.<br>";
echo "From now on, all book issues will record who the librarian is, and all returns will record who received the book.";
echo "</p>";

mysqli_close($conn);
?>
