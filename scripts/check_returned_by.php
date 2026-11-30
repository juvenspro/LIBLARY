<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/auth.php';
if (!function_exists('isSuperAdmin') || !isSuperAdmin()) {
    echo "Access denied. Only superadmin can run this check.";
    exit();
}

header('Content-Type: text/plain; charset=utf-8');
echo "Check `returned_by` column and recent lending records\n";
echo str_repeat('=',60) . "\n\n";

$col_q = "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'book_lending' AND COLUMN_NAME = 'returned_by'";
$col_r = mysqli_fetch_assoc(mysqli_query($conn, $col_q));
$exists = ($col_r && intval($col_r['c'])>0);

echo "returned_by column exists: " . ($exists ? 'YES' : 'NO') . "\n\n";

if ($exists) {
    // show last 20 lending rows with returned_by values (if any)
    $res = mysqli_query($conn, "SELECT id, borrower_name, book_title, date_borrowed, date_due, date_returned, returned_by FROM book_lending ORDER BY id DESC LIMIT 20");
    if (!$res) {
        echo "Failed to query book_lending: " . mysqli_error($conn) . "\n";
        exit();
    }

    echo str_pad('ID',6) . str_pad('Borrower',30) . str_pad('Book',30) . str_pad('Borrowed',12) . str_pad('Returned',12) . " ReturnedBy\n";
    echo str_repeat('-',110) . "\n";
    while ($r = mysqli_fetch_assoc($res)) {
        $rbName = '—';
        if (!empty($r['returned_by'])) {
            $u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT full_name FROM users WHERE id=" . intval($r['returned_by'])));
            if ($u && !empty($u['full_name'])) $rbName = $u['full_name'];
        }
        echo str_pad($r['id'],6) . str_pad(substr($r['borrower_name'],0,28),30) . str_pad(substr($r['book_title'],0,28),30) . str_pad(date('Y-m-d',strtotime($r['date_borrowed'])),12) . str_pad($r['date_returned'] ? date('Y-m-d',strtotime($r['date_returned'])) : '—',12) . " " . $rbName . "\n";
    }
} else {
    echo "Run the migration to add the column (use Backup & Migrate).\n";
}

?>