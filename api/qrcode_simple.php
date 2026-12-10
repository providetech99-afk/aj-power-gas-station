<?php
/**
 * QR Code API - Simple & Reliable
 * Uses external QR API services
 */

require_once __DIR__ . '/../config/database.php';

// Get action from GET parameter or POST JSON body
$action = $_GET['action'] ?? null;

// If no GET action, try POST JSON body
if (!$action && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $data = json_decode($rawInput, true);
        $action = $data['action'] ?? null;
    }
}

// Default empty if not found
if (!$action) {
    $action = '';
}

// Log incoming requests for debugging
error_log("API Request - Action: '" . $action . "', Method: " . $_SERVER['REQUEST_METHOD'] . ", Body: " . (isset($rawInput) ? substr($rawInput, 0, 100) : 'N/A'));

switch ($action) {
    case 'get_qr_data':
        getQRData();
        break;
        
    case 'scan_card':
        scanLoyaltyCard();
        break;
        
    case 'apply_points':
        applyPointsToTransaction();
        break;
        
    default:
        http_response_code(400);
        error_log("Invalid action: '" . $action . "'. Request body: " . (isset($rawInput) ? $rawInput : 'empty'));
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action: ' . ($action ? '"' . $action . '"' : 'empty'),
            'valid_actions' => ['scan_card', 'apply_points', 'get_qr_data']
        ]);
}

function getQRData() {
    global $pdo;
    
    $cardId = $_GET['card_id'] ?? null;
    if (!$cardId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Card ID required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT lc.*, c.full_name, c.customer_code, c.contact_number,
                   c.total_purchases, c.available_points, c.id as customer_id
            FROM loyalty_cards lc
            JOIN customers c ON lc.customer_id = c.id
            WHERE lc.id = ?
        ");
        $stmt->execute([$cardId]);
        $card = $stmt->fetch();
        
        if (!$card) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Card not found']);
            return;
        }
        
        // Create QR data
        $qrText = $card['card_number'];
        
        // Generate QR code URL
        $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qrText);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'card_id' => $card['id'],
                'card_number' => $card['card_number'],
                'customer_name' => $card['full_name'],
                'customer_code' => $card['customer_code'],
                'contact_number' => $card['contact_number'],
                'available_points' => floatval($card['available_points']),
                'total_purchases' => floatval($card['total_purchases']),
                'issue_date' => $card['issue_date'],
                'expiry_date' => $card['expiry_date'],
                'status' => $card['status'],
                'customer_id' => $card['customer_id'],
                'qr_code' => $qrUrl
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error']);
    }
}

function scanLoyaltyCard() {
    global $pdo;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'POST required']);
        return;
    }
    
    // Get the raw input (action was already extracted in main logic)
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    
    if (!$data) {
        error_log("Invalid JSON received: " . $rawInput);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON format']);
        return;
    }
    
    $cardNumber = trim($data['card_number'] ?? '');
    
    if (!$cardNumber) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Card number required']);
        return;
    }
    
    try {
        // Log the scan attempt
        error_log("Attempting to scan card: " . $cardNumber);
        
        // First, check if card exists at all
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM loyalty_cards WHERE card_number = ?");
        $checkStmt->execute([$cardNumber]);
        $cardExists = $checkStmt->fetchColumn();
        
        if (!$cardExists) {
            error_log("Card not found in database: " . $cardNumber);
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Card not found in system',
                'card_number' => $cardNumber,
                'debug' => 'No card with this number exists'
            ]);
            return;
        }
        
        // Look up the card with all details
        $stmt = $pdo->prepare("
            SELECT lc.id, lc.card_number, lc.status, lc.issue_date, lc.expiry_date,
                   c.id as customer_id, c.full_name, c.customer_code, 
                   c.available_points, c.contact_number, c.total_purchases
            FROM loyalty_cards lc
            JOIN customers c ON lc.customer_id = c.id
            WHERE lc.card_number = ?
            LIMIT 1
        ");
        $stmt->execute([$cardNumber]);
        $card = $stmt->fetch();
        
        if (!$card) {
            error_log("Card found but customer not found: " . $cardNumber);
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Card exists but customer not found',
                'card_number' => $cardNumber
            ]);
            return;
        }
        
        error_log("Card found: " . $card['card_number'] . " - Status: " . $card['status']);
        
        // Check if card is active
        if ($card['status'] !== 'active') {
            error_log("Card status is not active: " . $card['status']);
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Card status is ' . $card['status'] . '. Please contact support.',
                'card_number' => $cardNumber,
                'status' => $card['status']
            ]);
            return;
        }
        
        // Check if card is expired
        if ($card['expiry_date']) {
            $expiryTime = strtotime($card['expiry_date']);
            $nowTime = time();
            
            if ($expiryTime < $nowTime) {
                error_log("Card expired: " . $card['expiry_date']);
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Loyalty card has expired on ' . $card['expiry_date'],
                    'expiry_date' => $card['expiry_date'],
                    'card_number' => $cardNumber
                ]);
                return;
            }
        }
        
        error_log("Card scan successful: " . $card['card_number'] . " - Customer: " . $card['full_name']);
        
        // Return success with card data
        echo json_encode([
            'success' => true,
            'message' => 'Card scanned successfully',
            'data' => [
                'card_id' => intval($card['id']),
                'card_number' => $card['card_number'],
                'customer_id' => intval($card['customer_id']),
                'customer_name' => $card['full_name'],
                'customer_code' => $card['customer_code'],
                'available_points' => floatval($card['available_points']),
                'contact_number' => $card['contact_number'],
                'total_purchases' => floatval($card['total_purchases']),
                'status' => $card['status'],
                'issue_date' => $card['issue_date'],
                'expiry_date' => $card['expiry_date']
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Scan loyalty card error: " . $e->getMessage() . " - Trace: " . $e->getTraceAsString());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

function applyPointsToTransaction() {
    global $pdo;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'POST required']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $customerId = $data['customer_id'] ?? null;
    $cardId = $data['card_id'] ?? null;
    $amount = floatval($data['amount'] ?? 0);
    
    if (!$customerId || !$cardId || $amount <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
        return;
    }
    
    try {
        // Calculate points (1 PHP = 1 point)
        $points = floor($amount);
        
        $pdo->beginTransaction();
        
        // Update customer
        $stmt = $pdo->prepare("
            UPDATE customers 
            SET available_points = available_points + ?,
                total_points_earned = total_points_earned + ?,
                total_purchases = total_purchases + ?,
                total_transactions = total_transactions + 1
            WHERE id = ?
        ");
        $stmt->execute([$points, $points, $amount, $customerId]);
        
        // Log transaction
        $logStmt = $pdo->prepare("
            INSERT INTO loyalty_points_ledger 
            (customer_id, card_id, transaction_type, points_change, reason, created_at)
            VALUES (?, ?, 'earn', ?, ?, NOW())
        ");
        $logStmt->execute([$customerId, $cardId, $points, 'Transaction: ' . number_format($amount, 2)]);
        
        $pdo->commit();
        
        // Get updated balance
        $getStmt = $pdo->prepare("SELECT available_points, total_points_earned FROM customers WHERE id = ?");
        $getStmt->execute([$customerId]);
        $result = $getStmt->fetch();
        
        echo json_encode([
            'success' => true,
            'data' => [
                'points_earned' => $points,
                'available_points' => floatval($result['available_points']),
                'total_earned' => floatval($result['total_points_earned'])
            ]
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error']);
    }
}
?>
