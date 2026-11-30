<?php
require "../includes/auth.php";
if (!isSuperAdmin()) {
    http_response_code(403);
    exit('Access denied.');
}
require "../config/db.php";

$checks = [
    ['attendance', 'recorded_by'],
    ['book_lending', 'recorded_by'],
    ['book_lending', 'returned_by'],
    ['book_lending', 'item_type'],
    ['book_lending', 'computer_code'],
    ['book_lending', 'computer_type'],
    ['students', 'photo'],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Library Database Repair</title>
<style>
body{font-family:Arial,sans-serif;background:#f5f7fa;padding:30px;color:#223}
.card{max-width:800px;margin:auto;background:#fff;padding:25px;border-radius:12px;box-shadow:0 4px 14px rgba(0,0,0,.08)}
table{width:100%;border-collapse:collapse;margin-top:20px}th,td{padding:12px;border-bottom:1px solid #e5e7eb;text-align:left}.ok{color:#15803d;font-weight:bold}.bad{color:#b91c1c;font-weight:bold}a{display:inline-block;margin-top:20px;color:#0645ad}
</style>
</head>
<body>
<div class="card">
<h2>Database Compatibility Check</h2>
<p>The application has attempted to repair all columns required by attendance, reports, book returns and student photos.</p>
<table>
<tr><th>Table</th><th>Column</th><th>Status</th></tr>
<?php foreach ($checks as [$table, $column]): $ok = db_column_exists($conn, $table, $column); ?>
<tr>
<td><?= htmlspecialchars($table) ?></td>
<td><?= htmlspecialchars($column) ?></td>
<td class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'OK' : 'MISSING' ?></td>
</tr>
<?php endforeach; ?>
</table>
<a href="../public/superadmin/dashboard.php">← Back to dashboard</a>
</div>
</body>
</html>
