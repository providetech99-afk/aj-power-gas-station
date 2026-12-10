<?php
// Final diagnosis - check everything
require_once __DIR__ . '/config/database.php';

echo "<h1>FINAL LOYALTY DIAGNOSIS</h1>";

try {
    // 1. Check database structure
    echo "<h2>1. Database Check</h2>";
    
    // Check if tables exist
    $tables = ['customers', 'loyalty_rules', 'loyalty_points_ledger', 'sales'];
    foreach ($tables as $table) {
        $result = $pdo->query("SHOW TABLES LIKE '$table'")->fetch();
        echo "<p>" . ($result ? "✅" : "❌") . " Table: $table</p>";
    }
    
    // 2. Check earning rules
    echo "<h2>2. Loyalty Earning Rules</h2>";
    $stmt = $pdo->query("SELECT * FROM loyalty_rules WHERE rule_type = 'earning'");
    $rules = $stmt->fetchAll();
    
    echo "<p>Total earning rules: " . count($rules) . "</p>";
    
    if (empty($rules)) {
        echo "<p style='color: red;'><strong>❌ NO EARNING RULES EXIST!</strong></p>";
    } else {
        foreach ($rules as $rule) {
            $status = $rule['status'];
            $statusColor = $status === 'active' ? 'green' : 'red';
            echo "<p style='color: {$statusColor};'>";
            echo "Rule ID: {$rule['id']} | Name: {$rule['rule_name']} | ";
            echo "Amount: ₱{$rule['amount_spent']} | Points: {$rule['points_value']} | ";
            echo "Status: <strong>{$status}</strong>";
            echo "</p>";
        }
    }
    
    // 3. Check recent sales
    echo "<h2>3. Recent Sales Analysis</h2>";
    $stmt = $pdo->query("
        SELECT 
            s.id,
            s.transaction_number,
            s.customer_id,
            c.full_name,
            s.total_amount,
            s.loyalty_points_earned,
            s.created_at
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        ORDER BY s.created_at DESC
        LIMIT 10
    ");
    $sales = $stmt->fetchAll();
    
    echo "<p>Total recent sales: " . count($sales) . "</p>";
    
    if (empty($sales)) {
        echo "<p style='color: orange;'>No sales found</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='width: 100%;'>";
        echo "<tr><th>TXN</th><th>Customer</th><th>Amount</th><th>Points Earned</th><th>Has Ledger Entry</th></tr>";
        
        foreach ($sales as $sale) {
            // Check if ledger entry exists
            $ledgerStmt = $pdo->prepare("
                SELECT COUNT(*) as count FROM loyalty_points_ledger 
                WHERE reference_type = 'sale' AND reference_id = ?
            ");
            $ledgerStmt->execute([$sale['id']]);
            $ledgerCount = $ledgerStmt->fetch()['count'];
            
            $pointsColor = $sale['loyalty_points_earned'] > 0 ? 'green' : 'orange';
            $ledgerColor = $ledgerCount > 0 ? 'green' : 'red';
            
            echo "<tr>";
            echo "<td>" . substr($sale['transaction_number'], 0, 20) . "</td>";
            echo "<td>" . ($sale['full_name'] ?? 'NO CUSTOMER') . "</td>";
            echo "<td>₱" . number_format($sale['total_amount'], 2) . "</td>";
            echo "<td style='background: {$pointsColor}; color: white;'><strong>" . ($sale['loyalty_points_earned'] ?? 0) . "</strong></td>";
            echo "<td style='background: {$ledgerColor}; color: white;'><strong>" . ($ledgerCount > 0 ? 'YES' : 'NO') . "</strong></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 4. Check customers
    echo "<h2>4. Customer Points Status</h2>";
    $stmt = $pdo->query("
        SELECT 
            id,
            customer_code,
            full_name,
            available_points,
            total_points_earned
        FROM customers
        ORDER BY available_points DESC
        LIMIT 10
    ");
    $customers = $stmt->fetchAll();
    
    if (empty($customers)) {
        echo "<p style='color: red;'>No customers found</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='width: 100%;'>";
        echo "<tr><th>Code</th><th>Name</th><th>Available Points</th><th>Total Earned</th></tr>";
        
        foreach ($customers as $cust) {
            echo "<tr>";
            echo "<td>" . $cust['customer_code'] . "</td>";
            echo "<td>" . $cust['full_name'] . "</td>";
            echo "<td><strong>" . $cust['available_points'] . "</strong></td>";
            echo "<td>" . $cust['total_points_earned'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 5. Check loyalty ledger
    echo "<h2>5. Loyalty Points Ledger</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM loyalty_points_ledger");
    $ledgerCount = $stmt->fetch()['count'];
    
    echo "<p>Total ledger entries: " . $ledgerCount . "</p>";
    
    if ($ledgerCount > 0) {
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
        $ledgers = $stmt->fetchAll();
        
        echo "<table border='1' cellpadding='10' style='width: 100%;'>";
        echo "<tr><th>Customer</th><th>Type</th><th>Points</th><th>Balance</th><th>Date</th></tr>";
        
        foreach ($ledgers as $entry) {
            echo "<tr>";
            echo "<td>" . ($entry['full_name'] ?? 'N/A') . "</td>";
            echo "<td>" . ucfirst($entry['transaction_type']) . "</td>";
            echo "<td>" . $entry['points'] . "</td>";
            echo "<td>" . $entry['balance_after'] . "</td>";
            echo "<td>" . substr($entry['created_at'], 0, 16) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ NO LEDGER ENTRIES - Points are not being recorded</p>";
    }
    
    // 6. Final diagnosis
    echo "<h2>6. DIAGNOSIS</h2>";
    
    $hasRules = count($rules) > 0 && isset($rules[0]['status']) && $rules[0]['status'] === 'active';
    $hasSalesWithCustomer = count($sales) > 0 && $sales[0]['customer_id'] !== null;
    $hasSalesWithPoints = false;
    if (count($sales) > 0) {
        foreach ($sales as $s) {
            if ($s['loyalty_points_earned'] > 0) {
                $hasSalesWithPoints = true;
                break;
            }
        }
    }
    $hasLedgerEntries = $ledgerCount > 0;
    
    echo "<ul>";
    echo "<li>" . ($hasRules ? "✅" : "❌") . " Active earning rule: " . ($hasRules ? "YES" : "NO") . "</li>";
    echo "<li>" . ($hasSalesWithCustomer ? "✅" : "❌") . " Sales with customers: " . ($hasSalesWithCustomer ? "YES" : "NO") . "</li>";
    echo "<li>" . ($hasSalesWithPoints ? "✅" : "❌") . " Sales with points earned: " . ($hasSalesWithPoints ? "YES" : "NO") . "</li>";
    echo "<li>" . ($hasLedgerEntries ? "✅" : "❌") . " Ledger entries: " . ($hasLedgerEntries ? "YES" : "NO") . "</li>";
    echo "</ul>";
    
    // 7. Issues found
    echo "<h2>7. ISSUES FOUND</h2>";
    
    if (!$hasRules) {
        echo "<p style='color: red;'><strong>❌ ISSUE 1: No active earning rule</strong></p>";
        echo "<p>Solution: Create earning rule at <code>/admin/loyalty-rules.php</code></p>";
        echo "<ul>";
        echo "<li>Rule Type: Earning</li>";
        echo "<li>Amount Spent: 100 (₱100)</li>";
        echo "<li>Points Value: 1</li>";
        echo "<li>Status: Active</li>";
        echo "</ul>";
    }
    
    if (!$hasSalesWithCustomer && count($sales) > 0) {
        echo "<p style='color: red;'><strong>❌ ISSUE 2: Sales have no customer assigned</strong></p>";
        echo "<p>Solution: Select customer before checkout in POS</p>";
    }
    
    if (count($sales) > 0 && !$hasSalesWithPoints && $hasRules && $hasSalesWithCustomer) {
        echo "<p style='color: red;'><strong>❌ ISSUE 3: Loyalty code not executing</strong></p>";
        echo "<p>Solution: Check PHP error logs for messages starting with '=== LOYALTY PROCESSING'</p>";
        echo "<p>File: Check error_log path in phpinfo()</p>";
    }
    
    if (!$hasLedgerEntries && count($sales) > 0) {
        echo "<p style='color: red;'><strong>❌ ISSUE 4: No loyalty ledger entries</strong></p>";
        echo "<p>This means loyalty code is NOT running at all</p>";
    }
    
    // 8. Recommendations
    echo "<h2>8. RECOMMENDED ACTIONS</h2>";
    echo "<ol>";
    
    if (!$hasRules) {
        echo "<li><strong>Create Loyalty Earning Rule</strong>";
        echo "<ul>";
        echo "<li>Visit: <code>/admin/loyalty-rules.php</code></li>";
        echo "<li>Click: Add Rule</li>";
        echo "<li>Set: Type=Earning, Amount=100, Points=1, Status=Active</li>";
        echo "</ul>";
        echo "</li>";
    }
    
    if (!$hasSalesWithPoints || ($hasSalesWithCustomer && !$hasSalesWithPoints)) {
        echo "<li><strong>Test a New Transaction</strong>";
        echo "<ul>";
        echo "<li>Visit: <code>/admin/pos.php</code></li>";
        echo "<li>Click: Scan button</li>";
        echo "<li>Select: A customer</li>";
        echo "<li>Add: Items (total > ₱100)</li>";
        echo "<li>Checkout: Complete the sale</li>";
        echo "</ul>";
        echo "</li>";
    }
    
    echo "<li><strong>Check PHP Error Logs</strong>";
    echo "<ul>";
    echo "<li>Look for messages with '=== LOYALTY PROCESSING'</li>";
    echo "<li>If not found, loyalty code is not executing</li>";
    echo "</ul>";
    echo "</li>";
    
    echo "</ol>";
    
    // 9. Direct SQL test
    echo "<h2>9. DATABASE VERIFICATION</h2>";
    echo "<p>Run this SQL to verify database integrity:</p>";
    echo "<pre style='background: #f0f0f0; padding: 10px;'>";
    echo "-- Check earning rules\n";
    echo "SELECT * FROM loyalty_rules WHERE rule_type = 'earning';\n\n";
    echo "-- Check recent sales\n";
    echo "SELECT * FROM sales ORDER BY id DESC LIMIT 1;\n\n";
    echo "-- Check loyalty ledger\n";
    echo "SELECT * FROM loyalty_points_ledger ORDER BY id DESC LIMIT 5;\n\n";
    echo "-- Check customer points\n";
    echo "SELECT id, full_name, available_points FROM customers ORDER BY available_points DESC LIMIT 5;\n";
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Fatal Error: " . $e->getMessage() . "</strong></p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    h1, h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
    table { margin: 15px 0; border-collapse: collapse; width: 100%; }
    th { background: #007bff; color: white; padding: 10px; }
    td { padding: 10px; border-bottom: 1px solid #ddd; }
    tr:hover { background: #f9f9f9; }
    code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; }
    pre { background: #fff; border: 1px solid #ddd; padding: 10px; overflow-x: auto; }
    strong { font-weight: bold; }
    p { font-size: 15px; line-height: 1.6; }
    ul, ol { margin: 10px 0 10px 20px; }
    li { margin: 8px 0; }
</style>
