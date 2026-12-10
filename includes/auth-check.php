<?php
/**
 * Authentication Check
 * Include this file on all protected pages
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

// Check session timeout (30 minutes of inactivity)
$timeout_duration = 1800; // 30 minutes in seconds

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    session_unset();
    session_destroy();
    redirect('../auth/login.php?timeout=1');
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Role-based access control
function requireRole($requiredRole) {
    if (!hasRole($requiredRole)) {
        http_response_code(403);
        die('Access Denied: You do not have permission to access this page.');
    }
}

function requireAdminRole() {
    requireRole('Administrator');
}
?>
