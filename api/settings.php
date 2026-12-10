<?php
/**
 * Settings API
 * Handles system settings operations
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Check authentication and admin role
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', null, 401);
}

if (!hasRole('Administrator')) {
    jsonResponse(false, 'Admin access required', null, 403);
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($action) {
        case 'get':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getSettings();
            break;
            
        case 'update':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            updateSetting();
            break;
            
        case 'get_single':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getSingleSetting();
            break;
            
        default:
            jsonResponse(false, 'Invalid action', null, 400);
    }
} catch (Exception $e) {
    error_log("Settings API Error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred: ' . $e->getMessage(), null, 500);
}

/**
 * Get all settings
 */
function getSettings() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT * FROM settings ORDER BY setting_group, setting_key");
        $settings = $stmt->fetchAll();
        
        jsonResponse(true, 'Settings retrieved successfully', $settings);
        
    } catch (PDOException $e) {
        error_log("Get Settings Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving settings', null, 500);
    }
}

/**
 * Update a setting
 */
function updateSetting() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $settingKey = $input['setting_key'] ?? null;
    $settingValue = $input['setting_value'] ?? '';
    
    if (!$settingKey) {
        jsonResponse(false, 'Setting key is required');
    }
    
    try {
        // Update or insert setting
        $stmt = $pdo->prepare("
            INSERT INTO settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = ?
        ");
        
        $stmt->execute([$settingKey, $settingValue, $settingValue]);
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'setting_updated',
            'settings',
            "Setting updated: {$settingKey} = {$settingValue}"
        );
        
        jsonResponse(true, 'Setting updated successfully');
        
    } catch (PDOException $e) {
        error_log("Update Setting Error: " . $e->getMessage());
        jsonResponse(false, 'Error updating setting', null, 500);
    }
}

/**
 * Get a single setting value
 */
function getSingleSetting() {
    global $pdo;
    
    $settingKey = $_GET['key'] ?? null;
    
    if (!$settingKey) {
        jsonResponse(false, 'Setting key is required');
    }
    
    try {
        $value = getSetting($pdo, $settingKey);
        jsonResponse(true, 'Setting retrieved successfully', ['value' => $value]);
        
    } catch (PDOException $e) {
        error_log("Get Single Setting Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving setting', null, 500);
    }
}
?>
