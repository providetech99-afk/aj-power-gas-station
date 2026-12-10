<?php
// Check the latest sale and what happened with loyalty points
require_once __DIR__ . '/config/database.php';

echo "<h1>Latest Sale Inspection</h1>";

try {
    // Get the latest sale
    $stmt = $pdo->query("
        SELECT 
            s.id,
            s.transaction_number,
            s.receipt_number,
            s.customer_id,
            c.full_name,
            c.available_points,
            c.total_points_earned,
            s.subtotal,
            s.total_amount,
            s.loyalty_points_earned,
            s.created_at
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        ORDER BY s.created_at DESC
        LIMIT 1
    ");
    $latestSale = $stmt->fetch();
    
    if (!$latestSale) {
        echo "<p>No sales found in database</p>";
        exit;
    }
    
    echo "<h2>Latest Sale Details</h2>";
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><td><strong>Sale ID</strong></td><td>" . $latestSale['id'] . "</td></tr>";
    echo "<tr><td><strong>Transaction #</strong></td><td>" . $latestSale['transaction_number'] . "</td></tr>";
    echo "<tr><td><strong>Receipt #</strong></td><td>" . $latestSale['receipt_number'] . "</td></tr>";
    echo "<tr><td><strong>Customer</strong></td><td>" . ($latestSale['full_name'] ?? 'No customer') . " (ID: " . ($latestSale['customer_id'] ?? 'None') . ")</td></tr>";
    echo "<tr><td><strong>Subtotal</strong></td><td>₱" . number_format($latestSale['subtotal'], 2) . "</td></tr>";
    echo "<tr><td><strong>Total Amount</strong></td><td>₱" . number_format($latestSale['total_amount'], 2) . "</td></tr>";
    echo "<tr><td><strong>Points Earned (In Sale Record)</strong></td><td style='background: " . ($latestSale['loyalty_points_earned'] > 0 ? '#28a745; color: white;' : '#ffc107;') . "'><strong>" . ($latestSale['loyalty_points_earned'] ?? 0) . "</strong></td></tr>";
    echo "<tr><td><strong>Customer Available Points</strong></td><td><strong>" . ($latestSale['available_points'] ?? 0) . "</strong></td></tr>";
    echo "<tr><td><strong>Customer Total Earned</strong></td><td><strong>" . ($latestSale['total_points_earned'] ?? 0) . "</strong></td></tr>";
    echo "<tr><td><strong>Sale Date/Time</strong></td><td>" . $latestSale['created_at'] . "</td></tr>";
    echo "</table>";
    
    // Check if there's a ledger entry for this sale
    echo "<h2>Loyalty Ledger for this Sale</h2>";
    $stmt = $pdo->prepare("
        SELECT * FROM loyalty_points_ledger 
        WHERE reference_type = 'sale' AND reference_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$latestSale['id']]);
    $ledgerEntries = $stmt->fetchAll();
    
    if (empty($ledgerEntries)) {
        echo "<p style='color: red;'>❌ No ledger entries found for this sale</p>";
        echo "<p><strong>This is the problem!</strong> The sale doesn't have a matching loyalty ledger entry.</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='width: 100%;'>";
        echo "<tr>";
        echo "<th>ID</th>";
        echo "<th>Type</th>";
        echo "<th>Points</th>";
        echo "<th>Balance Before</th>";
        echo "<th>Balance After</th>";
        echo "<th>Date</th>";
        echo "</tr>";
        
        foreach ($ledgerEntries as $entry) {
            echo "<tr>";
            echo "<td>" . $entry['id'] . "</td>";
            echo "<td>" . $entry['transaction_type'] . "</td>";
            echo "<td>" . $entry['points'] . "</td>";
            echo "<td>" . $entry['balance_before'] . "</td>";
            echo "<td>" . $entry['balance_after'] . "</td>";
            echo "<td>" . $entry['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check the earning rule
    echo "<h2>Active Earning Rule</h2>";
    $stmt = $pdo->query("SELECT * FROM loyalty_rules WHERE rule_type = 'earning' AND status = 'active' LIMIT 1");
    $rule = $stmt->fetch();
    
    if (!$rule) {
        echo "<p style='color: red;'>❌ No active earning rule found</p>";
    } else {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><td><strong>Rule Name</strong></td><td>" . $rule['rule_name'] . "</td></tr>";
        echo "<tr><td><strong>Amount Spent</strong></td><td>₱" . $rule['amount_spent'] . "</td></tr>";
        echo "<tr><td><strong>Points Value</strong></td><td>" . $rule['points_value'] . "</td></tr>";
        echo "<tr><td><strong>Status</strong></td><td>" . $rule['status'] . "</td></tr>";
        echo "</table>";
        
        // Calculate what points SHOULD have been earned
        echo "<h3>Expected Points Calculation</h3>";
        $expectedPoints = floor($latestSale['total_amount'] / $rule['amount_spent']) * $rule['points_value'];
        echo "<p>floor(" . $latestSale['total_amount'] . " / " . $rule['amount_spent'] . ") × " . $rule['points_value'] . " = <strong>" . $expectedPoints . "</strong></p>";
        
        if ($expectedPoints > 0 && $latestSale['loyalty_points_earned'] == 0) {
            echo "<p style='color: red;'><strong>⚠️ PROBLEM: Points should have been earned but weren't!</strong></p>";
            echo "<p>Expected: " . $expectedPoints . " points</p>";
            echo "<p>Actual: 0 points</p>";
        }
    }
    
    // Diagnosis
    echo "<h2>Diagnosis</h2>";
    
    if (!$latestSale['customer_id']) {
        echo "<p style='color: red;'>❌ No customer selected - Points will NOT be earned</p>";
    } else if (!$rule) {
        echo "<p style='color: red;'>❌ No active loyalty rule - Points will NOT be earned</p>";
    } else if ($latestSale['total_amount'] < $rule['amount_spent']) {
        echo "<p style='color: orange;'>⚠️ Total amount below threshold - No points earned as expected</p>";
    } else if ($latestSale['loyalty_points_earned'] == 0) {
        echo "<p style='color: red;'>❌ ISSUE FOUND: Points should have been earned but weren't</p>";
        echo "<p>Possible causes:</p>";
        echo "<ul>";
        echo "<li>Loyalty code in API not executing</li>";
        echo "<li>Database constraints preventing inserts</li>";
        echo "<li>Session user_id not set</li>";
        echo "</ul>";
    } else {
        echo "<p style='color: green;'>✅ Points appear to be working correctly</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error: " . $e->getMessage() . "</strong></p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    h1, h2, h3 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
    table { margin: 15px 0; border-collapse: collapse; }
    th { background: #007bff; color: white; padding: 10px; }
    td { padding: 10px; border-bottom: 1px solid #ddd; }
    p { font-size: 15px; margin: 10px 0; }
    strong { font-weight: bold; }
    ul { margin: 10px 0; }
</style>
