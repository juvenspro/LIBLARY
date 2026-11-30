<?php
if (!isset($_SESSION)) { 
    session_start(); 
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

// Load auth functions
require_once "auth.php";

$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UNILAK Library Attendance System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            margin: 0;
            padding: 0;
            background: #f5f7fa;
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Navigation */
        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, #003366, #002244);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 100;
        }
        
        .sidebar-header {
            padding: 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .sidebar-logo img {
            height: 45px;
            width: auto;
        }
        
        .sidebar-logo-text h1 {
            font-size: 18px;
            font-weight: bold;
            margin: 0;
        }
        
        .sidebar-logo-text p {
            font-size: 13px;
            opacity: 0.8;
            margin-top: 3px;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            margin-top: 10px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        
        .user-info h4 {
            font-size: 14px;
            margin: 0;
            font-weight: 600;
        }
        
        .user-info p {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 2px;
        }
        
        /* Navigation Menu */
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .nav-section {
            margin-bottom: 20px;
        }
        
        .nav-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.6);
            padding: 0 25px;
            margin-bottom: 10px;
        }
        
        .nav-item {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 3px solid transparent;
        }
        
        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: #0066cc;
        }
        
        .nav-item.active {
            background: rgba(255,255,255,0.15);
            border-left-color: #0066cc;
            font-weight: 600;
        }
        
        .nav-icon {
            font-size: 18px;
            width: 24px;
            text-align: center;
        }
        
        /* Main Content Area */
        .main-content {
            flex: 1;
            margin-left: 250px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .top-bar {
            background: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 90;
        }
        
        .page-title {
            font-size: 24px;
            color: #003366;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .top-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .action-btn {
            background: #0066cc;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background 0.3s;
        }
        
        .action-btn:hover {
            background: #0055aa;
        }
        
        .logout-btn {
            background: #dc3545;
        }
        
        .logout-btn:hover {
            background: #c82333;
        }
        
        .content-wrapper {
            flex: 1;
            padding: 30px;
            background: #f5f7fa;
        }
        
        /* Quick Stats Bar */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: #e6f0ff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #0066cc;
        }
        
        .stat-content h3 {
            font-size: 24px;
            color: #003366;
            margin: 0;
        }
        
        .stat-content p {
            font-size: 14px;
            color: #666;
            margin: 0;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <img src="../assets/unilak.png" alt="UNILAK Logo" onerror="this.style.display='none'">
                <div class="sidebar-logo-text">
                    <h1>UNILAK Library</h1>
                    <p>Attendance System</p>
                </div>
            </div>
            
            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo isSuperAdmin() ? '👑' : '👤'; ?>
                </div>
                <div class="user-info">
                    <h4><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></h4>
                    <p><?php echo getCampusDisplayName($_SESSION['campus'] ?? 'unknown'); ?></p>
                    <?php if (isSuperAdmin()): ?>
                        <p style="color: #ffcc00;">System Administrator</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="sidebar-nav">
            <div class="nav-section">
                <div class="nav-title">Main Menu</div>
                <a href="../public/dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' && !strpos($_SERVER['REQUEST_URI'], 'superadmin') ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="../public/attendance.php" class="nav-item <?php echo $current_page == 'attendance.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📝</span>
                    <span>Attendance</span>
                </a>
                <a href="../public/lending.php" class="nav-item <?php echo $current_page == 'lending.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📚</span>
                    <span>Book Lending</span>
                </a>
                <a href="../public/returns.php" class="nav-item <?php echo $current_page == 'returns.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">🔄</span>
                    <span>Book Returns</span>
                </a>
                <a href="../public/report.php" class="nav-item <?php echo $current_page == 'report.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📈</span>
                    <span>Reports</span>
                </a>
            </div>
            
            <?php if (isSuperAdmin()): ?>
            <div class="nav-section">
                <div class="nav-title">Administration</div>
                <a href="../public/superadmin/dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' && strpos($_SERVER['REQUEST_URI'], 'superadmin') ? 'active' : ''; ?>">
                    <span class="nav-icon">👑</span>
                    <span>Superadmin Panel</span>
                </a>
                <a href="../public/superadmin/students.php" class="nav-item <?php echo $current_page == 'students.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">👥</span>
                    <span>Student Management</span>
                </a>
                <a href="../public/superadmin/librarians.php" class="nav-item <?php echo $current_page == 'librarians.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">👨‍💼</span>
                    <span>Librarian Management</span>
                </a>
                <a href="../public/superadmin/analytics.php" class="nav-item <?php echo $current_page == 'analytics.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📈</span>
                    <span>Analytics</span>
                </a>
            </div>
            <?php endif; ?>
            
            <div class="nav-section">
                <div class="nav-title">System</div>
                <a href="../public/logout.php" class="nav-item">
                    <span class="nav-icon">🚪</span>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-bar">
            <h1 class="page-title">
                <?php 
                // Get page title based on current page
                $titles = [
                    'dashboard.php' => 'Dashboard',
                    'attendance.php' => 'Attendance Management',
                    'lending.php' => 'Book Lending',
                    'returns.php' => 'Book Returns Tracking',
                    'report.php' => 'Daily Reports',
                    'students.php' => 'Student Management',
                    'librarians.php' => 'Librarian Management',
                    'analytics.php' => 'System Analytics'
                ];
                echo $titles[$current_page] ?? 'UNILAK Library System';
                ?>
            </h1>
            
            <div class="top-actions">
                <a href="../public/dashboard.php" class="action-btn">
                    🏠 Dashboard
                </a>
                <a href="../public/logout.php" class="action-btn logout-btn">
                    🚪 Logout
                </a>
            </div>
        </div>
        
        <div class="content-wrapper">