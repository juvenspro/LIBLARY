<?php
require "../../includes/auth.php";

// Only superadmin can access
if (!isSuperAdmin()) {
    header("Location: ../dashboard.php");
    exit();
}
require "../../config/db.php";

// Handle form submission
$message = '';
$message_type = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_librarian'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $campus = mysqli_real_escape_string($conn, $_POST['campus']);
    
    // Check if username exists
    $check_sql = "SELECT id FROM users WHERE username = '$username'";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        $message = "❌ Username already exists! Choose another one.";
        $message_type = 'error';
    } else {
        // Hash password with MD5
        $hashed_password = md5($password);
        
        // Insert new librarian
        $sql = "INSERT INTO users (username, password, full_name, campus, role) 
                VALUES ('$username', '$hashed_password', '$full_name', '$campus', 'campus_admin')";
        
        if (mysqli_query($conn, $sql)) {
            $message = "✅ Librarian added successfully!";
            $message_type = 'success';
            
            // Clear form
            echo '<script>document.getElementById("librarianForm").reset();</script>';
        } else {
            $message = "❌ Error: " . mysqli_error($conn);
            $message_type = 'error';
        }
    }
}

// Handle password reset
if (isset($_GET['reset']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $new_password = bin2hex(random_bytes(12));
    $hashed_password = md5($new_password);
    
    $reset_sql = "UPDATE users SET password = '$hashed_password' WHERE id = $id";
    if (mysqli_query($conn, $reset_sql)) {
        $message = "✅ Password reset successful! New password: <strong>{$new_password}</strong>";
        $message_type = 'success';
    }
}

// Handle delete/update messages from actions
if (isset($_GET['deleted']) && $_GET['deleted'] == '1') {
    $message = '✅ Librarian deleted successfully.';
    $message_type = 'success';
}
if (isset($_GET['updated']) && $_GET['updated'] == '1') {
    $message = '✅ Librarian updated successfully.';
    $message_type = 'success';
}

// Get all librarians
$librarians_query = mysqli_query($conn, 
    "SELECT * FROM users WHERE role = 'campus_admin' ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Librarians | Superadmin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fa;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #003366, #004080);
            color: white;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .welcome h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .welcome p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .logout-btn {
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 8px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
        }
        
        .admin-nav {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .nav-btn {
            background: rgba(255,255,255,0.1);
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .nav-btn.active {
            background: rgba(255,255,255,0.2);
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .page-title {
            font-size: 28px;
            color: #003366;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e6ef;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Message Alert */
        .message-alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
        }
        
        .message-success {
            background: #e6f7e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }
        
        .message-error {
            background: #ffe6e6;
            color: #c62828;
            border-left: 4px solid #c62828;
        }
        
        /* Two Column Layout */
        .two-column {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 992px) {
            .two-column {
                grid-template-columns: 1fr;
            }
        }
        
        /* Add Librarian Form */
        .form-box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .form-title {
            color: #003366;
            margin-bottom: 20px;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #003366;
            font-weight: 600;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            border-color: #0066cc;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0,102,204,0.1);
        }
        
        .password-hint {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        /* Submit Button */
        .submit-btn {
            width: 100%;
            padding: 14px;
            background: #0066cc;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }
        
        .submit-btn:hover {
            background: #0055aa;
        }
        
        /* Librarians List */
        .librarians-list {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .search-box {
            display: flex;
            gap: 10px;
        }
        
        .search-box input {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            width: 250px;
        }
        
        .search-btn {
            padding: 10px 20px;
            background: #0066cc;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f0f4f8;
            color: #003366;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #e0e6ef;
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        
        tr:hover {
            background: #f9fbfd;
        }
        
        .campus-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .campus-kigali {
            background: #e6f0ff;
            color: #0066cc;
        }
        
        .campus-nyanza {
            background: #e6f7e6;
            color: #2e7d32;
        }
        
        .campus-rwamagana {
            background: #fff0e6;
            color: #f57c00;
        }
        
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        
        .reset-btn {
            background: #ffcc00;
            color: #333;
        }
        
        .reset-btn:hover {
            background: #ffb300;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #888;
        }
        
        .empty-state p {
            font-size: 16px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="admin-header">
        <div class="header-top">
            <div class="welcome">
                <h1>👑 Superadmin Dashboard</h1>
                <p>Librarian Management</p>
            </div>
            <a href="../logout.php" class="logout-btn">🚪 Logout</a>
        </div>
        
        <div class="admin-nav">
            <a href="dashboard.php" class="nav-btn">📊 Dashboard</a>
            <a href="students.php" class="nav-btn">👥 Students</a>
            <a href="librarians.php" class="nav-btn active">👨‍💼 Librarians</a>
            <a href="analytics.php" class="nav-btn">📈 Analytics</a>
            <a href="../dashboard.php" class="nav-btn">🏠 Main Dashboard</a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="container">
        <h1 class="page-title">👨‍💼 Campus Librarian Management</h1>
        <div style="margin-top:10px;margin-bottom:18px;display:flex;gap:10px;align-items:center;">
            <button id="runMigrateBtn" style="background:#0066cc;color:#fff;border:none;padding:8px 12px;border-radius:6px;cursor:pointer">⚙️ Database Compatibility Check</button>
            <small style="color:#666">Checks and repairs the columns required by attendance, reports, lending and student photos.</small>
        </div>
        
        <!-- Message Alert -->
        <?php if ($message): ?>
            <div class="message-alert message-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Two Column Layout -->
        <div class="two-column">
            <!-- Add Librarian Form -->
            <div class="form-box">
                <h2 class="form-title">➕ Add New Librarian</h2>
                <div style="font-size:13px;color:#666;margin-bottom:10px">You may add multiple librarians for the same campus. Usernames are unique.</div>
                
                <form method="POST" id="librarianForm">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" 
                               placeholder="e.g., kigali_librarian" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Password</label>
                        <input type="text" name="password" 
                               placeholder="Enter temporary password" required>
                        <div class="password-hint">
                            Librarian will change password after first login
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" 
                               placeholder="Librarian's full name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Campus</label>
                        <select name="campus" required>
                            <option value="">-- Select Campus --</option>
                            <option value="kigali">Kigali Campus</option>
                            <option value="nyanza">Nyanza Campus</option>
                            <option value="rwamagana">Rwamagana Campus</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="add_librarian" class="submit-btn">
                        ✅ Add Librarian
                    </button>
                </form>
            </div>
            
            <!-- Librarians List -->
            <div class="librarians-list">
                <div class="table-header">
                    <h2 style="color: #003366; font-size: 20px;">
                        📋 Library Staff (<?php echo mysqli_num_rows($librarians_query); ?>)
                    </h2>
                    <div class="search-box">
                        <input type="text" id="searchInput" placeholder="Search librarians...">
                        <button class="search-btn" onclick="searchLibrarians()">Search</button>
                    </div>
                </div>
                
                <?php if (mysqli_num_rows($librarians_query) == 0): ?>
                    <div class="empty-state">
                        <div style="font-size: 48px; color: #ccc;">👨‍💼</div>
                        <p>No librarians added yet</p>
                        <p style="font-size: 14px; margin-top: 5px;">Add your first librarian using the form</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Campus</th>
                                <th>Created</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="librariansTable">
                            <?php while ($librarian = mysqli_fetch_assoc($librarians_query)): ?>
                                <tr>
                                    <td><strong><?php echo $librarian['username']; ?></strong></td>
                                    <td><?php echo $librarian['full_name']; ?></td>
                                    <td>
                                        <span class="campus-badge campus-<?php echo $librarian['campus']; ?>">
                                            <?php echo ucfirst($librarian['campus']); ?> Campus
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($librarian['created_at'])); ?></td>
                                    <td>
                                        <a href="?reset=1&id=<?php echo $librarian['id']; ?>" 
                                           class="action-btn reset-btn"
                                           onclick="return confirm('Reset password for <?php echo addslashes($librarian['full_name']); ?>?')">
                                            🔄 Reset Password
                                        </a>
                                        <a href="edit_librarian.php?id=<?php echo $librarian['id']; ?>" class="action-btn" style="background:#0066cc;color:#fff;margin-left:6px">✏️ Edit</a>
                                        <a href="#" onclick="confirmDelete(<?php echo $librarian['id']; ?>,'<?php echo addslashes($librarian['full_name']); ?>');return false;" class="action-btn" style="background:#e53935;color:#fff;margin-left:6px">🗑️ Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Search Function
        function searchLibrarians() {
            const input = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#librariansTable tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(input) ? '' : 'none';
            });
        }
        
        // Auto-generate username based on campus with a random suffix to allow multiple librarians per campus
        document.querySelector('select[name="campus"]').addEventListener('change', function() {
            const campus = this.value;
            if (campus) {
                const rand = Math.floor(100 + Math.random() * 900); // 3-digit suffix
                document.querySelector('input[name="username"]').value = campus + '_lib' + rand;
                document.querySelector('input[name="password"]').value = campus + '123';
            }
        });

        document.getElementById('runMigrateBtn').addEventListener('click', function(){
            if (!confirm('Run backup and migration for book_lending? This will create a backup file and may alter the table. Proceed?')) return;
            // open in new tab so admin can see output
            window.open('../../scripts/database_repair.php', '_blank');
        });
        
        function confirmDelete(id, name) {
            if (!confirm('Delete librarian ' + name + ' ? This cannot be undone.')) return;
            window.location.href = '../../actions/delete_librarian.php?id=' + encodeURIComponent(id);
        }
        
        // Live search
        document.getElementById('searchInput').addEventListener('input', searchLibrarians);
    </script>
        <?php include "../../includes/site_footer.php"; ?>
    </body>
    </html>