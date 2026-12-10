<?php
/**
 * Health Check Endpoint
 * Used by Vercel and monitoring services
 */

try {
    // Check database connection
    $pdo = getDBConnection();
    $result = $pdo->query('SELECT 1');
    
    $status = [
        'status' => 'healthy',
        'timestamp' => date('Y-m-d H:i:s'),
        'database' => 'connected',
        'environment' => APP_ENV,
        'version' => '1.0.0'
    ];
    
    http_response_code(200);
    echo json_encode($status);
} catch (Exception $e) {
    $status = [
        'status' => 'unhealthy',
        'timestamp' => date('Y-m-d H:i:s'),
        'error' => $e->getMessage()
    ];
    
    http_response_code(500);
    echo json_encode($status);
}
?>
