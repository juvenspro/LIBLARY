<?php
require "../includes/auth.php";
require "../config/db.php";

// Get statistics for current campus
$campus = $_SESSION['campus'];
$role = $_SESSION['role'];

// Different stats for superadmin vs campus admin
if ($role == 'superadmin') {
    // Superadmin sees all campuses
    $today_attendance = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT COUNT(*) as count FROM attendance WHERE DATE(checkin_time) = CURDATE()"))['count'];
    
    $currently_inside = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT COUNT(*) as count FROM attendance WHERE checkout_time IS NULL"))['count'];
    
    $pending_books = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT COUNT(*) as count FROM book_lending WHERE date_returned IS NULL"))['count'];
    
    $total_students = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT COUNT(*) as count FROM students"))['count'];
    
    // Count distinct borrowers (students, lecturers, visitors) who currently have borrowed books (not yet returned)
    $active_borrowers = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(DISTINCT COALESCE(reg_number, visitor_id, borrower_name)) as count FROM book_lending WHERE date_returned IS NULL"))['count'];
} else {
    // Campus admin sees only their campus
    $today_attendance = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT COUNT(*) as count FROM attendance 
         WHERE campus = '$campus' AND DATE(checkin_time) = CURDATE()"))['count'];
    
    $currently_inside = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT COUNT(*) as count FROM attendance 
         WHERE campus = '$campus' AND checkout_time IS NULL"))['count'];
    
    $pending_books = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT COUNT(*) as count FROM book_lending 
         WHERE campus = '$campus' AND date_returned IS NULL"))['count'];
    
    $total_students = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT COUNT(*) as count FROM students WHERE campus = '$campus'"))['count'];
    
    // Count distinct borrowers in this campus who currently have borrowed books
    $active_borrowers = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(DISTINCT COALESCE(reg_number, visitor_id, borrower_name)) as count FROM book_lending WHERE campus = '$campus' AND date_returned IS NULL"))['count'];
}

// Get recent activities
if ($role == 'superadmin') {
    $recent_query = mysqli_query($conn, 
        "SELECT 'Check-in' as type, full_name, checkin_time as time, campus 
         FROM attendance 
         ORDER BY checkin_time DESC LIMIT 5");
} else {
    $recent_query = mysqli_query($conn, 
        "SELECT 'Check-in' as type, full_name, checkin_time as time, campus 
         FROM attendance 
         WHERE campus = '$campus' 
         ORDER BY checkin_time DESC LIMIT 5");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Dashboard</title>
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
        
        .dashboard-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        /* Header */
        .dashboard-header {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border-left: 5px solid #0066cc;
        }
        
        .welcome-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .welcome-text h1 {
            color: #003366;
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .welcome-text p {
            color: #666;
            font-size: 16px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-badge {
            background: #0066cc;
            color: white;
            padding: 10px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .logout-btn:hover {
            background: #c82333;
        }
        
        /* Navigation */
        .dashboard-nav {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .nav-card {
            background: #f0f4f8;
            padding: 15px 20px;
            border-radius: 8px;
            text-decoration: none;
            color: #003366;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            flex: 1;
            min-width: 200px;
        }
        
        .nav-card:hover {
            background: #0066cc;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,102,204,0.2);
        }
        
        .nav-icon {
            font-size: 24px;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s;
            border-top: 4px solid;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.attendance {
            border-color: #0066cc;
        }
        
        .stat-card.inside {
            border-color: #28a745;
        }
        
        .stat-card.books {
            border-color: #ffc107;
        }
        
        .stat-card.students {
            border-color: #6f42c1;
        }
        
        .stat-icon {
            font-size: 40px;
            margin-bottom: 15px;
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
        
        /* Main Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 992px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Cards Grid */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .feature-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .feature-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .feature-card:hover .feature-icon {
            transform: scale(1.1);
            color: #0066cc;
        }
        
        .feature-icon {
            font-size: 50px;
            margin-bottom: 20px;
            color: #003366;
            transition: all 0.3s;
        }
        
        .feature-card h3 {
            font-size: 20px;
            color: #003366;
            margin-bottom: 10px;
        }
        
        .feature-card p {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }
        
        /* Recent Activities */
        .activities-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .section-title {
            font-size: 20px;
            color: #003366;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e6ef;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            background: #f0f4f8;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: #0066cc;
        }
        
        .activity-details h4 {
            color: #003366;
            font-size: 15px;
            margin-bottom: 3px;
        }
        
        .activity-details p {
            color: #888;
            font-size: 13px;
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
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 0 15px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .cards-grid {
                grid-template-columns: 1fr;
            }
            
            .nav-card {
                min-width: 100%;
            }
            
            .welcome-section {
                flex-direction: column;
                align-items: flex-start;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-header {
                padding: 20px;
            }
        }
        
        /* NFC Mobile Notice */
        .nfc-notice {
            background: linear-gradient(135deg, #0066cc, #004080);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: none;
        }
        
        .nfc-notice.show {
            display: block;
        }
        
        .nfc-notice h3 {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
    <script>
        // Check if mobile device
        function isMobileDevice() {
            return /Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        }
        
        // Show NFC notice on mobile
        document.addEventListener('DOMContentLoaded', function() {
            if (isMobileDevice()) {
                document.getElementById('nfcNotice').classList.add('show');
            }
        });
    </script>
</head>
<body>
    <!-- NFC Mobile Notice (hidden by default) -->
    <div class="nfc-notice" id="nfcNotice">
        <h3>📱 Mobile Device Detected</h3>
        <p>You can use this device for NFC attendance scanning! Open Attendance page to start.</p>
    </div>
    
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header">
            <div class="welcome-section">
                <div class="welcome-text">
                    <h1>Welcome, <?php echo $_SESSION['full_name']; ?></h1>
                    <p>
                        <?php 
                        if ($role == 'superadmin') {
                            echo 'System Administrator | Full System Control';
                        } else {
                            echo 'UNILAK ' . ucfirst($campus) . ' Campus Library Attendance Management Dashboard';
                        }
                        ?>
                    </p>
                </div>
                
                <div class="user-info">
                    <div class="user-badge">
                        <?php 
                        if ($role == 'superadmin') {
                            echo '👑 Superadmin';
                        } else {
                            echo '🏛️ ' . ucfirst($campus) . ' Campus';
                        }
                        ?>
                    </div>
                    <a href="logout.php" class="logout-btn">🚪 Logout</a>
                </div>
            </div>
            
            <!-- Quick Navigation -->
            <div class="dashboard-nav">
                <a href="attendance.php" class="nav-card">
                    <span class="nav-icon">📝</span>
                    <span>Attendance (NFC)</span>
                </a>
                <a href="../pages/lending.php" class="nav-card">
                    <span class="nav-icon">📚</span>
                    <span>Book Borrowing</span>
                </a>
                <a href="returns.php" class="nav-card">
                    <span class="nav-icon">🔄</span>
                    <span>Book Returns</span>
                </a>
                <a href="report.php" class="nav-card">
                    <span class="nav-icon">📊</span>
                    <span>Daily Report</span>
                </a>
                <?php if ($role == 'superadmin'): ?>
                <a href="superadmin/dashboard.php" class="nav-card">
                    <span class="nav-icon">👑</span>
                    <span>Superadmin Panel</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card attendance">
                <div class="stat-icon">📝</div>
                <div class="stat-number"><?php echo $today_attendance; ?></div>
                <div class="stat-label">Today's Attendance</div>
            </div>
            
            <div class="stat-card inside">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo $currently_inside; ?></div>
                <div class="stat-label">Currently Inside Library</div>
            </div>
            
            <div class="stat-card books">
                <div class="stat-icon">📚</div>
                <div class="stat-number"><?php echo $pending_books; ?></div>
                <div class="stat-label">Pending Book Returns</div>
            </div>
            
            <div class="stat-card students">
                <div class="stat-icon">🎒</div>
                <div class="stat-number"><?php echo isset($active_borrowers) ? $active_borrowers : 0; ?></div>
                <div class="stat-label">Currently Borrowing</div>
            </div>
        </div>
        
        <!-- Main Features -->
        <div class="cards-grid">
            <a href="attendance.php" class="feature-card">
                <div class="feature-icon">📱</div>
                <h3>NFC Attendance</h3>
                <p>Tap student cards for quick check-in/check-out with NFC support</p>
            </a>
            
            <a href="attendance.php?manual=1" class="feature-card">
                <div class="feature-icon">✍️</div>
                <h3>Manual Entry</h3>
                <p>Register visitors and lecturers without NFC cards</p>
            </a>
            
            <a href="../pages/lending.php" class="feature-card">
                <div class="feature-icon">📚</div>
                <h3>Book Management</h3>
                <p>Record books borrowed by students, lecturers, and visitors</p>
            </a>
            
            <a href="report.php" class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Daily Reports</h3>
                <p>View detailed reports and analytics for library activities</p>
            </a>
        </div>
        
        <!-- Removed Recent Activities and Quick Actions per request -->
    </div>
    
    <script>
        // Auto refresh dashboard every 2 minutes
        setTimeout(function() {
            window.location.reload();
        }, 120000);
    </script>
    <?php include "../includes/site_footer.php"; ?>
</body>
</html>