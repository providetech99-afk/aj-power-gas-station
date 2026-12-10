<?php
/**
 * AJ Power Gas Station Management System
 * Main Entry Point
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_DEBUG') ? 1 : 0);
ini_set('log_errors', 1);

// Define application constants
define('APP_ROOT', __DIR__);
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost');
define('TIMEZONE', getenv('TIMEZONE') ?: 'UTC');

// Set timezone
date_default_timezone_set(TIMEZONE);

// Load database configuration
require_once APP_ROOT . '/config/database.php';

// Load application configuration
require_once APP_ROOT . '/config/app.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 1800,
        'path' => '/',
        'domain' => '',
        'secure' => APP_ENV === 'production',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Check authentication
$is_authenticated = isset($_SESSION['user_id']);
$requested_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Define public routes
$public_routes = [
    '/auth/login.php',
    '/auth/authenticate.php',
    '/auth/logout.php',
    '/api/health'
];

// Allow API calls for specific endpoints
$api_routes = ['/api/'];

// Check if route requires authentication
$is_public = false;
$is_api = false;

foreach ($public_routes as $route) {
    if (strpos($requested_path, $route) !== false) {
        $is_public = true;
        break;
    }
}

foreach ($api_routes as $route) {
    if (strpos($requested_path, $route) === 0) {
        $is_api = true;
        break;
    }
}

// Redirect to login if not authenticated and not public route
if (!$is_authenticated && !$is_public && !$is_api) {
    header('Location: /auth/login.php');
    exit;
}

// Route handler
function handle_request() {
    $request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $method = $_SERVER['REQUEST_METHOD'];

    // Remove leading slash for routing
    $route = ltrim($request_uri, '/');

    // Handle API routes
    if (strpos($route, 'api/') === 0) {
        return handle_api_route($route);
    }

    // Handle public routes
    if (strpos($route, 'auth/') === 0 || $route === 'index.php') {
        return handle_public_route($route);
    }

    // Handle admin routes
    if (strpos($route, 'admin/') === 0 && isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1) {
        return handle_admin_route($route);
    }

    // Handle cashier routes
    if (strpos($route, 'cashier/') === 0) {
        return handle_cashier_route($route);
    }

    // Default: show dashboard
    if (isset($_SESSION['role_id'])) {
        if ($_SESSION['role_id'] == 1) {
            header('Location: /admin/dashboard.php');
        } else {
            header('Location: /cashier/dashboard.php');
        }
        exit;
    }

    header('Location: /auth/login.php');
    exit;
}

function handle_api_route($route) {
    $file = APP_ROOT . '/' . $route;

    if (file_exists($file)) {
        header('Content-Type: application/json');
        require_once $file;
        return true;
    }

    http_response_code(404);
    echo json_encode(['error' => 'API endpoint not found']);
    return true;
}

function handle_public_route($route) {
    $file = APP_ROOT . '/' . ($route === '' ? 'auth/login.php' : $route);

    if (file_exists($file)) {
        require_once $file;
        return true;
    }

    return false;
}

function handle_admin_route($route) {
    $file = APP_ROOT . '/' . $route;

    if (file_exists($file)) {
        require_once $file;
        return true;
    }

    return false;
}

function handle_cashier_route($route) {
    $file = APP_ROOT . '/' . $route;

    if (file_exists($file)) {
        require_once $file;
        return true;
    }

    return false;
}

// Execute routing
handle_request();
?>
