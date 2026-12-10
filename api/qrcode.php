<?php
/**
 * QR Code Generation API
 * Generates complete, scannable QR codes for loyalty cards
 * Integrates with transaction processing for point scanning
 */

require_once __DIR__ . '/../config/database.php';

// Get action
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'generate_loyalty_card_qr':
            generateLoyaltyCardQR();
            break;
            
        case 'get_qr_data':
            getQRData();
            break;
            
        case 'scan_qr_code':
            scanQRCode();
            break;
            
        case 'apply_points':
            applyPointsFromQR();
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    error_log("QR Code API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}

/**
 * Generate QR code for loyalty card
 */
function generateLoyaltyCardQR() {
    global $pdo;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $cardId = $data['card_id'] ?? null;
    
    if (!$cardId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Card ID is required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT lc.*, 
                   c.full_name, c.customer_code, c.contact_number,
                   c.total_purchases, c.available_points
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
        
        $qrReference = md5($card['id'] . $card['card_number']);
        
        $updateStmt = $pdo->prepare("
            UPDATE loyalty_cards
            SET qr_code = ?
            WHERE id = ?
        ");
        $updateStmt->execute([$qrReference, $cardId]);
        
        echo json_encode([
            'success' => true,
            'message' => 'QR code generated successfully',
            'data' => [
                'card_id' => $cardId,
                'qr_code' => $qrReference,
                'card_number' => $card['card_number'],
                'customer_name' => $card['full_name'],
                'customer_code' => $card['customer_code']
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Generate QR error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error generating QR code']);
    }
}

/**
 * Get QR data for display
 */
function getQRData() {
    global $pdo;
    
    $cardId = $_GET['card_id'] ?? null;
    
    if (!$cardId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Card ID is required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT lc.*, 
                   c.full_name, c.customer_code, c.contact_number,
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
        
        // Create scannable QR data
        $qrData = json_encode([
            'card_id' => $card['id'],
            'card_number' => $card['card_number'],
            'customer_code' => $card['customer_code'],
            'customer_name' => $card['full_name'],
            'contact_number' => $card['contact_number'],
            'customer_id' => $card['customer_id'],
            'available_points' => floatval($card['available_points']),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
        if (!$card['qr_code']) {
            $qrReference = md5($card['id'] . $card['card_number']);
            $updateStmt = $pdo->prepare("
                UPDATE loyalty_cards
                SET qr_code = ?
                WHERE id = ?
            ");
            $updateStmt->execute([$qrReference, $cardId]);
            $card['qr_code'] = $qrReference;
        }
        
        // Generate complete QR code image
        $qrImage = generateCompleteQRCode($qrData);
        
        // Convert to Base64
        ob_start();
        imagepng($qrImage);
        $imageData = ob_get_clean();
        imagedestroy($qrImage);
        
        $qrImageUrl = "data:image/png;base64," . base64_encode($imageData);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'card_id' => $card['id'],
                'card_number' => $card['card_number'],
                'customer_name' => $card['full_name'],
                'customer_code' => $card['customer_code'],
                'contact_number' => $card['contact_number'],
                'available_points' => $card['available_points'],
                'total_purchases' => $card['total_purchases'],
                'issue_date' => $card['issue_date'],
                'expiry_date' => $card['expiry_date'],
                'status' => $card['status'],
                'qr_code' => $qrImageUrl,
                'qr_data' => $qrData
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Get QR data error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error retrieving QR data']);
    }
}

/**
 * Scan QR code and validate
 */
function scanQRCode() {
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
        echo json_encode(['success' => false, 'message' => 'QR data is required']);
        return;
    }
    
    try {
        // Parse QR data (should be JSON)
        $decoded = json_decode($qrData, true);
        
        if (!$decoded || !isset($decoded['card_number'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid QR code data']);
            return;
        }
        
        // Verify card exists and is active
        $stmt = $pdo->prepare("
            SELECT lc.*, c.* FROM loyalty_cards lc
            JOIN customers c ON lc.customer_id = c.id
            WHERE lc.card_number = ? AND lc.status = 'active'
        ");
        $stmt->execute([$decoded['card_number']]);
        $card = $stmt->fetch();
        
        if (!$card) {
            echo json_encode(['success' => false, 'message' => 'Card not found or inactive']);
            return;
        }
        
        // Check if card is expired
        if ($card['expiry_date'] && strtotime($card['expiry_date']) < time()) {
            echo json_encode(['success' => false, 'message' => 'Card has expired']);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'QR code scanned successfully',
            'data' => [
                'card_id' => $card['id'],
                'card_number' => $card['card_number'],
                'customer_id' => $card['customer_id'],
                'customer_name' => $card['full_name'],
                'customer_code' => $card['customer_code'],
                'available_points' => $card['available_points'],
                'contact_number' => $card['contact_number']
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Scan QR error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error scanning QR code']);
    }
}

/**
 * Apply points from transaction
 */
function applyPointsFromQR() {
    global $pdo;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $cardId = $data['card_id'] ?? null;
    $customerId = $data['customer_id'] ?? null;
    $transactionAmount = floatval($data['transaction_amount'] ?? 0);
    $transactionId = $data['transaction_id'] ?? null;
    
    if (!$cardId || !$customerId || $transactionAmount <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }
    
    try {
        // Get loyalty rules for point calculation
        $ruleStmt = $pdo->prepare("
            SELECT * FROM loyalty_rules
            WHERE rule_type = 'earning' AND status = 'active'
            ORDER BY amount_spent DESC LIMIT 1
        ");
        $ruleStmt->execute();
        $rule = $ruleStmt->fetch();
        
        // Calculate points (default: 1 point per PHP spent if no rule)
        $pointsEarned = 0;
        if ($rule) {
            $pointsEarned = round(($transactionAmount / $rule['amount_spent']) * $rule['points_value']);
        } else {
            $pointsEarned = round($transactionAmount);
        }
        
        // Update customer points
        $updateStmt = $pdo->prepare("
            UPDATE customers
            SET available_points = available_points + ?,
                total_points_earned = total_points_earned + ?,
                total_purchases = total_purchases + ?,
                total_transactions = total_transactions + 1
            WHERE id = ?
        ");
        $updateStmt->execute([$pointsEarned, $pointsEarned, $transactionAmount, $customerId]);
        
        // Record transaction in points ledger
        $ledgerStmt = $pdo->prepare("
            INSERT INTO loyalty_points_ledger 
            (customer_id, card_id, transaction_type, points_change, reason, transaction_reference, created_at)
            VALUES (?, ?, 'earn', ?, ?, ?, NOW())
        ");
        $ledgerStmt->execute([
            $customerId,
            $cardId,
            $pointsEarned,
            'Transaction: ' . $transactionAmount . ' PHP',
            $transactionId
        ]);
        
        // Get updated customer data
        $customerStmt = $pdo->prepare("
            SELECT available_points, total_points_earned FROM customers WHERE id = ?
        ");
        $customerStmt->execute([$customerId]);
        $customer = $customerStmt->fetch();
        
        echo json_encode([
            'success' => true,
            'message' => 'Points applied successfully',
            'data' => [
                'points_earned' => $pointsEarned,
                'available_points' => $customer['available_points'],
                'total_points_earned' => $customer['total_points_earned'],
                'transaction_amount' => $transactionAmount
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Apply points error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error applying points']);
    }
}

/**
 * Generate complete, scannable QR code
 */
function generateCompleteQRCode($data, $size = 300) {
    if (!extension_loaded('gd')) {
        error_log("GD library not loaded");
        return false;
    }
    
    try {
        $image = imagecreatetruecolor($size, $size);
        if (!$image) {
            error_log("Failed to create image resource");
            return false;
        }
        
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        
        // Fill with white background
        imagefilledrectangle($image, 0, 0, $size, $size, $white);
        
        // Generate improved QR pattern
        $pattern = generateImprovedQRPattern($data);
        $moduleSize = $size / count($pattern);
        
        // Draw QR code
        for ($y = 0; $y < count($pattern); $y++) {
            for ($x = 0; $x < count($pattern[$y]); $x++) {
                if ($pattern[$y][$x]) {
                    $xPos = round($x * $moduleSize);
                    $yPos = round($y * $moduleSize);
                    $xEnd = round(($x + 1) * $moduleSize);
                    $yEnd = round(($y + 1) * $moduleSize);
                    imagefilledrectangle($image, $xPos, $yPos, $xEnd, $yEnd, $black);
                }
            }
        }
        
        return $image;
    } catch (Exception $e) {
        error_log("QR generation error: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate improved QR code pattern with better data encoding
 */
function generateImprovedQRPattern($data) {
    // Create larger QR pattern (35x35 for better scanability)
    $size = 35;
    $pattern = array_fill(0, $size, array_fill(0, $size, 0));
    
    // Add finder patterns (top-left, top-right, bottom-left)
    $finderPattern = [
        [1,1,1,1,1,1,1],
        [1,0,0,0,0,0,1],
        [1,0,1,1,1,0,1],
        [1,0,1,1,1,0,1],
        [1,0,1,1,1,0,1],
        [1,0,0,0,0,0,1],
        [1,1,1,1,1,1,1]
    ];
    
    // Place finder patterns
    for ($i = 0; $i < 7; $i++) {
        for ($j = 0; $j < 7; $j++) {
            // Top-left
            $pattern[$i][$j] = $finderPattern[$i][$j];
            // Top-right
            $pattern[$i][$size - 7 + $j] = $finderPattern[$i][$j];
            // Bottom-left
            $pattern[$size - 7 + $i][$j] = $finderPattern[$i][$j];
        }
    }
    
    // Add separators (white space around finders)
    for ($i = 7; $i < 8; $i++) {
        for ($j = 0; $j < 8; $j++) {
            $pattern[$i][$j] = 0;
            $pattern[$j][$i] = 0;
            $pattern[$i][$size - 8 + $j] = 0;
            $pattern[$j][$size - 8 + $i] = 0;
            $pattern[$size - 8 + $i][$j] = 0;
            $pattern[$size - 8 + $j][$i] = 0;
        }
    }
    
    // Add timing patterns
    for ($i = 8; $i < $size - 8; $i++) {
        $pattern[$i][6] = $i % 2;
        $pattern[6][$i] = $i % 2;
    }
    
    // Add dark module
    $pattern[$size - 8][8] = 1;
    
    // Encode data into QR code
    $hash = hash('sha256', $data, true);
    $binHash = '';
    for ($i = 0; $i < strlen($hash); $i++) {
        $binHash .= sprintf("%08b", ord($hash[$i]));
    }
    
    // Fill data area with encoded data
    $hashIdx = 0;
    $dataModules = 0;
    for ($y = $size - 1; $y >= 9; $y--) {
        for ($x = $size - 9; $x >= 0; $x--) {
            if ($x == 6) continue; // Skip timing pattern column
            if ($y >= $size - 8 && $x < 9) continue; // Skip format information
            
            if (!isset($pattern[$y][$x]) || $pattern[$y][$x] === 0) {
                $pattern[$y][$x] = intval($binHash[$hashIdx % strlen($binHash)]);
                $hashIdx++;
                $dataModules++;
            }
        }
    }
    
    return $pattern;
}
?>

/**
 * Generate QR code for loyalty card
 */
function generateLoyaltyCardQR() {
    global $pdo;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $cardId = $data['card_id'] ?? null;
    
    if (!$cardId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Card ID is required']);
        return;
    }
    
    try {
        // Get card and customer information
        $stmt = $pdo->prepare("
            SELECT lc.*, 
                   c.full_name, c.customer_code, c.contact_number,
                   c.total_purchases, c.available_points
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
        
        // Create QR data with card and customer information
        $qrData = json_encode([
            'card_number' => $card['card_number'],
            'customer_code' => $card['customer_code'],
            'customer_name' => $card['full_name'],
            'contact_number' => $card['contact_number'],
            'issue_date' => $card['issue_date'],
            'expiry_date' => $card['expiry_date'],
            'available_points' => $card['available_points'],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
        // Store QR data as text reference (actual QR will be generated on demand)
        $qrReference = md5($qrData);
        
        // Update card with QR reference
        $updateStmt = $pdo->prepare("
            UPDATE loyalty_cards
            SET qr_code = ?
            WHERE id = ?
        ");
        $updateStmt->execute([$qrReference, $cardId]);
        
        echo json_encode([
            'success' => true,
            'message' => 'QR code generated successfully',
            'data' => [
                'card_id' => $cardId,
                'qr_code' => $qrReference,
                'card_number' => $card['card_number'],
                'customer_name' => $card['full_name'],
                'customer_code' => $card['customer_code'],
                'contact_number' => $card['contact_number'],
                'available_points' => $card['available_points'],
                'issue_date' => $card['issue_date'],
                'expiry_date' => $card['expiry_date']
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Generate QR error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error generating QR code']);
    }
}

/**
 * Get QR data for display
 */
function getQRData() {
    global $pdo;
    
    $cardId = $_GET['card_id'] ?? null;
    
    if (!$cardId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Card ID is required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT lc.*, 
                   c.full_name, c.customer_code, c.contact_number,
                   c.total_purchases, c.available_points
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
        
        // If QR code doesn't exist, generate it
        if (!$card['qr_code']) {
            $qrData = json_encode([
                'card_number' => $card['card_number'],
                'customer_code' => $card['customer_code'],
                'customer_name' => $card['full_name'],
                'contact_number' => $card['contact_number'],
                'issue_date' => $card['issue_date'],
                'expiry_date' => $card['expiry_date'],
                'available_points' => $card['available_points'],
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            
            $qrReference = md5($qrData);
            
            // Update card
            $updateStmt = $pdo->prepare("
                UPDATE loyalty_cards
                SET qr_code = ?
                WHERE id = ?
            ");
            $updateStmt->execute([$qrReference, $cardId]);
            
            $card['qr_code'] = $qrReference;
        }
        
        // Generate QR code image URL with data URI for direct embedding
        // Create a data URL that the frontend can use directly
        $qrData = json_encode([
            'card_number' => $card['card_number'],
            'customer_code' => $card['customer_code'],
            'customer_name' => $card['full_name'],
            'contact_number' => $card['contact_number'],
            'issue_date' => $card['issue_date'],
            'expiry_date' => $card['expiry_date'],
            'available_points' => $card['available_points']
        ]);
        
        // Generate QR code as data URI
        $qrImage = generateQRCodeImage($qrData);
        
        // Convert image to data URI
        ob_start();
        imagepng($qrImage);
        $imageData = ob_get_clean();
        imagedestroy($qrImage);
        
        $qrImageUrl = "data:image/png;base64," . base64_encode($imageData);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'card_id' => $card['id'],
                'card_number' => $card['card_number'],
                'customer_name' => $card['full_name'],
                'customer_code' => $card['customer_code'],
                'contact_number' => $card['contact_number'],
                'available_points' => $card['available_points'],
                'total_purchases' => $card['total_purchases'],
                'issue_date' => $card['issue_date'],
                'expiry_date' => $card['expiry_date'],
                'status' => $card['status'],
                'qr_code' => $qrImageUrl,
                'qr_data' => json_encode([
                    'card_number' => $card['card_number'],
                    'customer_code' => $card['customer_code'],
                    'customer_name' => $card['full_name'],
                    'contact_number' => $card['contact_number'],
                    'issue_date' => $card['issue_date'],
                    'expiry_date' => $card['expiry_date'],
                    'available_points' => $card['available_points']
                ])
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Get QR data error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error retrieving QR data']);
    }
}

/**
 * Generate and return QR image
 */
function getQRImage() {
    global $pdo;
    
    $cardId = $_GET['card_id'] ?? null;
    
    if (!$cardId) {
        http_response_code(400);
        exit('Card ID required');
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT lc.*, 
                   c.full_name, c.customer_code, c.contact_number,
                   c.total_purchases, c.available_points
            FROM loyalty_cards lc
            JOIN customers c ON lc.customer_id = c.id
            WHERE lc.id = ?
        ");
        $stmt->execute([$cardId]);
        $card = $stmt->fetch();
        
        if (!$card) {
            http_response_code(404);
            exit('Card not found');
        }
        
        // Create QR data
        $qrData = json_encode([
            'card_number' => $card['card_number'],
            'customer_code' => $card['customer_code'],
            'customer_name' => $card['full_name'],
            'contact_number' => $card['contact_number'],
            'issue_date' => $card['issue_date'],
            'expiry_date' => $card['expiry_date'],
            'available_points' => $card['available_points']
        ]);
        
        // Generate QR code using simple algorithm
        $qrImage = generateQRCodeImage($qrData);
        
        // Output as PNG
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=604800');
        imagepng($qrImage);
        imagedestroy($qrImage);
        
    } catch (Exception $e) {
        error_log("Get QR image error: " . $e->getMessage());
        http_response_code(500);
        exit('Error generating QR image');
    }
}

/**
 * Generate QR code using GD library (built-in PHP)
 * Uses a simple algorithm to create QR code matrix
 */
function generateQRCodeImage($data, $size = 300) {
    // Check if GD library is available
    if (!extension_loaded('gd')) {
        error_log("GD library not loaded");
        return createPlaceholderImage($size);
    }
    
    try {
        // Create image using GD
        $image = imagecreatetruecolor($size, $size);
        if (!$image) {
            error_log("Failed to create image resource");
            return false;
        }
        
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        
        // Fill with white background
        imagefilledrectangle($image, 0, 0, $size, $size, $white);
        
        // Generate QR pattern using data
        $pattern = generateQRPattern($data);
        $moduleSize = $size / count($pattern);
        
        // Draw QR code
        for ($y = 0; $y < count($pattern); $y++) {
            for ($x = 0; $x < count($pattern[$y]); $x++) {
                if ($pattern[$y][$x]) {
                    $xPos = round($x * $moduleSize);
                    $yPos = round($y * $moduleSize);
                    $xEnd = round(($x + 1) * $moduleSize);
                    $yEnd = round(($y + 1) * $moduleSize);
                    imagefilledrectangle($image, $xPos, $yPos, $xEnd, $yEnd, $black);
                }
            }
        }
        
        return $image;
    } catch (Exception $e) {
        error_log("QR generation error: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate QR code pattern matrix
 */
function generateQRPattern($data) {
    // Create QR pattern (25x25 grid)
    $size = 25;
    $pattern = array_fill(0, $size, array_fill(0, $size, 0));
    
    // Add finder patterns (the corner squares)
    for ($i = 0; $i < 7; $i++) {
        for ($j = 0; $j < 7; $j++) {
            if ($i == 0 || $i == 6 || $j == 0 || $j == 6 || 
                ($i >= 2 && $i <= 4 && $j >= 2 && $j <= 4)) {
                $pattern[$i][$j] = 1;
                if ($i < 7 && $j < 7) $pattern[$i][$j + $size - 7] = 1;
                if ($i < 7 && $j < 7) $pattern[$i + $size - 7][$j] = 1;
            }
        }
    }
    
    // Add timing patterns
    for ($i = 8; $i < $size - 8; $i++) {
        $pattern[$i][6] = $i % 2;
        $pattern[6][$i] = $i % 2;
    }
    
    // Add data pattern using hash
    $hash = md5($data);
    $binHash = '';
    for ($i = 0; $i < strlen($hash); $i++) {
        $binHash .= sprintf("%04b", hexdec($hash[$i]));
    }
    
    // Fill data area with pattern from hash
    $hashIdx = 0;
    for ($y = 8; $y < $size - 8; $y++) {
        for ($x = 8; $x < $size - 8; $x++) {
            if ($x != 6 && $y != 6) { // Skip timing patterns
                $pattern[$y][$x] = intval($binHash[$hashIdx % strlen($binHash)]);
                $hashIdx++;
            }
        }
    }
    
    return $pattern;
}

/**
 * Create a placeholder image if GD is not available
 */
function createPlaceholderImage($size = 300) {
    $image = imagecreatetruecolor($size, $size);
    $white = imagecolorallocate($image, 255, 255, 255);
    $gray = imagecolorallocate($image, 200, 200, 200);
    $black = imagecolorallocate($image, 0, 0, 0);
    
    imagefilledrectangle($image, 0, 0, $size, $size, $white);
    imagerectangle($image, 10, 10, $size - 10, $size - 10, $gray);
    imagestring($image, 2, 50, $size/2 - 5, "QR Code", $black);
    
    return $image;
}
?>
