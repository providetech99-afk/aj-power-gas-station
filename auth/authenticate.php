<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

// Verify CSRF token
if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
    jsonResponse(false, 'Invalid security token', null, 403);
}

// Get and sanitize input
$username = sanitizeInput($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validation
if (empty($username) || empty($password)) {
    jsonResponse(false, 'Please enter both username and password');
}

try {
    // Check for failed login attempts (simple rate limiting)
    $ip = getUserIP();
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as attempts 
        FROM login_logs 
        WHERE ip_address = ? 
        AND status = 'failed' 
        AND login_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
    ");
    $stmt->execute([$ip]);
    $attempts = $stmt->fetch()['attempts'];
    
    if ($attempts >= 5) {
        jsonResponse(false, 'Too many failed login attempts. Please try again after 15 minutes.');
    }
    
    // Get user from database
    $stmt = $pdo->prepare("
        SELECT u.*, r.role_name 
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE u.username = ?
    ");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    // Verify user exists and password is correct
    if (!$user || !password_verify($password, $user['password'])) {
        // Log failed attempt
        $stmt = $pdo->prepare("
            INSERT INTO login_logs (user_id, username, ip_address, user_agent, status)
            VALUES (NULL, ?, ?, ?, 'failed')
        ");
        $stmt->execute([$username, $ip, $_SERVER['HTTP_USER_AGENT'] ?? '']);
        
        jsonResponse(false, 'Invalid username or password');
    }
    
    // Check if user is active
    if ($user['status'] !== 'active') {
        jsonResponse(false, 'Your account has been ' . $user['status'] . '. Please contact administrator.');
    }
    
    // Start session and set user data
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role_id'] = $user['role_id'];
    $_SESSION['role_name'] = $user['role_name'];
    $_SESSION['last_activity'] = time();
    
    // Update last login
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    // Log successful login
    $loginLogStmt = $pdo->prepare("
        INSERT INTO login_logs (user_id, username, ip_address, user_agent, status)
        VALUES (?, ?, ?, ?, 'success')
    ");
    $loginLogStmt->execute([
        $user['id'],
        $username,
        $ip,
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);
    
    // Store login log ID for logout
    $_SESSION['login_log_id'] = $pdo->lastInsertId();
    
    // Log activity
    logActivity(
        $pdo,
        $user['id'],
        $username,
        'login',
        'authentication',
        'User logged in successfully'
    );
    
    // Determine redirect URL based on role
    $redirectURL = ($user['role_name'] === 'Administrator') 
        ? APP_URL . '/admin/dashboard.php' 
        : APP_URL . '/cashier/dashboard.php';
    
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'redirect' => $redirectURL
    ]);
    exit();
    
} catch (PDOException $e) {
    error_log("Login Error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred during login. Please try again.', null, 500);
}
?>
