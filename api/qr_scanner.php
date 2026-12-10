<?php
/**
 * QR Code Scanner API
 * Handles scanning QR codes and applying loyalty points to transactions
 */

require_once __DIR__ . '/../config/database.php';

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'scan_card':
            scanLoyaltyCard();
            break;
            
        case 'get_customer_info':
            getCustomerInfo();
            break;
            
        case 'apply_points_to_transaction':
            applyPointsToTransaction();
            break;
            
        case 'validate_qr':
            validateQRCode();
            break;
            
        case 'get_points_summary':
            getPointsSummary();
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    error_log("QR Scanner Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}

/**
 * Scan loyalty card QR code
 */
function scanLoyaltyCard() {
    global $pdo;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $qrData = $data['qr_data'] ?? null;
    
    if (!$qrData) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'QR data required']);
        return;
    }
    
    try {
        // Try to decode as JSON
        $decoded = json_decode($qrData, true);
        
        if ($decoded && isset($decoded['card_number'])) {
            // JSON format QR code
            $cardNumber = $decoded['card_number'];
        } else {
            // Plain text format
            $cardNumber = $qrData;
        }
        
        // Find the card
        $stmt = $pdo->prepare("
            SELECT lc.*, c.*, c.id as customer_id FROM loyalty_cards lc
            JOIN customers c ON lc.customer_id = c.id
            WHERE lc.card_number = ? AND lc.status = 'active'
        ");
        $stmt->execute([$cardNumber]);
        $card = $stmt->fetch();
        
        if (!$card) {
            echo json_encode([
                'success' => false,
                'message' => 'Card not found or inactive',
                'card_number' => $cardNumber
            ]);
            return;
        }
        
        // Check expiry
        if ($card['expiry_date'] && strtotime($card['expiry_date']) < time()) {
            echo json_encode([
                'success' => false,
                'message' => 'Loyalty card has expired',
                'expiry_date' => $card['expiry_date']
            ]);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Card scanned successfully',
            'data' => [
                'card_id' => $card['id'],
                'card_number' => $card['card_number'],
                'customer_id' => $card['customer_id'],
                'customer_name' => $card['full_name'],
                'customer_code' => $card['customer_code'],
                'available_points' => floatval($card['available_points']),
                'contact_number' => $card['contact_number'],
                'status' => $card['status']
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Scan card error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error scanning card']);
    }
}

/**
 * Get customer information
 */
function getCustomerInfo() {
    global $pdo;
    
    $customerId = $_GET['customer_id'] ?? null;
    
    if (!$customerId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Customer ID required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.*,
                COUNT(DISTINCT s.id) as total_transactions,
                SUM(CASE WHEN s.status = 'completed' THEN s.total_amount ELSE 0 END) as total_spent
            FROM customers c
            LEFT JOIN sales s ON c.id = s.customer_id
            WHERE c.id = ?
            GROUP BY c.id
        ");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Customer not found']);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'customer_id' => $customer['id'],
                'customer_name' => $customer['full_name'],
                'customer_code' => $customer['customer_code'],
                'available_points' => floatval($customer['available_points']),
                'total_points_earned' => floatval($customer['total_points_earned']),
                'total_points_redeemed' => floatval($customer['total_points_redeemed']),
                'total_transactions' => intval($customer['total_transactions']),
                'total_spent' => floatval($customer['total_spent'] ?? 0),
                'status' => $customer['status']
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Get customer info error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error retrieving customer info']);
    }
}

/**
 * Apply points to transaction
 */
function applyPointsToTransaction() {
    global $pdo;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $customerId = $data['customer_id'] ?? null;
    $cardId = $data['card_id'] ?? null;
    $transactionAmount = floatval($data['transaction_amount'] ?? 0);
    $transactionId = $data['transaction_id'] ?? null;
    $transactionType = $data['transaction_type'] ?? 'fuel'; // fuel, products, both
    
    if (!$customerId || !$cardId || $transactionAmount <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }
    
    try {
        // Get active loyalty rule
        $ruleStmt = $pdo->prepare("
            SELECT * FROM loyalty_rules
            WHERE rule_type = 'earning' 
            AND status = 'active'
            AND (applies_to = 'all' OR applies_to = ?)
            ORDER BY minimum_purchase ASC
            LIMIT 1
        ");
        $ruleStmt->execute([$transactionType]);
        $rule = $ruleStmt->fetch();
        
        // Calculate points
        $pointsEarned = 0;
        if ($rule) {
            if ($transactionAmount >= $rule['minimum_purchase']) {
                $pointsEarned = round(($transactionAmount / $rule['amount_spent']) * $rule['points_value'] * $rule['multiplier']);
            }
        } else {
            // Default: 1 point per 100 PHP
            $pointsEarned = floor($transactionAmount / 100);
        }
        
        // Ensure at least 1 point for purchases above 1 PHP
        if ($pointsEarned === 0 && $transactionAmount > 1) {
            $pointsEarned = 1;
        }
        
        // Update customer points
        $pdo->beginTransaction();
        
        try {
            $updateStmt = $pdo->prepare("
                UPDATE customers
                SET available_points = available_points + ?,
                    total_points_earned = total_points_earned + ?,
                    total_purchases = total_purchases + ?,
                    total_transactions = total_transactions + 1,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([$pointsEarned, $pointsEarned, $transactionAmount, $customerId]);
            
            // Record in ledger
            $ledgerStmt = $pdo->prepare("
                INSERT INTO loyalty_points_ledger 
                (customer_id, card_id, transaction_type, points_change, reason, transaction_reference, created_at)
                VALUES (?, ?, 'earn', ?, ?, ?, NOW())
            ");
            $ledgerStmt->execute([
                $customerId,
                $cardId,
                $pointsEarned,
                $transactionType . ' transaction: ' . number_format($transactionAmount, 2) . ' PHP',
                $transactionId
            ]);
            
            $pdo->commit();
            
            // Get updated data
            $getStmt = $pdo->prepare("
                SELECT available_points, total_points_earned FROM customers WHERE id = ?
            ");
            $getStmt->execute([$customerId]);
            $customer = $getStmt->fetch();
            
            echo json_encode([
                'success' => true,
                'message' => 'Points applied successfully',
                'data' => [
                    'points_earned' => $pointsEarned,
                    'available_points' => floatval($customer['available_points']),
                    'total_points_earned' => floatval($customer['total_points_earned']),
                    'transaction_amount' => $transactionAmount
                ]
            ]);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
    } catch (Exception $e) {
        error_log("Apply points error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error applying points']);
    }
}

/**
 * Validate QR code
 */
function validateQRCode() {
    global $pdo;
    
    $qrData = $_GET['qr_data'] ?? null;
    
    if (!$qrData) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'QR data required']);
        return;
    }
    
    try {
        $decoded = json_decode($qrData, true);
        $cardNumber = $decoded['card_number'] ?? $qrData;
        
        $stmt = $pdo->prepare("
            SELECT id, card_number, status FROM loyalty_cards
            WHERE card_number = ?
        ");
        $stmt->execute([$cardNumber]);
        $card = $stmt->fetch();
        
        if (!$card) {
            echo json_encode(['success' => false, 'message' => 'Card not found']);
            return;
        }
        
        if ($card['status'] !== 'active') {
            echo json_encode(['success' => false, 'message' => 'Card is not active']);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'QR code is valid',
            'data' => ['card_id' => $card['id']]
        ]);
        
    } catch (Exception $e) {
        error_log("Validate QR error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error validating QR code']);
    }
}

/**
 * Get points summary for customer
 */
function getPointsSummary() {
    global $pdo;
    
    $customerId = $_GET['customer_id'] ?? null;
    
    if (!$customerId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Customer ID required']);
        return;
    }
    
    try {
        // Get current points
        $stmt = $pdo->prepare("
            SELECT available_points, total_points_earned, total_points_redeemed
            FROM customers WHERE id = ?
        ");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Customer not found']);
            return;
        }
        
        // Get recent transactions
        $recentStmt = $pdo->prepare("
            SELECT * FROM loyalty_points_ledger
            WHERE customer_id = ?
            ORDER BY created_at DESC
            LIMIT 10
        ");
        $recentStmt->execute([$customerId]);
        $recentTransactions = $recentStmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => [
                'available_points' => floatval($customer['available_points']),
                'total_earned' => floatval($customer['total_points_earned']),
                'total_redeemed' => floatval($customer['total_points_redeemed']),
                'recent_transactions' => array_map(function($t) {
                    return [
                        'transaction_type' => $t['transaction_type'],
                        'points' => $t['points_change'],
                        'reason' => $t['reason'],
                        'date' => $t['created_at']
                    ];
                }, $recentTransactions)
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Get points summary error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error retrieving points summary']);
    }
}
?>
