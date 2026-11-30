<?php
require "../../includes/auth.php";
if (!isSuperAdmin()) { header('Location: ../dashboard.php'); exit(); }
require "../../config/db.php";

if (!isset($_GET['id'])) { header('Location: librarians.php'); exit(); }
$id = (int)$_GET['id'];

// Handle update
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_librarian'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $campus = mysqli_real_escape_string($conn, $_POST['campus']);
    $sql = "UPDATE users SET full_name='". $full_name ."', campus='". $campus ."' WHERE id = " . $id;
    if (!empty($_POST['password'])) {
        $pw = md5($_POST['password']);
        $sql = "UPDATE users SET full_name='".$full_name."', campus='".$campus."', password='".$pw."' WHERE id = " . $id;
    }
    mysqli_query($conn, $sql);
    header('Location: librarians.php?updated=1');
    exit();
}

$res = mysqli_query($conn, "SELECT * FROM users WHERE id = $id AND role = 'campus_admin'");
if (!$res || mysqli_num_rows($res) === 0) { header('Location: librarians.php'); exit(); }
$lib = mysqli_fetch_assoc($res);
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Edit Librarian</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;background:#f5f7fa;padding:20px}
        .box{max-width:720px;margin:30px auto;background:#fff;padding:20px;border-radius:8px}
        label{display:block;margin-top:10px;font-weight:600}
        input,select{width:100%;padding:10px;margin-top:6px;border:1px solid #ccc;border-radius:6px}
        .submit-btn{background:#0066cc;color:#fff;padding:10px 14px;border-radius:8px;border:none;margin-top:12px}
    </style>
</head>
<body>
    <div class="box">
        <h2>Edit Librarian: <?php echo htmlspecialchars($lib['username']); ?></h2>
        <form method="post">
            <label>Full name</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($lib['full_name']); ?>" required>
            <label>Campus</label>
            <select name="campus" required>
                <option value="kigali" <?php if($lib['campus']=='kigali') echo 'selected'; ?>>Kigali</option>
                <option value="nyanza" <?php if($lib['campus']=='nyanza') echo 'selected'; ?>>Nyanza</option>
                <option value="rwamagana" <?php if($lib['campus']=='rwamagana') echo 'selected'; ?>>Rwamagana</option>
            </select>
            <label>New password (leave blank to keep current)</label>
            <input type="password" name="password" placeholder="New password">
            <button type="submit" name="update_librarian" class="submit-btn">Save changes</button>
            <a href="librarians.php" style="margin-left:12px;color:#0066cc;text-decoration:none">Cancel</a>
        </form>
    </div>
    <?php include "../../includes/site_footer.php"; ?>
</body>
</html>
