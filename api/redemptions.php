<?php
/**
 * Redemptions API
 * Handles loyalty points and voucher redemptions
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Check authentication
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', null, 401);
}

// Get JSON input helper
function getJSONInput() {
    $input = json_decode(file_get_contents('php://input'), true);
    return is_array($input) ? $input : [];
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method !== 'POST') {
        jsonResponse(false, 'Invalid request method', null, 405);
    }
    
    $input = getJSONInput();
    $customerId = $input['customer_id'] ?? 0;
    $itemType = $input['item_type'] ?? '';
    $itemId = $input['item_id'] ?? 0;
    $itemData = $input['item_data'] ?? [];
    
    if (!$customerId || !$itemType) {
        jsonResponse(false, 'Missing required parameters', null, 400);
    }
    
    if ($itemType === 'reward') {
        processLoyaltyRedemption($customerId, $itemId, $itemData);
    } elseif ($itemType === 'voucher') {
        processVoucherRedemption($customerId, $itemId, $itemData);
    } else {
        jsonResponse(false, 'Invalid item type', null, 400);
    }
} catch (Exception $e) {
    error_log("Redemptions API Error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred: ' . $e->getMessage(), null, 500);
}

/**
 * Process loyalty points redemption
 */
function processLoyaltyRedemption($customerId, $rewardId, $itemData) {
    global $pdo;
    
    try {
        // Verify customer exists
        $stmt = $pdo->prepare("SELECT id, available_points FROM customers WHERE id = ?");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            jsonResponse(false, 'Customer not found', null, 404);
        }
        
        // Verify reward exists
        $stmt = $pdo->prepare("SELECT * FROM loyalty_rewards WHERE id = ? AND status = 'active'");
        $stmt->execute([$rewardId]);
        $reward = $stmt->fetch();
        
        if (!$reward) {
            jsonResponse(false, 'Reward not found or inactive', null, 404);
        }
        
        $pointsRequired = $itemData['pointsRequired'] ?? $reward['points_required'];
        
        // Check if customer has enough points
        if ($customer['available_points'] < $pointsRequired) {
            jsonResponse(false, 'Insufficient loyalty points', null, 400);
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Create redemption record
            $redemptionNumber = generateRedemptionNumber();
            
            $stmt = $pdo->prepare("
                INSERT INTO loyalty_redemptions (
                    redemption_number, customer_id, reward_id, 
                    points_deducted, reward_value, 
                    redemption_date, redemption_time, 
                    processed_by, status
                ) VALUES (?, ?, ?, ?, ?, CURDATE(), CURTIME(), ?, 'completed')
            ");
            
            $stmt->execute([
                $redemptionNumber,
                $customerId,
                $rewardId,
                $pointsRequired,
                $reward['reward_value'],
                $_SESSION['user_id']
            ]);
            
            $redemptionId = $pdo->lastInsertId();
            
            // Update customer's available points
            $newBalance = $customer['available_points'] - $pointsRequired;
            $stmt = $pdo->prepare("
                UPDATE customers 
                SET available_points = ?, 
                    total_points_redeemed = total_points_redeemed + ?
                WHERE id = ?
            ");
            $stmt->execute([$newBalance, $pointsRequired, $customerId]);
            
            // Record in loyalty points ledger
            $stmt = $pdo->prepare("
                INSERT INTO loyalty_points_ledger (
                    customer_id, transaction_type, points, 
                    balance_before, balance_after, 
                    reference_type, reference_id, reference_number,
                    description, processed_by
                ) VALUES (?, 'redeemed', ?, ?, ?, 'redemption', ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $customerId,
                $pointsRequired,
                $customer['available_points'],
                $newBalance,
                $redemptionId,
                $redemptionNumber,
                "Redeemed reward: {$reward['reward_name']}",
                $_SESSION['user_id']
            ]);
            
            // Log activity
            logActivity(
                $pdo,
                $_SESSION['user_id'],
                $_SESSION['username'],
                'loyalty_redemption',
                'loyalty',
                "Loyalty redemption: {$redemptionNumber} - {$reward['reward_name']} ({$pointsRequired} points)"
            );
            
            $pdo->commit();
            
            jsonResponse(true, 'Loyalty points redeemed successfully', [
                'redemption_id' => $redemptionId,
                'redemption_number' => $redemptionNumber,
                'new_balance' => $newBalance
            ], 201);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
    } catch (PDOException $e) {
        error_log("Loyalty Redemption Error: " . $e->getMessage());
        jsonResponse(false, 'Error processing loyalty redemption', null, 500);
    }
}

/**
 * Process voucher redemption
 */
function processVoucherRedemption($customerId, $voucherId, $itemData) {
    global $pdo;
    
    try {
        // Verify customer exists
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE id = ?");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            jsonResponse(false, 'Customer not found', null, 404);
        }
        
        // Verify voucher exists and is active
        $stmt = $pdo->prepare("
            SELECT * FROM vouchers 
            WHERE id = ? AND status = 'active' 
            AND valid_until >= CURDATE()
        ");
        $stmt->execute([$voucherId]);
        $voucher = $stmt->fetch();
        
        if (!$voucher) {
            jsonResponse(false, 'Voucher not found, inactive, or expired', null, 404);
        }
        
        // Check usage limit
        if ($voucher['usage_limit'] > 0) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM voucher_redemptions WHERE voucher_id = ?");
            $stmt->execute([$voucherId]);
            $redeemCount = $stmt->fetchColumn();
            
            if ($redeemCount >= $voucher['usage_limit']) {
                jsonResponse(false, 'Voucher usage limit reached', null, 400);
            }
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Create redemption record
            $discountApplied = $itemData['discountValue'] ?? $voucher['discount_value'];
            
            $stmt = $pdo->prepare("
                INSERT INTO voucher_redemptions (
                    voucher_id, customer_id, 
                    discount_applied, 
                    redemption_date, redemption_time, 
                    processed_by
                ) VALUES (?, ?, ?, CURDATE(), CURTIME(), ?)
            ");
            
            $stmt->execute([
                $voucherId,
                $customerId,
                $discountApplied,
                $_SESSION['user_id']
            ]);
            
            $redemptionId = $pdo->lastInsertId();
            
            // Update voucher usage count in customer_vouchers if exists
            $stmt = $pdo->prepare("
                UPDATE customer_vouchers 
                SET times_used = times_used + 1
                WHERE customer_id = ? AND voucher_id = ?
            ");
            $stmt->execute([$customerId, $voucherId]);
            
            // Update global voucher usage
            $stmt = $pdo->prepare("UPDATE vouchers SET times_used = times_used + 1 WHERE id = ?");
            $stmt->execute([$voucherId]);
            
            // Log activity
            logActivity(
                $pdo,
                $_SESSION['user_id'],
                $_SESSION['username'],
                'voucher_redemption',
                'vouchers',
                "Voucher redemption: {$voucher['voucher_code']} - {$voucher['voucher_name']} (Discount: {$discountApplied})"
            );
            
            $pdo->commit();
            
            jsonResponse(true, 'Voucher redeemed successfully', [
                'redemption_id' => $redemptionId,
                'discount_applied' => $discountApplied
            ], 201);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
    } catch (PDOException $e) {
        error_log("Voucher Redemption Error: " . $e->getMessage());
        jsonResponse(false, 'Error processing voucher redemption', null, 500);
    }
}

/**
 * Generate unique redemption number
 */
function generateRedemptionNumber() {
    global $pdo;
    
    $prefix = 'RED-' . date('Ymd');
    
    // Find latest number for today
    $stmt = $pdo->prepare("
        SELECT redemption_number FROM loyalty_redemptions 
        WHERE redemption_number LIKE ? 
        ORDER BY redemption_number DESC 
        LIMIT 1
    ");
    $stmt->execute([$prefix . '%']);
    $lastNumber = $stmt->fetch();
    
    if ($lastNumber) {
        // Extract the sequence number
        $parts = explode('-', $lastNumber['redemption_number']);
        $seq = intval(end($parts)) + 1;
    } else {
        $seq = 1;
    }
    
    return $prefix . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
}
?>
