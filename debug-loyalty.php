<?php
// Debug script for loyalty points
require_once __DIR__ . '/config/database.php';

echo "<h2>Loyalty System Debug</h2>";

try {
    // Check loyalty rules
    echo "<h3>1. Loyalty Rules</h3>";
    $stmt = $pdo->query("SELECT * FROM loyalty_rules");
    $rules = $stmt->fetchAll();
    
    if (empty($rules)) {
        echo "<p style='color: red;'><strong>❌ NO LOYALTY RULES FOUND</strong></p>";
    } else {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>ID</th><th>Rule Name</th><th>Type</th><th>Amount Spent</th><th>Points Value</th><th>Status</th></tr>";
        foreach ($rules as $rule) {
            $status = $rule['status'];
            $statusColor = $status === 'active' ? 'green' : 'red';
            echo "<tr>";
            echo "<td>{$rule['id']}</td>";
            echo "<td>{$rule['rule_name']}</td>";
            echo "<td>{$rule['rule_type']}</td>";
            echo "<td>₱{$rule['amount_spent']}</td>";
            echo "<td>{$rule['points_value']}</td>";
            echo "<td style='color: {$statusColor};'><strong>{$status}</strong></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check active earning rule
    echo "<h3>2. Active Earning Rule</h3>";
    $stmt = $pdo->query("
        SELECT * FROM loyalty_rules 
        WHERE rule_type = 'earning' AND status = 'active' 
        ORDER BY id ASC LIMIT 1
    ");
    $activeRule = $stmt->fetch();
    
    if ($activeRule) {
        echo "<p style='color: green;'><strong>✅ ACTIVE RULE FOUND</strong></p>";
        echo "<pre>";
        print_r($activeRule);
        echo "</pre>";
    } else {
        echo "<p style='color: red;'><strong>❌ NO ACTIVE EARNING RULE FOUND</strong></p>";
        echo "<p>Please create an active earning rule or update an existing one.</p>";
    }
    
    // Check customers
    echo "<h3>3. Customers</h3>";
    $stmt = $pdo->query("SELECT id, customer_code, full_name, available_points, total_points_earned FROM customers LIMIT 5");
    $customers = $stmt->fetchAll();
    
    if (empty($customers)) {
        echo "<p style='color: orange;'><strong>⚠️ NO CUSTOMERS FOUND</strong></p>";
    } else {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>ID</th><th>Code</th><th>Name</th><th>Available Points</th><th>Total Earned</th></tr>";
        foreach ($customers as $cust) {
            echo "<tr>";
            echo "<td>{$cust['id']}</td>";
            echo "<td>{$cust['customer_code']}</td>";
            echo "<td>{$cust['full_name']}</td>";
            echo "<td>{$cust['available_points']}</td>";
            echo "<td>{$cust['total_points_earned']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check recent sales with loyalty
    echo "<h3>4. Recent Sales with Loyalty Points</h3>";
    $stmt = $pdo->query("
        SELECT 
            s.id, 
            s.transaction_number, 
            c.full_name,
            s.total_amount,
            s.loyalty_points_earned
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.customer_id IS NOT NULL
        ORDER BY s.created_at DESC
        LIMIT 10
    ");
    $sales = $stmt->fetchAll();
    
    if (empty($sales)) {
        echo "<p style='color: orange;'><strong>⚠️ NO SALES WITH CUSTOMERS FOUND</strong></p>";
    } else {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>TXN #</th><th>Customer</th><th>Total</th><th>Points Earned</th></tr>";
        foreach ($sales as $sale) {
            $pointsColor = $sale['loyalty_points_earned'] > 0 ? 'green' : 'orange';
            echo "<tr>";
            echo "<td>{$sale['transaction_number']}</td>";
            echo "<td>" . ($sale['full_name'] ?? 'N/A') . "</td>";
            echo "<td>₱" . number_format($sale['total_amount'], 2) . "</td>";
            echo "<td style='color: {$pointsColor};'><strong>" . ($sale['loyalty_points_earned'] ?? 0) . "</strong></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check loyalty points ledger
    echo "<h3>5. Latest Loyalty Points Transactions</h3>";
    $stmt = $pdo->query("
        SELECT 
            lpl.id,
            c.full_name,
            lpl.transaction_type,
            lpl.points,
            lpl.balance_after,
            lpl.created_at
        FROM loyalty_points_ledger lpl
        LEFT JOIN customers c ON lpl.customer_id = c.id
        ORDER BY lpl.created_at DESC
        LIMIT 10
    ");
    $ledger = $stmt->fetchAll();
    
    if (empty($ledger)) {
        echo "<p style='color: orange;'><strong>⚠️ NO LOYALTY LEDGER ENTRIES FOUND</strong></p>";
    } else {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>Customer</th><th>Type</th><th>Points</th><th>Balance</th><th>Date</th></tr>";
        foreach ($ledger as $entry) {
            echo "<tr>";
            echo "<td>" . ($entry['full_name'] ?? 'N/A') . "</td>";
            echo "<td>{$entry['transaction_type']}</td>";
            echo "<td>{$entry['points']}</td>";
            echo "<td>{$entry['balance_after']}</td>";
            echo "<td>{$entry['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check PHP error logs
    echo "<h3>6. PHP Error Logs</h3>";
    $logFile = ini_get('error_log');
    if ($logFile && file_exists($logFile)) {
        echo "<p>Error log location: <code>{$logFile}</code></p>";
        echo "<p><a href='#' onclick=\"alert('Check the error log for detailed debugging information')\">Check error log for detailed logs</a></p>";
    } else {
        echo "<p>Error log not configured or not found.</p>";
    }
    
    echo "<hr>";
    echo "<h3>🔧 Troubleshooting Steps</h3>";
    echo "<ol>";
    echo "<li>If NO ACTIVE EARNING RULE is found, create one by going to Settings → Loyalty Rules</li>";
    echo "<li>Ensure the earning rule has:</li>";
    echo "<ul>";
    echo "<li>Rule Type: 'earning'</li>";
    echo "<li>Status: 'active'</li>";
    echo "<li>Amount Spent: Amount needed to earn points (e.g., ₱100)</li>";
    echo "<li>Points Value: Points earned (e.g., 1)</li>";
    echo "</ul>";
    echo "<li>When creating a sale, ensure a customer is scanned/selected</li>";
    echo "<li>Check the error logs for detailed information about why points aren't being earned</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error: " . $e->getMessage() . "</strong></p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    table { border-collapse: collapse; margin: 10px 0; }
    h2 { color: #333; }
    h3 { color: #666; margin-top: 30px; }
</style>
