<?php
/**
 * Loyalty Cards API
 * Handles loyalty card and points operations
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Check authentication
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', null, 401);
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($action) {
        case 'create_card':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            createLoyaltyCard();
            break;
            
        case 'get_card':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getLoyaltyCard();
            break;
            
        case 'list_cards':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            listLoyaltyCards();
            break;
            
        case 'update_card':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            updateLoyaltyCard();
            break;
            
        case 'search_by_card':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            searchByCard();
            break;
            
        default:
            jsonResponse(false, 'Invalid action', null, 400);
    }
} catch (Exception $e) {
    error_log("Loyalty API Error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred: ' . $e->getMessage(), null, 500);
}

/**
 * Create loyalty card for customer
 */
function createLoyaltyCard() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $customerId = $input['customer_id'] ?? null;
    
    if (!$customerId) {
        jsonResponse(false, 'Customer ID is required');
    }
    
    try {
        // Check if customer exists
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            jsonResponse(false, 'Customer not found');
        }
        
        // Check if customer already has an active card
        $stmt = $pdo->prepare("SELECT id FROM loyalty_cards WHERE customer_id = ? AND status = 'active'");
        $stmt->execute([$customerId]);
        if ($stmt->fetch()) {
            jsonResponse(false, 'Customer already has an active loyalty card');
        }
        
        // Generate unique card number
        $cardNumber = 'LC-' . date('Y') . '-' . str_pad($customerId, 6, '0', STR_PAD_LEFT);
        
        // Ensure uniqueness
        $stmt = $pdo->prepare("SELECT id FROM loyalty_cards WHERE card_number = ?");
        $stmt->execute([$cardNumber]);
        $counter = 1;
        while ($stmt->fetch()) {
            $cardNumber = 'LC-' . date('Y') . '-' . str_pad($customerId, 6, '0', STR_PAD_LEFT) . '-' . $counter;
            $stmt->execute([$cardNumber]);
            $counter++;
        }
        
        // Generate QR code data (in real implementation, use QR library)
        $qrCode = base64_encode($cardNumber);
        
        // Calculate expiry date if applicable
        $expiryDays = getSetting($pdo, 'loyalty_card_expiry_days', 0);
        $expiryDate = $expiryDays > 0 ? date('Y-m-d', strtotime("+{$expiryDays} days")) : null;
        
        // Insert loyalty card
        $stmt = $pdo->prepare("
            INSERT INTO loyalty_cards (
                card_number, customer_id, qr_code, barcode, 
                issue_date, expiry_date, status, issued_by
            ) VALUES (?, ?, ?, ?, CURDATE(), ?, 'active', ?)
        ");
        
        $stmt->execute([
            $cardNumber,
            $customerId,
            $qrCode,
            $cardNumber, // Barcode same as card number
            $expiryDate,
            $_SESSION['user_id']
        ]);
        
        $cardId = $pdo->lastInsertId();
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'loyalty_card_created',
            'loyalty',
            "Loyalty card created: {$cardNumber} for customer {$customer['customer_code']}"
        );
        
        jsonResponse(true, 'Loyalty card created successfully', [
            'card_id' => $cardId,
            'card_number' => $cardNumber
        ]);
        
    } catch (PDOException $e) {
        error_log("Create Loyalty Card Error: " . $e->getMessage());
        jsonResponse(false, 'Error creating loyalty card', null, 500);
    }
}

/**
 * Get loyalty card details
 */
function getLoyaltyCard() {
    global $pdo;
    
    $cardId = $_GET['id'] ?? null;
    
    if (!$cardId) {
        jsonResponse(false, 'Card ID is required');
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT lc.*, 
                   c.customer_code, c.full_name as customer_name, 
                   c.contact_number, c.available_points,
                   u.full_name as issued_by_name
            FROM loyalty_cards lc
            JOIN customers c ON lc.customer_id = c.id
            LEFT JOIN users u ON lc.issued_by = u.id
            WHERE lc.id = ?
        ");
        $stmt->execute([$cardId]);
        $card = $stmt->fetch();
        
        if (!$card) {
            jsonResponse(false, 'Loyalty card not found');
        }
        
        jsonResponse(true, 'Loyalty card retrieved successfully', $card);
        
    } catch (PDOException $e) {
        error_log("Get Loyalty Card Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving loyalty card', null, 500);
    }
}

/**
 * List loyalty cards
 */
function listLoyaltyCards() {
    global $pdo;
    
    $page = $_GET['page'] ?? 1;
    $perPage = $_GET['per_page'] ?? 20;
    $offset = ($page - 1) * $perPage;
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    
    $where = ["1=1"];
    $params = [];
    
    if ($search) {
        $where[] = "(lc.card_number LIKE ? OR c.full_name LIKE ? OR c.customer_code LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    if ($status) {
        $where[] = "lc.status = ?";
        $params[] = $status;
    }
    
    $whereClause = implode(' AND ', $where);
    
    // Get total count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM loyalty_cards lc
        JOIN customers c ON lc.customer_id = c.id
        WHERE {$whereClause}
    ");
    $stmt->execute($params);
    $total = $stmt->fetchColumn();
    
    // Get cards
    $params[] = $offset;
    $params[] = $perPage;
    
    $stmt = $pdo->prepare("
        SELECT lc.*, 
               c.customer_code, c.full_name as customer_name,
               c.contact_number, c.available_points
        FROM loyalty_cards lc
        JOIN customers c ON lc.customer_id = c.id
        WHERE {$whereClause}
        ORDER BY lc.created_at DESC
        LIMIT ?, ?
    ");
    $stmt->execute($params);
    $cards = $stmt->fetchAll();
    
    jsonResponse(true, 'Loyalty cards retrieved successfully', [
        'cards' => $cards,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => ceil($total / $perPage)
    ]);
}

/**
 * Update loyalty card status
 */
function updateLoyaltyCard() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $cardId = $input['card_id'] ?? null;
    $status = $input['status'] ?? null;
    
    if (!$cardId || !$status) {
        jsonResponse(false, 'Card ID and status are required');
    }
    
    if (!in_array($status, ['active', 'inactive', 'blocked', 'expired'])) {
        jsonResponse(false, 'Invalid status');
    }
    
    try {
        // Get card details
        $stmt = $pdo->prepare("SELECT card_number FROM loyalty_cards WHERE id = ?");
        $stmt->execute([$cardId]);
        $card = $stmt->fetch();
        
        if (!$card) {
            jsonResponse(false, 'Loyalty card not found');
        }
        
        // Update status
        $stmt = $pdo->prepare("UPDATE loyalty_cards SET status = ? WHERE id = ?");
        $stmt->execute([$status, $cardId]);
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'loyalty_card_updated',
            'loyalty',
            "Loyalty card {$card['card_number']} status changed to {$status}"
        );
        
        jsonResponse(true, 'Loyalty card updated successfully');
        
    } catch (PDOException $e) {
        error_log("Update Loyalty Card Error: " . $e->getMessage());
        jsonResponse(false, 'Error updating loyalty card', null, 500);
    }
}

/**
 * Search customer by card number (for POS)
 */
function searchByCard() {
    global $pdo;
    
    $cardNumber = $_GET['card_number'] ?? '';
    
    if (empty($cardNumber)) {
        jsonResponse(false, 'Card number is required');
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, lc.card_number, lc.status as card_status
            FROM customers c
            JOIN loyalty_cards lc ON c.id = lc.customer_id
            WHERE lc.card_number = ? AND lc.status = 'active'
        ");
        $stmt->execute([$cardNumber]);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            jsonResponse(false, 'No active loyalty card found with this number');
        }
        
        jsonResponse(true, 'Customer found', $customer);
        
    } catch (PDOException $e) {
        error_log("Search By Card Error: " . $e->getMessage());
        jsonResponse(false, 'Error searching customer', null, 500);
    }
}
?>
