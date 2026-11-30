<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

// Check if session is still valid (1 hour timeout)
$session_timeout = 3600; // 1 hour in seconds
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $session_timeout)) {
    session_unset();
    session_destroy();
    header("Location: ../public/login.php?error=timeout");
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Get current user info
$user_id = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? null;
$full_name = $_SESSION['full_name'] ?? null;
$campus = $_SESSION['campus'] ?? null;
$role = $_SESSION['role'] ?? 'campus_admin';

// Force superadmin to superadmin dashboard if they try to access regular dashboard
if ($role == 'superadmin' && basename($_SERVER['PHP_SELF']) == 'dashboard.php' && !strpos($_SERVER['REQUEST_URI'], 'superadmin')) {
    header("Location: superadmin/dashboard.php");
    exit();
}

// Function to check if user has specific role
function hasRole($required_role) {
    return isset($_SESSION['role']) && $_SESSION['role'] == $required_role;
}

// Function to check if user is from specific campus
function isFromCampus($required_campus) {
    return isset($_SESSION['campus']) && $_SESSION['campus'] == $required_campus;
}

// Function to check if user is superadmin
function isSuperAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'superadmin';
}

// Function to check if user is campus admin
function isCampusAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'campus_admin';
}

// Function to check if accessing from mobile device
function isMobileDevice() {
    if (!isset($_SERVER['HTTP_USER_AGENT'])) {
        return false;
    }
    
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $mobile_keywords = array('Android', 'iPhone', 'iPad', 'iPod', 'BlackBerry', 'Windows Phone', 'Mobile', 'Tablet');
    
    foreach ($mobile_keywords as $keyword) {
        if (stripos($user_agent, $keyword) !== false) {
            return true;
        }
    }
    return false;
}

// Set mobile flag in session
if (!isset($_SESSION['is_mobile'])) {
    $_SESSION['is_mobile'] = isMobileDevice();
}

// Security: Prevent campus admins from accessing other campuses' data
if (isCampusAdmin() && isset($campus)) {
    // You can add additional security checks here
    // For example, verify that the campus in session matches database
}

// Function to get campus display name
function getCampusDisplayName($campus_code) {
    $campuses = [
        'kigali' => 'Kigali Campus',
        'nyanza' => 'Nyanza Campus',
        'rwamagana' => 'Rwamagana Campus',
        'superadmin' => 'System Administrator'
    ];
    
    return $campuses[$campus_code] ?? ucfirst($campus_code);
}

// Function to get role display name
function getRoleDisplayName($role_code) {
    $roles = [
        'superadmin' => 'System Administrator',
        'campus_admin' => 'Campus Librarian'
    ];
    
    return $roles[$role_code] ?? ucfirst($role_code);
}

// Function to check if current page requires special permissions
function checkPageAccess($page_name, $required_role = null) {
    if ($required_role && !hasRole($required_role)) {
        header("Location: ../public/dashboard.php?error=access_denied");
        exit();
    }
    
    // Additional page-specific checks can be added here
    return true;
}

// Set default timezone for Rwanda
date_default_timezone_set('Africa/Kigali');
?>