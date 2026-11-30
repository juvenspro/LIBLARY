<?php
require "../includes/auth.php";
require "../config/db.php";

if (!isSuperAdmin()) {
    header('Location: ../public/dashboard.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: ../public/superadmin/librarians.php?deleted=0&error=1');
    exit();
}

$id = (int)$_GET['id'];

// Ensure we're deleting a campus_admin only
$sql = "DELETE FROM users WHERE id = $id AND role = 'campus_admin'";
if (mysqli_query($conn, $sql)) {
    header('Location: ../public/superadmin/librarians.php?deleted=1');
    exit();
} else {
    header('Location: ../public/superadmin/librarians.php?deleted=0');
    exit();
}
