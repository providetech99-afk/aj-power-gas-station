<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Log the logout activity
if (isLoggedIn()) {
    try {
        // Update logout time in login logs
        if (isset($_SESSION['login_log_id'])) {
            $stmt = $pdo->prepare("UPDATE login_logs SET logout_time = NOW() WHERE id = ?");
            $stmt->execute([$_SESSION['login_log_id']]);
        }
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'logout',
            'authentication',
            'User logged out'
        );
    } catch (PDOException $e) {
        error_log("Logout Error: " . $e->getMessage());
    }
}

// Clear session
session_unset();
session_destroy();

// Redirect to login page
redirect(APP_URL . '/auth/login.php');
?>
