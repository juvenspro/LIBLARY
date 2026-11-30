<?php
if (!isset($_SESSION)) { 
    session_start(); 
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

// Load auth functions if not already loaded
if (!function_exists('isSuperAdmin')) {
    require_once "auth.php";
}

// Check device type
$is_mobile = isMobileDevice();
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
            flex-direction: column;
            min-height: 100vh;
        }
        
        /* HEADER */
        .header {
            background: linear-gradient(135deg, #003366, #004080);
            color: white;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo img {
            height: 40px;
            width: auto;
        }
        
        .logo-text h1 {
            font-size: 20px;
            font-weight: bold;
            color: white;
            margin: 0;
        }
        
        .campus-info {
            font-size: 13px;
            opacity: 0.9;
            margin-top: 2px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .header-right {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .header-link {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 6px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        
        .header-link:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .header-link.home {
            background: rgba(255,255,255,0.1);
        }
        
        .header-link.logout {
            background: rgba(220,53,69,0.2);
        }
        
        .header-link.logout:hover {
            background: rgba(220,53,69,0.3);
        }
        
        /* CONTENT AREA */
        .content {
            flex: 1;
            padding: 25px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                padding: 15px;
                gap: 15px;
            }
            
            .header-left, .header-right {
                width: 100%;
                justify-content: space-between;
            }
            
            .logo-text h1 {
                font-size: 18px;
            }
            
            .content {
                padding: 15px;
            }
            
            .header-link span {
                display: none;
            }
            
            .header-link {
                padding: 10px;
                font-size: 18px;
            }
            
            .user-badge span:last-child {
                display: none;
            }
        }
        
        @media (max-width: 480px) {
            .logo img {
                height: 35px;
            }
            
            .logo-text h1 {
                font-size: 16px;
            }
            
            .content {
                padding: 10px;
            }
        }
        
        /* Current page indicator */
        .current-page {
            background: rgba(255,255,255,0.3) !important;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <div class="logo">
                <img src="../assets/unilak.png" alt="UNILAK Logo" onerror="this.style.display='none'">
                <div class="logo-text">
                    <h1>UNILAK Library System</h1>
                    <div class="campus-info">
                        <?php 
                        if (isset($_SESSION['campus'])) {
                            echo getCampusDisplayName($_SESSION['campus']);
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="user-info">
            <div class="user-badge">
                <?php if (isSuperAdmin()): ?>
                    <span>👑</span>
                    <span>Superadmin</span>
                <?php else: ?>
                    <span>👤</span>
                    <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></span>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="header-right">
            <a href="../public/dashboard.php" class="header-link home <?php echo $current_page == 'dashboard.php' ? 'current-page' : ''; ?>">
                <span>🏠</span>
                <span>Home</span>
            </a>
            
            <?php if (isSuperAdmin()): ?>
                <a href="../public/superadmin/dashboard.php" class="header-link <?php echo $current_page == 'dashboard.php' && strpos($_SERVER['REQUEST_URI'], 'superadmin') ? 'current-page' : ''; ?>">
                    <span>👑</span>
                    <span>Admin</span>
                </a>
            <?php endif; ?>
            
            <a href="../public/logout.php" class="header-link logout">
                <span>🚪</span>
                <span>Logout</span>
            </a>
        </div>
    </div>
    
    <div class="content">