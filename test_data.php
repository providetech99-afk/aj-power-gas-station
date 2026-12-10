<?php
// Quick test to check if database has data

require_once 'config/database.php';

echo "=== Database Data Check ===\n\n";

$tables = ['sales', 'products', 'customers', 'users', 'product_categories'];

foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
        $result = $stmt->fetch();
        echo $table . ': ' . $result['count'] . " rows\n";
    } catch (Exception $e) {
        echo $table . ': ERROR - ' . $e->getMessage() . "\n";
    }
}

echo "\n=== Testing Sales API ===\n";

// Test the listSales query directly
$stmt = $pdo->prepare("
    SELECT s.*, c.full_name as customer_name, u.full_name as cashier_name
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    JOIN users u ON s.cashier_id = u.id
    WHERE DATE(s.transaction_date) BETWEEN ? AND ?
    ORDER BY s.created_at DESC
    LIMIT ?, ?
");

$dateFrom = date('Y-m-d');
$dateTo = date('Y-m-d');
$offset = 0;
$perPage = 20;

$success = $stmt->execute([$dateFrom, $dateTo, $offset, $perPage]);
echo "Execute success: " . ($success ? 'YES' : 'NO') . "\n";

if (!$success) {
    echo "Error: " . json_encode($stmt->errorInfo()) . "\n";
} else {
    $sales = $stmt->fetchAll();
    echo "Records returned: " . count($sales) . "\n";
    if (count($sales) > 0) {
        echo "First record: " . json_encode($sales[0]) . "\n";
    }
}

echo "\n=== Testing Products API ===\n";

// Test the listProducts query directly
$stmt = $pdo->prepare("
    SELECT p.*, 
           pc.category_name,
           s.supplier_name
    FROM products p
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    LEFT JOIN suppliers s ON p.supplier_id = s.id
    WHERE 1=1
    ORDER BY p.product_name ASC
    LIMIT ?, ?
");

$offset = 0;
$perPage = 20;

$success = $stmt->execute([$offset, $perPage]);
echo "Execute success: " . ($success ? 'YES' : 'NO') . "\n";

if (!$success) {
    echo "Error: " . json_encode($stmt->errorInfo()) . "\n";
} else {
    $products = $stmt->fetchAll();
    echo "Records returned: " . count($products) . "\n";
    if (count($products) > 0) {
        echo "First record: " . json_encode($products[0]) . "\n";
    }
}

?>
