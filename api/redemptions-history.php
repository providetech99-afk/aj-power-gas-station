<?php
/**
 * Redemptions History API
 * Fetches recent redemptions for AJAX display
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Check authentication
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', null, 401);
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method !== 'GET') {
        jsonResponse(false, 'Invalid request method', null, 405);
    }
    
    $limit = $_GET['limit'] ?? 20;
    $limit = intval($limit) > 0 ? intval($limit) : 20;
    
    $redemptions = [];
    
    // Get recent loyalty redemptions
    $stmt = $pdo->prepare("
        SELECT 'loyalty' as type, lr.id, lr.redemption_number, c.full_name as customer_name,
               CONCAT('Loyalty Reward - ', reward.reward_name) as description,
               lr.points_deducted as amount,
               lr.reward_value,
               lr.redemption_date, lr.redemption_time,
               u.full_name as processed_by_name, lr.created_at
        FROM loyalty_redemptions lr
        JOIN customers c ON lr.customer_id = c.id
        LEFT JOIN loyalty_rewards reward ON lr.reward_id = reward.id
        LEFT JOIN users u ON lr.processed_by = u.id
        ORDER BY lr.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    $loyaltyRedemptions = $stmt->fetchAll();
    
    // Get recent voucher redemptions
    $stmt = $pdo->prepare("
        SELECT 'voucher' as type, vr.id, v.voucher_code as redemption_number, c.full_name as customer_name,
               CONCAT('Voucher - ', v.voucher_name) as description,
               vr.discount_applied as amount, vr.discount_applied as reward_value,
               vr.redemption_date, vr.redemption_time,
               u.full_name as processed_by_name, vr.created_at
        FROM voucher_redemptions vr
        JOIN vouchers v ON vr.voucher_id = v.id
        LEFT JOIN customers c ON vr.customer_id = c.id
        LEFT JOIN users u ON vr.processed_by = u.id
        ORDER BY vr.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    $voucherRedemptions = $stmt->fetchAll();
    
    // Merge and sort by created_at (most recent first)
    $redemptions = array_merge($loyaltyRedemptions, $voucherRedemptions);
    usort($redemptions, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    // Keep only the requested limit
    $redemptions = array_slice($redemptions, 0, $limit);
    
    jsonResponse(true, 'Redemptions retrieved', $redemptions);
    
} catch (PDOException $e) {
    error_log("Redemptions History Error: " . $e->getMessage());
    jsonResponse(false, 'Error retrieving redemptions', null, 500);
}
?>
