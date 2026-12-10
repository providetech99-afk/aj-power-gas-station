<?php
// Manual script to add loyalty points to test
require_once __DIR__ . '/config/database.php';

echo "<h1>Manual Loyalty Points Adder - For Testing</h1>";

try {
    // 1. Get the first active customer
    echo "<h2>Step 1: Select Customer</h2>";
    $stmt = $pdo->query("SELECT * FROM customers WHERE status = 'active' LIMIT 1");
    $customer = $stmt->fetch();
    
    if (!$customer) {
        echo "<p style='color: red;'>No active customers found</p>";
        exit;
    }
    
    echo "<p>Customer: <strong>" . $customer['full_name'] . "</strong> (ID: " . $customer['id'] . ")</p>";
    echo "<p>Current Points: <strong>" . $customer['available_points'] . "</strong></p>";
    
    // 2. Get earning rule
    echo "<h2>Step 2: Get Loyalty Rule</h2>";
    $stmt = $pdo->query("SELECT * FROM loyalty_rules WHERE rule_type = 'earning' AND status = 'active' LIMIT 1");
    $rule = $stmt->fetch();
    
    if (!$rule) {
        echo "<p style='color: red;'>No active earning rule found</p>";
        exit;
    }
    
    echo "<p>Rule: <strong>" . $rule['rule_name'] . "</strong></p>";
    echo "<p>Amount: ₱" . $rule['amount_spent'] . " = " . $rule['points_value'] . " point(s)</p>";
    
    // 3. Get the last sale for this customer
    echo "<h2>Step 3: Get Last Sale</h2>";
    $stmt = $pdo->prepare("
        SELECT * FROM sales 
        WHERE customer_id = ? AND loyalty_points_earned = 0
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$customer['id']]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        echo "<p style='color: orange;'>No recent sales without loyalty points found for this customer</p>";
        
        // Show all sales for this customer
        $stmt = $pdo->prepare("SELECT * FROM sales WHERE customer_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$customer['id']]);
        $allSales = $stmt->fetchAll();
        
        if (!empty($allSales)) {
            echo "<h3>Recent Sales for this Customer:</h3>";
            foreach ($allSales as $s) {
                echo "<p>";
                echo "TXN: " . $s['transaction_number'] . " | ";
                echo "Amount: ₱" . number_format($s['total_amount'], 2) . " | ";
                echo "Points: " . $s['loyalty_points_earned'] . " | ";
                echo "Date: " . $s['created_at'];
                echo "</p>";
            }
        }
        exit;
    }
    
    echo "<p>Transaction: <strong>" . $sale['transaction_number'] . "</strong></p>";
    echo "<p>Amount: <strong>₱" . number_format($sale['total_amount'], 2) . "</strong></p>";
    echo "<p>Current Points Earned: <strong>" . ($sale['loyalty_points_earned'] ?? 0) . "</strong></p>";
    
    // 4. Calculate points
    echo "<h2>Step 4: Calculate Points</h2>";
    $pointsToAdd = floor($sale['total_amount'] / $rule['amount_spent']) * $rule['points_value'];
    echo "<p>Calculation: floor(" . $sale['total_amount'] . " / " . $rule['amount_spent'] . ") × " . $rule['points_value'] . "</p>";
    echo "<p>Points to add: <strong>" . $pointsToAdd . "</strong></p>";
    
    if ($pointsToAdd <= 0) {
        echo "<p style='color: orange;'>No points to add - subtotal below threshold</p>";
        exit;
    }
    
    // 5. Apply points
    echo "<h2>Step 5: Apply Points (Manual Update)</h2>";
    
    $balanceBefore = $customer['available_points'];
    $balanceAfter = $balanceBefore + $pointsToAdd;
    
    echo "<p>Before: " . $balanceBefore . " points</p>";
    echo "<p>Adding: " . $pointsToAdd . " points</p>";
    echo "<p>After: " . $balanceAfter . " points</p>";
    
    // Update customer points
    $stmt = $pdo->prepare("
        UPDATE customers 
        SET available_points = ?,
            total_points_earned = total_points_earned + ?,
            total_transactions = total_transactions + 1
        WHERE id = ?
    ");
    $result = $stmt->execute([$balanceAfter, $pointsToAdd, $customer['id']]);
    
    echo "<p>Customer update: " . ($result ? "<span style='color: green;'>✅ SUCCESS</span>" : "<span style='color: red;'>❌ FAILED</span>") . "</p>";
    
    // Insert ledger entry
    $stmt = $pdo->prepare("
        INSERT INTO loyalty_points_ledger (
            customer_id, transaction_type, points, balance_before, balance_after,
            reference_type, reference_id, reference_number, description, processed_by
        ) VALUES (?, 'earned', ?, ?, ?, 'sale', ?, ?, ?, ?)
    ");
    $logResult = $stmt->execute([
        $customer['id'],
        $pointsToAdd,
        $balanceBefore,
        $balanceAfter,
        $sale['id'],
        $sale['transaction_number'],
        "Manual points entry for testing",
        1  // admin
    ]);
    
    echo "<p>Ledger entry: " . ($logResult ? "<span style='color: green;'>✅ SUCCESS</span>" : "<span style='color: red;'>❌ FAILED</span>") . "</p>";
    
    // Update sale record
    $stmt = $pdo->prepare("UPDATE sales SET loyalty_points_earned = ? WHERE id = ?");
    $saleResult = $stmt->execute([$pointsToAdd, $sale['id']]);
    
    echo "<p>Sale record update: " . ($saleResult ? "<span style='color: green;'>✅ SUCCESS</span>" : "<span style='color: red;'>❌ FAILED</span>") . "</p>";
    
    // 6. Verify
    echo "<h2>Step 6: Verification</h2>";
    
    $stmt = $pdo->prepare("SELECT available_points, total_points_earned FROM customers WHERE id = ?");
    $stmt->execute([$customer['id']]);
    $custAfter = $stmt->fetch();
    
    echo "<p><strong>✅ MANUAL UPDATE COMPLETE</strong></p>";
    echo "<p>Customer Now Has:</p>";
    echo "<p>  Available Points: " . $custAfter['available_points'] . "</p>";
    echo "<p>  Total Earned: " . $custAfter['total_points_earned'] . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error: " . $e->getMessage() . "</strong></p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    h1, h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
    p { font-size: 15px; margin: 10px 0; }
    strong { font-weight: bold; }
</style>
