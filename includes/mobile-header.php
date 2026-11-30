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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>UNILAK Library</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-tap-highlight-color: transparent;
        }
        
        body {
            margin: 0;
            padding: 0;
            background: #f5f7fa;
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Mobile Header */
        .mobile-header {
            background: linear-gradient(135deg, #003366, #004080);
            color: white;
            padding: 15px;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .mobile-header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .mobile-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
        }
        
        .mobile-logo img {
            height: 35px;
            width: auto;
        }
        
        .mobile-logo-text h1 {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
        }
        
        .mobile-logo-text p {
            font-size: 11px;
            opacity: 0.9;
            margin-top: 2px;
        }
        
        .mobile-user {
            font-size: 12px;
            opacity: 0.9;
            text-align: right;
            max-width: 120px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        /* Mobile Navigation */
        .mobile-nav {
            display: flex;
            gap: 5px;
            overflow-x: auto;
            padding: 5px 0;
            -webkit-overflow-scrolling: touch;
        }
        
        .mobile-nav::-webkit-scrollbar {
            display: none;
        }
        
        .mobile-nav-btn {
            background: rgba(255,255,255,0.1);
            color: white;
            padding: 8px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 12px;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }
        
        .mobile-nav-btn:hover,
        .mobile-nav-btn.active {
            background: rgba(255,255,255,0.2);
        }
        
        .mobile-nav-btn.home {
            background: rgba(255,255,255,0.15);
        }
        
        .mobile-nav-btn.logout {
            background: rgba(220,53,69,0.2);
        }
        
        /* Content Area */
        .mobile-content {
            padding: 15px;
            min-height: calc(100vh - 120px);
        }
        
        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            padding: 5px;
        }
        
        /* Mobile Menu Overlay */
        .mobile-menu-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.8);
            z-index: 2000;
        }
        
        .mobile-menu-content {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 250px;
            background: white;
            padding: 20px;
            overflow-y: auto;
        }
        
        /* NFC Scanner Button (for mobile) */
        .nfc-scan-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #0066cc, #004080);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(0,102,204,0.3);
            z-index: 100;
            transition: all 0.3s;
        }
        
        .nfc-scan-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(0,102,204,0.4);
        }
        
        /* Touch-friendly buttons */
        button, .btn, a.btn {
            min-height: 44px;
            min-width: 44px;
        }
        
        input, select {
            font-size: 16px; /* Prevents zoom on iOS */
        }
        
        /* Hide scrollbar but allow scrolling */
        .scrollable {
            -webkit-overflow-scrolling: touch;
        }
        
        /* Active link indicator */
        .current-page {
            background: rgba(255,255,255,0.3) !important;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="mobile-header-top">
            <div class="mobile-logo">
                <img src="../assets/unilak.png" alt="UNILAK Logo" onerror="this.style.display='none'">
                <div class="mobile-logo-text">
                    <h1>UNILAK Library</h1>
                    <p><?php echo getCampusDisplayName($_SESSION['campus'] ?? 'unknown'); ?></p>
                </div>
            </div>
            
            <div class="mobile-user">
                <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?>
                <?php if (isSuperAdmin()): ?>
                    <br><small style="color: #ffcc00;">👑 Admin</small>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="mobile-nav">
            <a href="../public/dashboard.php" class="mobile-nav-btn home <?php echo $current_page == 'dashboard.php' ? 'current-page' : ''; ?>">
                🏠 Home
            </a>
            
            <a href="../public/attendance.php" class="mobile-nav-btn <?php echo $current_page == 'attendance.php' ? 'current-page' : ''; ?>">
                📝 Attendance
            </a>
            
            <a href="../public/lending.php" class="mobile-nav-btn <?php echo $current_page == 'lending.php' ? 'current-page' : ''; ?>">
                📚 Books
            </a>
            
            <a href="../public/report.php" class="mobile-nav-btn <?php echo $current_page == 'report.php' ? 'current-page' : ''; ?>">
                📊 Report
            </a>
            
            <?php if (isSuperAdmin()): ?>
                <a href="../public/superadmin/dashboard.php" class="mobile-nav-btn">
                    👑 Admin
                </a>
            <?php endif; ?>
            
            <a href="../public/logout.php" class="mobile-nav-btn logout">
                🚪 Logout
            </a>
        </div>
    </div>
    
    <div class="mobile-content">