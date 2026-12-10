<?php
/**
 * Vouchers API
 * Handles voucher creation, management, and redemption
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

// Admin-only check for management operations
function requireAdmin() {
    if (!isset($_SESSION['role_name']) || $_SESSION['role_name'] !== 'Administrator') {
        jsonResponse(false, 'Forbidden: Admin access required', null, 403);
        exit;
    }
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($action) {
        case 'create':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            requireAdmin();
            createVoucher();
            break;
            
        case 'list':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            listVouchers();
            break;
            
        case 'get':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getVoucher();
            break;
            
        case 'update':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            requireAdmin();
            updateVoucher();
            break;
            
        case 'delete':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            requireAdmin();
            deleteVoucher();
            break;
            
        case 'assign':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            requireAdmin();
            assignVoucherToCustomer();
            break;
            
        case 'get_assigned':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getAssignedVouchers();
            break;
            
        case 'get_redemptions':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getRedemptions();
            break;
            
        case 'validate':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            validateVoucher();
            break;
            
        default:
            jsonResponse(false, 'Invalid action', null, 400);
    }
} catch (Exception $e) {
    error_log("Vouchers API Error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred: ' . $e->getMessage(), null, 500);
}

// Create voucher
function createVoucher() {
    global $pdo;
    
    $input = getJSONInput();
    
    $voucherCode = $input['voucher_code'] ?? '';
    $voucherName = $input['voucher_name'] ?? '';
    $voucherType = $input['voucher_type'] ?? '';
    $discountValue = $input['discount_value'] ?? 0;
    $minimumPurchase = $input['minimum_purchase'] ?? 0;
    $maximumDiscount = $input['maximum_discount'] ?? 0;
    $validFrom = $input['valid_from'] ?? null;
    $validUntil = $input['valid_until'] ?? null;
    $usageLimit = $input['usage_limit'] ?? 0;
    
    // Validate required fields
    if (empty($voucherCode) || empty($voucherName) || empty($voucherType) || $discountValue <= 0) {
        jsonResponse(false, 'Missing or invalid required fields', null, 400);
    }
    
    try {
        // Check if code already exists
        $stmt = $pdo->prepare("SELECT id FROM vouchers WHERE voucher_code = ?");
        $stmt->execute([$voucherCode]);
        if ($stmt->fetch()) {
            jsonResponse(false, 'Voucher code already exists', null, 400);
        }
        
        // Create voucher
        $stmt = $pdo->prepare("
            INSERT INTO vouchers (
                voucher_code, voucher_name, voucher_type, discount_value,
                minimum_purchase, maximum_discount, valid_from, valid_until,
                usage_limit, created_by, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        
        $stmt->execute([
            $voucherCode, $voucherName, $voucherType, $discountValue,
            $minimumPurchase, $maximumDiscount, $validFrom, $validUntil,
            $usageLimit, $_SESSION['user_id']
        ]);
        
        $voucherId = $pdo->lastInsertId();
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'voucher_created',
            'vouchers',
            "Voucher created: {$voucherCode} - {$voucherName}"
        );
        
        jsonResponse(true, 'Voucher created successfully', ['voucher_id' => $voucherId], 201);
    } catch (PDOException $e) {
        error_log("Create Voucher Error: " . $e->getMessage());
        jsonResponse(false, 'Error creating voucher', null, 500);
    }
}

// List vouchers
function listVouchers() {
    global $pdo;
    
    $page = $_GET['page'] ?? 1;
    $perPage = $_GET['per_page'] ?? 20;
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    
    $offset = ($page - 1) * $perPage;
    
    try {
        // Build query
        $where = ["1=1"];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(voucher_code LIKE ? OR voucher_name LIKE ?)";
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($status)) {
            $where[] = "status = ?";
            $params[] = $status;
        }
        
        $whereClause = implode(' AND ', $where);
        
        // Get total count
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM vouchers WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();
        
        // Get paginated results
        $params[] = $offset;
        $params[] = $perPage;
        
        $stmt = $pdo->prepare("
            SELECT v.*, 
                   COALESCE((SELECT COUNT(*) FROM customer_vouchers WHERE voucher_id = v.id), 0) as times_assigned, 
                   COALESCE((SELECT COUNT(*) FROM voucher_redemptions WHERE voucher_id = v.id), 0) as times_redeemed
            FROM vouchers v
            WHERE {$whereClause}
            ORDER BY v.created_at DESC
            LIMIT ?, ?
        ");
        
        $stmt->execute($params);
        $vouchers = $stmt->fetchAll();
        
        $totalPages = ceil($total / $perPage);
        
        jsonResponse(true, 'Vouchers retrieved', [
            'vouchers' => $vouchers,
            'page' => (int)$page,
            'per_page' => (int)$perPage,
            'total' => $total,
            'total_pages' => $totalPages
        ]);
    } catch (PDOException $e) {
        error_log("List Vouchers Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving vouchers', null, 500);
    }
}

// Get single voucher
function getVoucher() {
    global $pdo;
    
    $voucherId = $_GET['voucher_id'] ?? 0;
    
    if (!$voucherId) {
        jsonResponse(false, 'Missing voucher ID', null, 400);
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT v.*, 
                   COALESCE((SELECT COUNT(*) FROM customer_vouchers WHERE voucher_id = v.id), 0) as times_assigned, 
                   COALESCE((SELECT COUNT(*) FROM voucher_redemptions WHERE voucher_id = v.id), 0) as times_redeemed
            FROM vouchers v
            WHERE v.id = ?
        ");
        
        $stmt->execute([$voucherId]);
        $voucher = $stmt->fetch();
        
        if (!$voucher) {
            jsonResponse(false, 'Voucher not found', null, 404);
        }
        
        jsonResponse(true, 'Voucher retrieved', $voucher);
    } catch (PDOException $e) {
        error_log("Get Voucher Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving voucher', null, 500);
    }
}

// Update voucher
function updateVoucher() {
    global $pdo;
    
    $input = getJSONInput();
    $voucherId = $input['voucher_id'] ?? 0;
    
    if (!$voucherId) {
        jsonResponse(false, 'Missing voucher ID', null, 400);
    }
    
    try {
        // Check if voucher exists
        $stmt = $pdo->prepare("SELECT id FROM vouchers WHERE id = ?");
        $stmt->execute([$voucherId]);
        if (!$stmt->fetch()) {
            jsonResponse(false, 'Voucher not found', null, 404);
        }
        
        // Update allowed fields only
        $updateFields = [];
        $values = [];
        
        $fields = ['voucher_name', 'discount_value', 'minimum_purchase', 'maximum_discount', 
                   'valid_from', 'valid_until', 'usage_limit', 'status'];
        
        foreach ($fields as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "$field = ?";
                $values[] = $input[$field];
            }
        }
        
        if (empty($updateFields)) {
            jsonResponse(false, 'No fields to update', null, 400);
        }
        
        $values[] = $voucherId;
        
        $query = "UPDATE vouchers SET " . implode(", ", $updateFields) . " WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute($values);
        
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'voucher_updated',
            'vouchers',
            "Voucher {$voucherId} updated"
        );
        
        jsonResponse(true, 'Voucher updated successfully');
    } catch (PDOException $e) {
        error_log("Update Voucher Error: " . $e->getMessage());
        jsonResponse(false, 'Error updating voucher', null, 500);
    }
}

// Delete voucher
function deleteVoucher() {
    global $pdo;
    
    $input = getJSONInput();
    $voucherId = $input['voucher_id'] ?? 0;
    
    if (!$voucherId) {
        jsonResponse(false, 'Missing voucher ID', null, 400);
    }
    
    try {
        // Check if voucher has been redeemed
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM voucher_redemptions WHERE voucher_id = ?");
        $stmt->execute([$voucherId]);
        if ($stmt->fetchColumn() > 0) {
            jsonResponse(false, 'Cannot delete voucher that has been redeemed', null, 400);
        }
        
        // Delete voucher
        $stmt = $pdo->prepare("DELETE FROM vouchers WHERE id = ?");
        $stmt->execute([$voucherId]);
        
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'voucher_deleted',
            'vouchers',
            "Voucher {$voucherId} deleted"
        );
        
        jsonResponse(true, 'Voucher deleted successfully');
    } catch (PDOException $e) {
        error_log("Delete Voucher Error: " . $e->getMessage());
        jsonResponse(false, 'Error deleting voucher', null, 500);
    }
}

// Assign voucher to customer
function assignVoucherToCustomer() {
    global $pdo;
    
    $input = getJSONInput();
    $customerId = $input['customer_id'] ?? 0;
    $voucherId = $input['voucher_id'] ?? 0;
    
    if (!$customerId || !$voucherId) {
        jsonResponse(false, 'Missing customer or voucher ID', null, 400);
    }
    
    try {
        // Check if assignment already exists
        $stmt = $pdo->prepare("SELECT id FROM customer_vouchers WHERE customer_id = ? AND voucher_id = ?");
        $stmt->execute([$customerId, $voucherId]);
        if ($stmt->fetch()) {
            jsonResponse(false, 'Voucher already assigned to this customer', null, 400);
        }
        
        // Assign voucher
        $stmt = $pdo->prepare("
            INSERT INTO customer_vouchers (customer_id, voucher_id, assigned_date, assigned_by)
            VALUES (?, ?, CURDATE(), ?)
        ");
        
        $stmt->execute([$customerId, $voucherId, $_SESSION['user_id']]);
        
        jsonResponse(true, 'Voucher assigned successfully', ['assignment_id' => $pdo->lastInsertId()], 201);
    } catch (PDOException $e) {
        error_log("Assign Voucher Error: " . $e->getMessage());
        jsonResponse(false, 'Error assigning voucher', null, 500);
    }
}

// Get assigned vouchers for customer
function getAssignedVouchers() {
    global $pdo;
    
    $customerId = $_GET['customer_id'] ?? 0;
    
    if (!$customerId) {
        jsonResponse(false, 'Missing customer ID', null, 400);
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT v.id, v.voucher_code, v.voucher_name, v.voucher_type, v.discount_value,
                   v.minimum_purchase, v.maximum_discount, v.valid_from, v.valid_until,
                   v.usage_limit, v.status, cv.id as assignment_id, cv.times_used, cv.assigned_date
            FROM vouchers v
            JOIN customer_vouchers cv ON v.id = cv.voucher_id
            WHERE cv.customer_id = ?
            ORDER BY v.created_at DESC
        ");
        
        $stmt->execute([$customerId]);
        $vouchers = $stmt->fetchAll();
        
        jsonResponse(true, 'Assigned vouchers retrieved', ['vouchers' => $vouchers]);
    } catch (PDOException $e) {
        error_log("Get Assigned Vouchers Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving assigned vouchers', null, 500);
    }
}

// Get redemptions
function getRedemptions() {
    global $pdo;
    
    $page = $_GET['page'] ?? 1;
    $perPage = $_GET['per_page'] ?? 20;
    $voucherId = $_GET['voucher_id'] ?? null;
    $customerId = $_GET['customer_id'] ?? null;
    
    $offset = ($page - 1) * $perPage;
    
    try {
        $where = ["1=1"];
        $params = [];
        
        if ($voucherId) {
            $where[] = "vr.voucher_id = ?";
            $params[] = $voucherId;
        }
        
        if ($customerId) {
            $where[] = "vr.customer_id = ?";
            $params[] = $customerId;
        }
        
        $whereClause = implode(' AND ', $where);
        
        // Get total
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM voucher_redemptions vr WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();
        
        // Get redemptions
        $params[] = $offset;
        $params[] = $perPage;
        
        $stmt = $pdo->prepare("
            SELECT vr.*, v.voucher_code, v.voucher_name, c.full_name as customer_name, s.id as sale_id
            FROM voucher_redemptions vr
            LEFT JOIN vouchers v ON vr.voucher_id = v.id
            LEFT JOIN customers c ON vr.customer_id = c.id
            LEFT JOIN sales s ON vr.sale_id = s.id
            WHERE {$whereClause}
            ORDER BY vr.created_at DESC
            LIMIT ?, ?
        ");
        
        $stmt->execute($params);
        $redemptions = $stmt->fetchAll();
        
        $totalPages = ceil($total / $perPage);
        
        jsonResponse(true, 'Redemptions retrieved', [
            'redemptions' => $redemptions,
            'page' => (int)$page,
            'per_page' => (int)$perPage,
            'total' => $total,
            'total_pages' => $totalPages
        ]);
    } catch (PDOException $e) {
        error_log("Get Redemptions Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving redemptions', null, 500);
    }
}

// Validate voucher for redemption
function validateVoucher() {
    global $pdo;
    
    $input = getJSONInput();
    $voucherCode = $input['voucher_code'] ?? '';
    $customerId = $input['customer_id'] ?? 0;
    $purchaseAmount = $input['purchase_amount'] ?? 0;
    
    if (empty($voucherCode)) {
        jsonResponse(false, 'Missing voucher code', null, 400);
    }
    
    try {
        // Get voucher
        $stmt = $pdo->prepare("SELECT * FROM vouchers WHERE voucher_code = ?");
        $stmt->execute([$voucherCode]);
        $voucher = $stmt->fetch();
        
        if (!$voucher) {
            jsonResponse(false, 'Invalid voucher code', null, 404);
        }
        
        // Check status
        if ($voucher['status'] !== 'active') {
            jsonResponse(false, 'Voucher is not active', null, 400);
        }
        
        // Check validity period
        $today = date('Y-m-d');
        if ($voucher['valid_from'] && $today < $voucher['valid_from']) {
            jsonResponse(false, 'Voucher is not yet valid', null, 400);
        }
        
        if ($voucher['valid_until'] && $today > $voucher['valid_until']) {
            jsonResponse(false, 'Voucher has expired', null, 400);
        }
        
        // Check usage limit
        if ($voucher['usage_limit'] > 0) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM voucher_redemptions WHERE voucher_id = ?");
            $stmt->execute([$voucher['id']]);
            $redeemCount = $stmt->fetchColumn();
            
            if ($redeemCount >= $voucher['usage_limit']) {
                jsonResponse(false, 'Voucher usage limit reached', null, 400);
            }
        }
        
        // Check minimum purchase
        if ($voucher['minimum_purchase'] > 0 && $purchaseAmount < $voucher['minimum_purchase']) {
            jsonResponse(false, 'Purchase amount below minimum requirement', null, 400);
        }
        
        // Calculate discount
        $discount = 0;
        if ($voucher['voucher_type'] === 'fixed_amount') {
            $discount = $voucher['discount_value'];
        } elseif ($voucher['voucher_type'] === 'percentage') {
            $discount = ($purchaseAmount * $voucher['discount_value']) / 100;
        } else {
            $discount = $voucher['discount_value'];
        }
        
        // Apply maximum discount cap if set
        if ($voucher['maximum_discount'] > 0 && $discount > $voucher['maximum_discount']) {
            $discount = $voucher['maximum_discount'];
        }
        
        jsonResponse(true, 'Voucher is valid', [
            'voucher' => $voucher,
            'discount' => round($discount, 2)
        ]);
    } catch (PDOException $e) {
        error_log("Validate Voucher Error: " . $e->getMessage());
        jsonResponse(false, 'Error validating voucher', null, 500);
    }
}
?>
