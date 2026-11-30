<?php
require "../config/db.php";
require "../includes/auth.php";

$campus = $_SESSION['campus'];

$name = mysqli_real_escape_string($conn, $_POST['name'] ?? '');
$type = mysqli_real_escape_string($conn, $_POST['type'] ?? '');
$item_type = mysqli_real_escape_string($conn, $_POST['item_type'] ?? 'Book');
$book_title = mysqli_real_escape_string($conn, $_POST['book_title'] ?? '');
$book_code = mysqli_real_escape_string($conn, $_POST['book_code'] ?? '');
$computer_type = mysqli_real_escape_string($conn, $_POST['computer_type'] ?? null);
$computer_code = mysqli_real_escape_string($conn, $_POST['computer_code'] ?? null);
$borrowed = mysqli_real_escape_string($conn, $_POST['borrowed'] ?? '');
$due = mysqli_real_escape_string($conn, $_POST['due'] ?? '');
$reg_number = mysqli_real_escape_string($conn, $_POST['reg_number'] ?? null);
$lecturer_category = mysqli_real_escape_string($conn, $_POST['lecturer_category'] ?? null);
$tel = mysqli_real_escape_string($conn, $_POST['tel'] ?? null);
$visitor_tel = mysqli_real_escape_string($conn, $_POST['visitor_tel'] ?? null);
$visitor_id = mysqli_real_escape_string($conn, $_POST['visitor_id'] ?? null);
$national_id = mysqli_real_escape_string($conn, $_POST['national_id'] ?? null);
$user_id = $_SESSION['user_id'];

// Save into DB with campus
// Check which columns exist in the table
$cols_query = mysqli_query($conn, "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='book_lending'");
$existing_cols = [];
while ($col = mysqli_fetch_assoc($cols_query)) {
    $existing_cols[$col['COLUMN_NAME']] = true;
}

// Build INSERT statement based on which columns exist
$cols = "borrower_name, borrower_type, reg_number, lecturer_category, tel, book_title, book_code, date_borrowed, date_due, campus, national_id, visitor_id, visitor_tel";
$vals = "'$name', '$type', '$reg_number', '$lecturer_category', '$tel', '$book_title', '$book_code', '$borrowed', '$due', '$campus', '$national_id', '$visitor_id', '$visitor_tel'";

// Add optional columns if they exist
if (isset($existing_cols['item_type'])) {
    $cols .= ", item_type";
    $vals .= ", '$item_type'";
}

if (isset($existing_cols['computer_type'])) {
    $cols .= ", computer_type";
    $vals .= ", " . ($computer_type ? "'$computer_type'" : "NULL");
}

if (isset($existing_cols['computer_code'])) {
    $cols .= ", computer_code";
    $vals .= ", " . ($computer_code ? "'$computer_code'" : "NULL");
}

if (isset($existing_cols['recorded_by'])) {
    $cols .= ", recorded_by";
    $vals .= ", " . intval($user_id);
}

$sql = "INSERT INTO book_lending ($cols) VALUES ($vals)";

if (mysqli_query($conn, $sql)) {
    header("Location: ../pages/lending.php?success=1");
    exit();
} else {
    echo "Error: " . mysqli_error($conn);
}
?>