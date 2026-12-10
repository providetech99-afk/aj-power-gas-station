<?php
/**
 * Customers API
 * Handles customer management operations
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
        case 'create':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            createCustomer();
            break;
            
        case 'update':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            updateCustomer();
            break;
            
        case 'get':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getCustomer();
            break;
            
        case 'list':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            listCustomers();
            break;
            
        case 'search':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            searchCustomers();
            break;
            
        case 'delete':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            deleteCustomer();
            break;
            
        case 'purchase_history':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getPurchaseHistory();
            break;
            
        case 'points_history':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getPointsHistory();
            break;
            
        default:
            jsonResponse(false, 'Invalid action', null, 400);
    }
} catch (Exception $e) {
    error_log("Customers API Error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred: ' . $e->getMessage(), null, 500);
}

/**
 * Create a new customer
 */
function createCustomer() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $fullName = $input['full_name'] ?? '';
    $contactNumber = $input['contact_number'] ?? '';
    $email = $input['email'] ?? '';
    $address = $input['address'] ?? '';
    $dateOfBirth = $input['date_of_birth'] ?? null;
    
    if (empty($fullName)) {
        jsonResponse(false, 'Full name is required');
    }
    
    if (empty($contactNumber)) {
        jsonResponse(false, 'Contact number is required');
    }
    
    try {
        // Check for duplicate contact number
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE contact_number = ?");
        $stmt->execute([$contactNumber]);
        if ($stmt->fetch()) {
            jsonResponse(false, 'Customer with this contact number already exists');
        }
        
        // Check for duplicate email if provided
        if (!empty($email)) {
            $stmt = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                jsonResponse(false, 'Customer with this email already exists');
            }
        }
        
        // Generate customer code
        $customerCode = generateUniqueCode('CUST', 6);
        
        // Ensure uniqueness
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE customer_code = ?");
        $stmt->execute([$customerCode]);
        while ($stmt->fetch()) {
            $customerCode = generateUniqueCode('CUST', 6);
            $stmt->execute([$customerCode]);
        }
        
        // Insert customer
        $stmt = $pdo->prepare("
            INSERT INTO customers (
                customer_code, full_name, contact_number, email, address, 
                date_of_birth, registered_by, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        
        $stmt->execute([
            $customerCode,
            $fullName,
            $contactNumber,
            $email,
            $address,
            $dateOfBirth,
            $_SESSION['user_id']
        ]);
        
        $customerId = $pdo->lastInsertId();
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'customer_created',
            'customers',
            "Customer registered: {$customerCode} - {$fullName}"
        );
        
        jsonResponse(true, 'Customer registered successfully', [
            'customer_id' => $customerId,
            'customer_code' => $customerCode
        ]);
        
    } catch (PDOException $e) {
        error_log("Create Customer Error: " . $e->getMessage());
        jsonResponse(false, 'Error creating customer', null, 500);
    }
}

/**
 * Update customer
 */
function updateCustomer() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $customerId = $input['customer_id'] ?? null;
    $fullName = $input['full_name'] ?? '';
    $contactNumber = $input['contact_number'] ?? '';
    $email = $input['email'] ?? '';
    $address = $input['address'] ?? '';
    $dateOfBirth = $input['date_of_birth'] ?? null;
    $status = $input['status'] ?? 'active';
    
    if (!$customerId) {
        jsonResponse(false, 'Customer ID is required');
    }
    
    if (empty($fullName)) {
        jsonResponse(false, 'Full name is required');
    }
    
    try {
        // Check if customer exists
        $stmt = $pdo->prepare("SELECT customer_code FROM customers WHERE id = ?");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            jsonResponse(false, 'Customer not found');
        }
        
        // Check for duplicate contact number (excluding current customer)
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE contact_number = ? AND id != ?");
        $stmt->execute([$contactNumber, $customerId]);
        if ($stmt->fetch()) {
            jsonResponse(false, 'Another customer with this contact number already exists');
        }
        
        // Update customer
        $stmt = $pdo->prepare("
            UPDATE customers 
            SET full_name = ?, contact_number = ?, email = ?, address = ?, 
                date_of_birth = ?, status = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $fullName,
            $contactNumber,
            $email,
            $address,
            $dateOfBirth,
            $status,
            $customerId
        ]);
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'customer_updated',
            'customers',
            "Customer updated: {$customer['customer_code']} - {$fullName}"
        );
        
        jsonResponse(true, 'Customer updated successfully');
        
    } catch (PDOException $e) {
        error_log("Update Customer Error: " . $e->getMessage());
        jsonResponse(false, 'Error updating customer', null, 500);
    }
}

/**
 * Get customer details
 */
function getCustomer() {
    global $pdo;
    
    $customerId = $_GET['id'] ?? null;
    
    if (!$customerId) {
        jsonResponse(false, 'Customer ID is required');
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, 
                   lc.card_number as loyalty_card_number,
                   lc.status as card_status
            FROM customers c
            LEFT JOIN loyalty_cards lc ON c.id = lc.customer_id AND lc.status = 'active'
            WHERE c.id = ?
        ");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            jsonResponse(false, 'Customer not found');
        }
        
        jsonResponse(true, 'Customer retrieved successfully', $customer);
        
    } catch (PDOException $e) {
        error_log("Get Customer Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving customer', null, 500);
    }
}

/**
 * List customers with pagination
 */
function listCustomers() {
    global $pdo;
    
    $page = $_GET['page'] ?? 1;
    $perPage = $_GET['per_page'] ?? 20;
    $offset = ($page - 1) * $perPage;
    $status = $_GET['status'] ?? '';
    $search = $_GET['search'] ?? '';
    
    $where = ["1=1"];
    $params = [];
    
    if ($status) {
        $where[] = "status = ?";
        $params[] = $status;
    }
    
    if ($search) {
        $where[] = "(full_name LIKE ? OR contact_number LIKE ? OR email LIKE ? OR customer_code LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    $whereClause = implode(' AND ', $where);
    
    // Get total count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE {$whereClause}");
    $stmt->execute($params);
    $total = $stmt->fetchColumn();
    
    // Get customers
    $params[] = $offset;
    $params[] = $perPage;
    
    $stmt = $pdo->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM loyalty_cards WHERE customer_id = c.id AND status = 'active') as has_loyalty_card
        FROM customers c
        WHERE {$whereClause}
        ORDER BY c.created_at DESC
        LIMIT ?, ?
    ");
    $stmt->execute($params);
    $customers = $stmt->fetchAll();
    
    jsonResponse(true, 'Customers retrieved successfully', [
        'customers' => $customers,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => ceil($total / $perPage)
    ]);
}

/**
 * Search customers (for POS)
 */
function searchCustomers() {
    global $pdo;
    
    $query = $_GET['q'] ?? '';
    
    if (strlen($query) < 2) {
        jsonResponse(true, 'Query too short', []);
    }
    
    try {
        // Search in customers table first
        $stmt = $pdo->prepare("
            SELECT DISTINCT
                   c.id,
                   c.customer_code,
                   c.full_name,
                   c.contact_number,
                   c.email,
                   c.available_points,
                   c.status,
                   lc.card_number as loyalty_card_number,
                   lc.id as card_id
            FROM customers c
            LEFT JOIN loyalty_cards lc ON c.id = lc.customer_id AND lc.status = 'active'
            WHERE c.status = 'active' 
            AND (
                c.full_name LIKE ? 
                OR c.contact_number LIKE ? 
                OR c.customer_code LIKE ? 
                OR c.email LIKE ?
            )
            ORDER BY c.full_name ASC
            LIMIT 15
        ");
        
        $searchParam = "%{$query}%";
        $stmt->execute([$searchParam, $searchParam, $searchParam, $searchParam]);
        $customers = $stmt->fetchAll();
        
        // If no results from customer search, try card number search
        if (empty($customers)) {
            $stmt = $pdo->prepare("
                SELECT DISTINCT
                       c.id,
                       c.customer_code,
                       c.full_name,
                       c.contact_number,
                       c.email,
                       c.available_points,
                       c.status,
                       lc.card_number as loyalty_card_number,
                       lc.id as card_id
                FROM customers c
                LEFT JOIN loyalty_cards lc ON c.id = lc.customer_id AND lc.status = 'active'
                WHERE c.status = 'active' 
                AND lc.card_number LIKE ?
                ORDER BY c.full_name ASC
                LIMIT 15
            ");
            
            $stmt->execute([$searchParam]);
            $customers = $stmt->fetchAll();
        }
        
        jsonResponse(true, 'Customers found', $customers);
        
    } catch (PDOException $e) {
        error_log("Search Customers Error: " . $e->getMessage());
        jsonResponse(false, 'Error searching customers', null, 500);
    }
}

/**
 * Delete customer
 */
function deleteCustomer() {
    global $pdo;
    
    // Only admin can delete customers
    if ($_SESSION['role_name'] !== 'Administrator') {
        jsonResponse(false, 'Unauthorized', null, 403);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $customerId = $input['customer_id'] ?? null;
    
    if (!$customerId) {
        jsonResponse(false, 'Customer ID is required');
    }
    
    try {
        // Check if customer has transactions
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $transactionCount = $stmt->fetchColumn();
        
        if ($transactionCount > 0) {
            jsonResponse(false, 'Cannot delete customer with existing transactions. Consider deactivating instead.');
        }
        
        // Get customer details for logging
        $stmt = $pdo->prepare("SELECT customer_code, full_name FROM customers WHERE id = ?");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            jsonResponse(false, 'Customer not found');
        }
        
        // Delete customer
        $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->execute([$customerId]);
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'customer_deleted',
            'customers',
            "Customer deleted: {$customer['customer_code']} - {$customer['full_name']}"
        );
        
        jsonResponse(true, 'Customer deleted successfully');
        
    } catch (PDOException $e) {
        error_log("Delete Customer Error: " . $e->getMessage());
        jsonResponse(false, 'Error deleting customer', null, 500);
    }
}

/**
 * Get customer purchase history
 */
function getPurchaseHistory() {
    global $pdo;
    
    $customerId = $_GET['customer_id'] ?? null;
    $page = $_GET['page'] ?? 1;
    $perPage = $_GET['per_page'] ?? 10;
    $offset = ($page - 1) * $perPage;
    
    if (!$customerId) {
        jsonResponse(false, 'Customer ID is required');
    }
    
    try {
        // Get total count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $total = $stmt->fetchColumn();
        
        // Get purchases
        $stmt = $pdo->prepare("
            SELECT s.*, u.full_name as cashier_name
            FROM sales s
            JOIN users u ON s.cashier_id = u.id
            WHERE s.customer_id = ?
            ORDER BY s.created_at DESC
            LIMIT ?, ?
        ");
        $stmt->execute([$customerId, $offset, $perPage]);
        $purchases = $stmt->fetchAll();
        
        jsonResponse(true, 'Purchase history retrieved successfully', [
            'purchases' => $purchases,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ]);
        
    } catch (PDOException $e) {
        error_log("Purchase History Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving purchase history', null, 500);
    }
}

/**
 * Get customer loyalty points history
 */
function getPointsHistory() {
    global $pdo;
    
    $customerId = $_GET['customer_id'] ?? null;
    $page = $_GET['page'] ?? 1;
    $perPage = $_GET['per_page'] ?? 20;
    $offset = ($page - 1) * $perPage;
    
    if (!$customerId) {
        jsonResponse(false, 'Customer ID is required');
    }
    
    try {
        // Get total count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM loyalty_points_ledger WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $total = $stmt->fetchColumn();
        
        // Get points history
        $stmt = $pdo->prepare("
            SELECT lpl.*, u.full_name as processed_by_name
            FROM loyalty_points_ledger lpl
            LEFT JOIN users u ON lpl.processed_by = u.id
            WHERE lpl.customer_id = ?
            ORDER BY lpl.created_at DESC
            LIMIT ?, ?
        ");
        $stmt->execute([$customerId, $offset, $perPage]);
        $history = $stmt->fetchAll();
        
        jsonResponse(true, 'Points history retrieved successfully', [
            'history' => $history,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ]);
        
    } catch (PDOException $e) {
        error_log("Points History Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving points history', null, 500);
    }
}
?>
