<?php
require "../../includes/auth.php";

// Only superadmin can access
if (!isSuperAdmin()) {
    header("Location: ../dashboard.php");
    exit();
}

// Database connection
require "../../config/db.php";

// Get statistics for dashboard
$total_students = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM students"))['count'];

$total_librarians = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM users WHERE role = 'campus_admin'"))['count'];

$today_attendance = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM attendance WHERE DATE(checkin_time) = CURDATE()"))['count'];

$pending_books = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM book_lending WHERE date_returned IS NULL"))['count'];

// Get campus-wise attendance for today
$campus_stats = [];
$campus_query = mysqli_query($conn, 
    "SELECT campus, COUNT(*) as count FROM attendance 
     WHERE DATE(checkin_time) = CURDATE() 
     GROUP BY campus ORDER BY count DESC");
while ($row = mysqli_fetch_assoc($campus_query)) {
    $campus_stats[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Superadmin Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fa;
            color: #333;
        }
        
        /* Header */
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
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        /* Navigation */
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
            transition: all 0.3s;
        }
        
        .nav-btn:hover, .nav-btn.active {
            background: rgba(255,255,255,0.2);
            transform: translateY(-2px);
        }
        
        /* Main Content */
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
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 40px;
            margin-bottom: 15px;
            color: #0066cc;
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #003366;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Tables and Lists */
        .section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .section-title {
            font-size: 20px;
            color: #003366;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-success {
            background: #e6f7e9;
            color: #2e7d32;
        }
        
        .badge-warning {
            background: #fff8e6;
            color: #f57c00;
        }
        
        .badge-danger {
            background: #ffe6e6;
            color: #c62828;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }
        
        .action-btn {
            background: #0066cc;
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
        }
        
        .action-btn:hover {
            background: #0055aa;
            transform: translateY(-3px);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .admin-nav {
                flex-direction: column;
            }
            
            .nav-btn {
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 0 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="admin-header">
        <div class="header-top">
            <div class="welcome">
                <h1>👑 Superadmin Dashboard</h1>
                <p>Welcome, <?php echo $_SESSION['full_name']; ?> | Full System Control</p>
            </div>
            <a href="../logout.php" class="logout-btn">🚪 Logout</a>
        </div>
        
        <!-- Navigation -->
        <div class="admin-nav">
            <a href="dashboard.php" class="nav-btn active">📊 Dashboard</a>
            <a href="students.php" class="nav-btn">👥 Students</a>
            <a href="librarians.php" class="nav-btn">👨‍💼 Librarians</a>
            <a href="analytics.php" class="nav-btn">📈 Analytics</a>
            <a href="../dashboard.php" class="nav-btn">🏠 Main Dashboard</a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="container">
        <h1 class="page-title">System Overview</h1>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo $total_students; ?></div>
                <div class="stat-label">Registered Students</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">👨‍💼</div>
                <div class="stat-number"><?php echo $total_librarians; ?></div>
                <div class="stat-label">Campus Librarians</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div class="stat-number"><?php echo $today_attendance; ?></div>
                <div class="stat-label">Today's Attendance</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <div class="stat-number"><?php echo $pending_books; ?></div>
                <div class="stat-label">Pending Book Returns</div>
            </div>
        </div>
        
        <!-- Today's Attendance by Campus -->
        <div class="section">
            <h2 class="section-title">📍 Today's Attendance by Campus</h2>
            <table>
                <thead>
                    <tr>
                        <th>Campus</th>
                        <th>Visits Today</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($campus_stats)): ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: #888;">No attendance records for today</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($campus_stats as $stat): ?>
                            <tr>
                                <td><strong><?php echo ucfirst($stat['campus']); ?> Campus</strong></td>
                                <td><?php echo $stat['count']; ?> visits</td>
                                <td>
                                    <span class="badge <?php echo $stat['count'] > 20 ? 'badge-success' : 'badge-warning'; ?>">
                                        <?php echo $stat['count'] > 20 ? 'Active' : 'Normal'; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Recent Activities -->
        <div class="section">
            <h2 class="section-title">🔄 Recent Activities</h2>
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Activity</th>
                        <th>Campus</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $recent_query = mysqli_query($conn, 
                        "SELECT 'Student Registration' as activity, campus, registered_at as time 
                         FROM students 
                         UNION ALL
                         SELECT 'Book Borrowed', campus, created_at 
                         FROM book_lending 
                         WHERE DATE(date_borrowed) = CURDATE()
                         UNION ALL
                         SELECT 'Attendance Check-in', campus, checkin_time 
                         FROM attendance 
                         WHERE DATE(checkin_time) = CURDATE()
                         ORDER BY time DESC LIMIT 10");
                    
                    if (mysqli_num_rows($recent_query) == 0) {
                        echo '<tr><td colspan="3" style="text-align: center; color: #888;">No recent activities</td></tr>';
                    } else {
                        while ($activity = mysqli_fetch_assoc($recent_query)) {
                            $time = date('H:i', strtotime($activity['time']));
                            echo "<tr>
                                <td>{$time}</td>
                                <td>{$activity['activity']}</td>
                                <td>" . ucfirst($activity['campus']) . "</td>
                            </tr>";
                        }
                    }
                    ?>
                </tbody>
            </table>
        </div>
        
        <!-- Quick Actions -->
        <div class="section">
            <h2 class="section-title">⚡ Quick Actions</h2>
            <div class="quick-actions">
                <a href="students.php?action=register" class="action-btn">
                    <span>➕</span> Register New Student
                </a>
                <a href="librarians.php?action=add" class="action-btn">
                    <span>👨‍💼</span> Add Librarian
                </a>
                <a href="analytics.php" class="action-btn">
                    <span>📈</span> View Analytics
                </a>
                <a href="../report.php" class="action-btn">
                    <span>📋</span> View Reports
                </a>
            </div>
        </div>
    </div>
    
    <script>
        // Auto refresh dashboard every 2 minutes
        setTimeout(function() {
            window.location.reload();
        }, 120000);
    </script>
        <?php include "../../includes/site_footer.php"; ?>
    </body>
    </html>