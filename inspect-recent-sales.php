<?php
// Inspect recent sales to see what's actually happening
require_once __DIR__ . '/config/database.php';

echo "<h1>Recent Sales Inspection</h1>";

try {
    // 1. Recent sales
    echo "<h2>Recent Sales (Last 20)</h2>";
    $stmt = $pdo->query("
        SELECT 
            s.id,
            s.transaction_number,
            s.receipt_number,
            s.customer_id,
            c.full_name,
            c.available_points,
            s.subtotal,
            s.total_amount,
            s.loyalty_points_earned,
            s.created_at
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        ORDER BY s.created_at DESC
        LIMIT 20
    ");
    $sales = $stmt->fetchAll();
    
    if (empty($sales)) {
        echo "<p style='color: orange;'>No sales found</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='width: 100%; border-collapse: collapse;'>";
        echo "<tr>";
        echo "<th>ID</th>";
        echo "<th>TXN #</th>";
        echo "<th>Customer</th>";
        echo "<th>Cust Points</th>";
        echo "<th>Subtotal</th>";
        echo "<th>Points Earned</th>";
        echo "<th>Date</th>";
        echo "</tr>";
        
        foreach ($sales as $sale) {
            $pointsColor = $sale['loyalty_points_earned'] > 0 ? '#28a745' : '#ffc107';
            echo "<tr>";
            echo "<td>" . $sale['id'] . "</td>";
            echo "<td>" . $sale['transaction_number'] . "</td>";
            echo "<td>" . ($sale['full_name'] ?? 'N/A') . "</td>";
            echo "<td>" . ($sale['available_points'] ?? 'N/A') . "</td>";
            echo "<td>₱" . number_format($sale['subtotal'], 2) . "</td>";
            echo "<td style='background-color: {$pointsColor}; color: white;'><strong>" . ($sale['loyalty_points_earned'] ?? 0) . "</strong></td>";
            echo "<td>" . substr($sale['created_at'], 0, 16) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 2. Customers and their points
    echo "<h2>Top 20 Customers by Points</h2>";
    $stmt = $pdo->query("
        SELECT 
            id,
            customer_code,
            full_name,
            available_points,
            total_points_earned,
            total_points_redeemed,
            total_transactions,
            created_at
        FROM customers
        ORDER BY available_points DESC
        LIMIT 20
    ");
    $customers = $stmt->fetchAll();
    
    if (empty($customers)) {
        echo "<p style='color: orange;'>No customers found</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='width: 100%; border-collapse: collapse;'>";
        echo "<tr>";
        echo "<th>ID</th>";
        echo "<th>Code</th>";
        echo "<th>Name</th>";
        echo "<th>Available Points</th>";
        echo "<th>Total Earned</th>";
        echo "<th>Redeemed</th>";
        echo "<th>Transactions</th>";
        echo "</tr>";
        
        foreach ($customers as $cust) {
            echo "<tr>";
            echo "<td>" . $cust['id'] . "</td>";
            echo "<td>" . $cust['customer_code'] . "</td>";
            echo "<td>" . $cust['full_name'] . "</td>";
            echo "<td><strong style='color: #007bff;'>" . $cust['available_points'] . "</strong></td>";
            echo "<td>" . $cust['total_points_earned'] . "</td>";
            echo "<td>" . $cust['total_points_redeemed'] . "</td>";
            echo "<td>" . $cust['total_transactions'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 3. Loyalty rules
    echo "<h2>Loyalty Rules</h2>";
    $stmt = $pdo->query("SELECT * FROM loyalty_rules");
    $rules = $stmt->fetchAll();
    
    if (empty($rules)) {
        echo "<p style='color: red;'>❌ No loyalty rules found</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='width: 100%; border-collapse: collapse;'>";
        echo "<tr>";
        echo "<th>ID</th>";
        echo "<th>Rule Name</th>";
        echo "<th>Type</th>";
        echo "<th>Amount Spent</th>";
        echo "<th>Points Value</th>";
        echo "<th>Status</th>";
        echo "</tr>";
        
        foreach ($rules as $rule) {
            $statusColor = $rule['status'] === 'active' ? '#28a745' : '#dc3545';
            echo "<tr>";
            echo "<td>" . $rule['id'] . "</td>";
            echo "<td>" . $rule['rule_name'] . "</td>";
            echo "<td>" . ucfirst($rule['rule_type']) . "</td>";
            echo "<td>₱" . number_format($rule['amount_spent'], 2) . "</td>";
            echo "<td>" . $rule['points_value'] . "</td>";
            echo "<td style='background-color: {$statusColor}; color: white;'><strong>" . ucfirst($rule['status']) . "</strong></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 4. Loyalty points ledger
    echo "<h2>Loyalty Points Ledger - Last 20 Entries</h2>";
    $stmt = $pdo->query("
        SELECT 
            lpl.id,
            lpl.customer_id,
            c.full_name,
            lpl.transaction_type,
            lpl.points,
            lpl.balance_after,
            lpl.reference_type,
            lpl.reference_number,
            lpl.created_at
        FROM loyalty_points_ledger lpl
        LEFT JOIN customers c ON lpl.customer_id = c.id
        ORDER BY lpl.created_at DESC
        LIMIT 20
    ");
    $ledger = $stmt->fetchAll();
    
    if (empty($ledger)) {
        echo "<p style='color: orange;'>No loyalty ledger entries found</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='width: 100%; border-collapse: collapse;'>";
        echo "<tr>";
        echo "<th>ID</th>";
        echo "<th>Customer</th>";
        echo "<th>Type</th>";
        echo "<th>Points</th>";
        echo "<th>Balance</th>";
        echo "<th>Reference</th>";
        echo "<th>Date</th>";
        echo "</tr>";
        
        foreach ($ledger as $entry) {
            echo "<tr>";
            echo "<td>" . $entry['id'] . "</td>";
            echo "<td>" . ($entry['full_name'] ?? 'N/A') . "</td>";
            echo "<td>" . ucfirst($entry['transaction_type']) . "</td>";
            echo "<td>" . $entry['points'] . "</td>";
            echo "<td><strong>" . $entry['balance_after'] . "</strong></td>";
            echo "<td>" . $entry['reference_type'] . " #" . ($entry['reference_number'] ?? '') . "</td>";
            echo "<td>" . substr($entry['created_at'], 0, 16) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 5. Final check
    echo "<h2>Quick Diagnosis</h2>";
    
    $hasRules = $pdo->query("SELECT COUNT(*) FROM loyalty_rules WHERE status = 'active'")->fetch()[0] > 0;
    $hasSales = $pdo->query("SELECT COUNT(*) FROM sales")->fetch()[0] > 0;
    $hasCustomers = $pdo->query("SELECT COUNT(*) FROM customers")->fetch()[0] > 0;
    $hasLedgerEntries = $pdo->query("SELECT COUNT(*) FROM loyalty_points_ledger")->fetch()[0] > 0;
    $hasPointsEarned = $pdo->query("SELECT COUNT(*) FROM sales WHERE loyalty_points_earned > 0")->fetch()[0] > 0;
    
    echo "<p>" . ($hasRules ? "✅" : "❌") . " Active loyalty rules: " . ($hasRules ? "YES" : "NO") . "</p>";
    echo "<p>" . ($hasSales ? "✅" : "❌") . " Sales records exist: " . ($hasSales ? "YES" : "NO") . "</p>";
    echo "<p>" . ($hasCustomers ? "✅" : "❌") . " Customers exist: " . ($hasCustomers ? "YES" : "NO") . "</p>";
    echo "<p>" . ($hasLedgerEntries ? "✅" : "❌") . " Ledger entries exist: " . ($hasLedgerEntries ? "YES" : "NO") . "</p>";
    echo "<p>" . ($hasPointsEarned ? "✅" : "❌") . " Sales with points earned: " . ($hasPointsEarned ? "YES" : "NO") . "</p>";
    
    if (!$hasRules) {
        echo "<h3 style='color: red;'>⚠️ PROBLEM: No active loyalty rules exist</h3>";
        echo "<p>Go to <strong>/admin/loyalty-rules.php</strong> and create an active rule</p>";
    }
    
    if ($hasSales && !$hasPointsEarned) {
        echo "<h3 style='color: red;'>⚠️ PROBLEM: Sales exist but no points are being earned</h3>";
        echo "<p>This means:</p>";
        echo "<ul>";
        echo "<li>Either no active loyalty rule exists</li>";
        echo "<li>Or the transaction subtotal is below the rule threshold</li>";
        echo "<li>Or the transaction has no customer selected</li>";
        echo "</ul>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error: " . $e->getMessage() . "</strong></p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    h1, h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; margin-top: 30px; }
    h3 { color: #666; }
    table { margin: 15px 0; }
    th { background: #007bff; color: white; padding: 10px; text-align: left; }
    td { padding: 10px; border-bottom: 1px solid #ddd; }
    tr:hover { background: #f9f9f9; }
    p { font-size: 15px; margin: 10px 0; }
    strong { font-weight: bold; }
    ul { margin: 10px 0; }
</style>
