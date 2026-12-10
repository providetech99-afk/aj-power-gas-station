<?php
/**
 * Test API Responses
 * Check if APIs are returning data correctly
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';

// Set up session for API calls
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mock a logged-in user for testing
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role_name'] = 'Administrator';

echo "<h1>API Response Tests</h1>";
echo "<hr>";

// Test 1: Customers API
echo "<h2>Test 1: Customers API - List</h2>";
echo "<pre>";
$_GET['action'] = 'list';
$_GET['page'] = 1;
$_GET['per_page'] = 10;
$_GET['search'] = '';
$_GET['status'] = '';

// Simulate the API request
$action = $_GET['action'] ?? '';
$page = $_GET['page'] ?? 1;
$perPage = $_GET['per_page'] ?? 20;
$offset = ($page - 1) * $perPage;
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

try {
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
    
    echo "Total customers: " . $total . "\n";
    
    // Get customers with correct LIMIT syntax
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
    
    echo "Query: " . $stmt->queryString . "\n";
    echo "Parameters: " . json_encode($params) . "\n";
    
    if ($stmt->execute($params)) {
        $customers = $stmt->fetchAll();
        echo "Query executed successfully\n";
        echo "Records returned: " . count($customers) . "\n";
        
        if (count($customers) > 0) {
            echo "\nFirst customer:\n";
            echo json_encode($customers[0], JSON_PRETTY_PRINT) . "\n";
        }
        
        echo "\nFull Response:\n";
        $response = [
            'success' => true,
            'message' => 'Customers retrieved successfully',
            'data' => [
                'customers' => $customers,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage)
            ]
        ];
        echo json_encode($response, JSON_PRETTY_PRINT);
    } else {
        echo "Query execution failed\n";
        echo "Error: " . json_encode($stmt->errorInfo()) . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "</pre>";
echo "<hr>";

// Test 2: Vouchers API
echo "<h2>Test 2: Vouchers API - List</h2>";
echo "<pre>";

try {
    $page = 1;
    $perPage = 10;
    $offset = ($page - 1) * $perPage;
    
    $where = ["1=1"];
    $params = [];
    
    $whereClause = implode(' AND ', $where);
    
    // Get total count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM vouchers WHERE {$whereClause}");
    $stmt->execute($params);
    $total = $stmt->fetchColumn();
    
    echo "Total vouchers: " . $total . "\n";
    
    // Get vouchers with correct LIMIT syntax
    $params[] = $offset;
    $params[] = $perPage;
    
    $stmt = $pdo->prepare("
        SELECT v.*, 
               COUNT(DISTINCT cv.id) as times_assigned, 
               COUNT(DISTINCT vr.id) as times_redeemed
        FROM vouchers v
        LEFT JOIN customer_vouchers cv ON v.id = cv.voucher_id
        LEFT JOIN voucher_redemptions vr ON v.id = vr.voucher_id
        WHERE {$whereClause}
        GROUP BY v.id
        ORDER BY v.created_at DESC
        LIMIT ?, ?
    ");
    
    echo "Query: " . $stmt->queryString . "\n";
    echo "Parameters: " . json_encode($params) . "\n";
    
    if ($stmt->execute($params)) {
        $vouchers = $stmt->fetchAll();
        echo "Query executed successfully\n";
        echo "Records returned: " . count($vouchers) . "\n";
        
        if (count($vouchers) > 0) {
            echo "\nFirst voucher:\n";
            echo json_encode($vouchers[0], JSON_PRETTY_PRINT) . "\n";
        } else {
            echo "\nNo vouchers found in database\n";
        }
        
        echo "\nFull Response:\n";
        $response = [
            'success' => true,
            'message' => 'Vouchers retrieved',
            'data' => [
                'vouchers' => $vouchers,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage)
            ]
        ];
        echo json_encode($response, JSON_PRETTY_PRINT);
    } else {
        echo "Query execution failed\n";
        echo "Error: " . json_encode($stmt->errorInfo()) . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "</pre>";
echo "<hr>";

// Test 3: Loyalty Cards API
echo "<h2>Test 3: Loyalty Cards API - List</h2>";
echo "<pre>";

try {
    $page = 1;
    $perPage = 10;
    $offset = ($page - 1) * $perPage;
    
    $where = ["1=1"];
    $params = [];
    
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
    
    echo "Total loyalty cards: " . $total . "\n";
    
    // Get cards with correct LIMIT syntax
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
    
    echo "Query: " . $stmt->queryString . "\n";
    echo "Parameters: " . json_encode($params) . "\n";
    
    if ($stmt->execute($params)) {
        $cards = $stmt->fetchAll();
        echo "Query executed successfully\n";
        echo "Records returned: " . count($cards) . "\n";
        
        if (count($cards) > 0) {
            echo "\nFirst card:\n";
            echo json_encode($cards[0], JSON_PRETTY_PRINT) . "\n";
        } else {
            echo "\nNo loyalty cards found in database\n";
        }
        
        echo "\nFull Response:\n";
        $response = [
            'success' => true,
            'message' => 'Loyalty cards retrieved',
            'data' => [
                'cards' => $cards,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage)
            ]
        ];
        echo json_encode($response, JSON_PRETTY_PRINT);
    } else {
        echo "Query execution failed\n";
        echo "Error: " . json_encode($stmt->errorInfo()) . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "</pre>";
echo "<hr>";

// Test 4: Check database connection
echo "<h2>Test 4: Database Connection</h2>";
echo "<pre>";
try {
    $stmt = $pdo->query("SELECT 1");
    echo "Database connection: OK\n";
    
    // List tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables in database: " . json_encode($tables) . "\n";
    
    // Check record counts
    echo "\nRecord Counts:\n";
    foreach (['customers', 'vouchers', 'loyalty_cards', 'users'] as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM " . $table);
        $result = $stmt->fetch();
        echo "  $table: " . $result['count'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
echo "</pre>";

?>
