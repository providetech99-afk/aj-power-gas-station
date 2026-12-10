<?php
require_once 'config/database.php';

echo "=== TESTING CUSTOMER SEARCH ===\n\n";

// Check total customers
$stmt = $pdo->query('SELECT COUNT(*) as total FROM customers');
$result = $stmt->fetch();
echo "Total customers in DB: " . $result['total'] . "\n\n";

// Get all customers
$stmt = $pdo->query('
    SELECT c.id, c.full_name, c.contact_number, c.email, c.available_points, 
           lc.card_number, lc.status as card_status
    FROM customers c
    LEFT JOIN loyalty_cards lc ON c.id = lc.customer_id
    WHERE c.status = "active"
    ORDER BY c.full_name
');
$customers = $stmt->fetchAll();

echo "All Active Customers:\n";
echo str_repeat("-", 80) . "\n";
foreach ($customers as $cust) {
    echo "ID: {$cust['id']}\n";
    echo "  Name: {$cust['full_name']}\n";
    echo "  Email: {$cust['email']}\n";
    echo "  Contact: {$cust['contact_number']}\n";
    echo "  Card: {$cust['card_number']} (Status: {$cust['card_status']})\n";
    echo "  Points: {$cust['available_points']}\n";
    echo "\n";
}

// Test the search function
echo "\n\n=== TESTING SEARCH WITH 'Maria' ===\n";
echo str_repeat("-", 80) . "\n";

$query = "Maria";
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
$results = $stmt->fetchAll();

echo "Search Results for '$query':\n";
echo "Found: " . count($results) . " results\n\n";

foreach ($results as $result) {
    echo json_encode($result, JSON_PRETTY_PRINT) . "\n\n";
}
?>
