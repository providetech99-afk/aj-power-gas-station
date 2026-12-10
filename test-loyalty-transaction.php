<?php
// Test script to simulate and debug a loyalty transaction
require_once __DIR__ . '/config/database.php';

echo "<h2>Loyalty Transaction Debug Test</h2>";

try {
    // 1. Check if earning rule exists
    echo "<h3>1. Checking Loyalty Earning Rules</h3>";
    $stmt = $pdo->query("SELECT * FROM loyalty_rules WHERE rule_type = 'earning'");
    $rules = $stmt->fetchAll();
    
    echo "<pre>";
    print_r($rules);
    echo "</pre>";
    
    if (empty($rules)) {
        echo "<p style='color: red;'><strong>❌ NO EARNING RULES FOUND</strong></p>";
        // Create one
        $stmt = $pdo->prepare("
            INSERT INTO loyalty_rules (rule_name, rule_type, applies_to, amount_spent, points_value, status)
            VALUES (?, 'earning', 'all', ?, ?, 'active')
        ");
        $stmt->execute(['Test Earning Rule', 100.00, 1.00]);
        echo "<p style='color: green;'>✅ Created test earning rule</p>";
    }
    
    // 2. Get a customer
    echo "<h3>2. Finding Test Customer</h3>";
    $stmt = $pdo->query("SELECT * FROM customers LIMIT 1");
    $customer = $stmt->fetch();
    
    if (!$customer) {
        echo "<p style='color: red;'><strong>❌ NO CUSTOMERS FOUND</strong></p>";
        // Create one
        $stmt = $pdo->prepare("
            INSERT INTO customers (customer_code, full_name, contact_number, status, registered_by)
            VALUES (?, ?, ?, 'active', ?)
        ");
        $stmt->execute(['TEST001', 'Test Customer', '09123456789', 1]);
        $customerId = $pdo->lastInsertId();
        
        echo "<p style='color: green;'>✅ Created test customer (ID: $customerId)</p>";
    } else {
        $customerId = $customer['id'];
        echo "<pre>";
        print_r($customer);
        echo "</pre>";
    }
    
    // 3. Check earning rule
    echo "<h3>3. Getting Active Earning Rule</h3>";
    $stmt = $pdo->query("SELECT * FROM loyalty_rules WHERE rule_type = 'earning' AND status = 'active' LIMIT 1");
    $earningRule = $stmt->fetch();
    
    if (!$earningRule) {
        echo "<p style='color: red;'><strong>❌ NO ACTIVE EARNING RULE</strong></p>";
        // Activate one
        $stmt = $pdo->query("SELECT id FROM loyalty_rules WHERE rule_type = 'earning' LIMIT 1");
        $rule = $stmt->fetch();
        if ($rule) {
            $pdo->prepare("UPDATE loyalty_rules SET status = 'active' WHERE id = ?")->execute([$rule['id']]);
            $earningRule = $pdo->prepare("SELECT * FROM loyalty_rules WHERE id = ?")->execute([$rule['id']]);
            echo "<p style='color: green;'>✅ Activated earning rule</p>";
        }
    }
    
    echo "<pre>";
    print_r($earningRule);
    echo "</pre>";
    
    // 4. Create test sale
    echo "<h3>4. Creating Test Sale</h3>";
    
    $transactionNumber = "TEST_TXN_" . date('YmdHis');
    $receiptNumber = "TEST_RCT_" . date('YmdHis');
    $subtotal = 250.00;  // Should earn 2 points with ₱100 rule
    $totalAmount = 250.00;
    
    $pdo->beginTransaction();
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO sales (
                transaction_number, receipt_number, customer_id, cashier_id,
                transaction_date, transaction_time, subtotal, tax_amount,
                total_amount, payment_method, amount_received, change_amount,
                status
            ) VALUES (?, ?, ?, ?, CURDATE(), CURTIME(), ?, 0, ?, 'Cash', ?, 0, 'completed')
        ");
        
        $stmt->execute([
            $transactionNumber,
            $receiptNumber,
            $customerId,
            1,  // admin user
            $subtotal,
            $totalAmount,
            $totalAmount
        ]);
        
        $saleId = $pdo->lastInsertId();
        echo "<p>✅ Created sale with ID: $saleId</p>";
        echo "<p>Transaction: $transactionNumber | Receipt: $receiptNumber</p>";
        
        // 5. Test points calculation
        echo "<h3>5. Testing Points Calculation</h3>";
        
        $eligibleAmount = $subtotal;
        $pointsToEarn = floor($eligibleAmount / $earningRule['amount_spent']) * $earningRule['points_value'];
        
        echo "<p>Subtotal: ₱" . number_format($subtotal, 2) . "</p>";
        echo "<p>Amount per point: ₱" . number_format($earningRule['amount_spent'], 2) . "</p>";
        echo "<p>Points value: " . $earningRule['points_value'] . "</p>";
        echo "<p><strong>Calculated Points: $pointsToEarn</strong></p>";
        
        if ($pointsToEarn > 0) {
            echo "<p style='color: green;'>✅ Points should be earned</p>";
            
            // 6. Get customer current points
            $stmt = $pdo->prepare("SELECT available_points FROM customers WHERE id = ?");
            $stmt->execute([$customerId]);
            $custBefore = $stmt->fetch();
            $balanceBefore = $custBefore['available_points'];
            
            echo "<h3>6. Customer Points Before</h3>";
            echo "<p>Available Points: " . $balanceBefore . "</p>";
            
            // 7. Update customer points
            $balanceAfter = $balanceBefore + $pointsToEarn;
            
            $stmt = $pdo->prepare("
                UPDATE customers 
                SET available_points = available_points + ?,
                    total_points_earned = total_points_earned + ?,
                    total_transactions = total_transactions + 1
                WHERE id = ?
            ");
            $result = $stmt->execute([$pointsToEarn, $pointsToEarn, $customerId]);
            
            echo "<h3>7. Update Result</h3>";
            echo "<p>Update executed: " . ($result ? 'YES' : 'NO') . "</p>";
            echo "<p>Rows affected: " . $stmt->rowCount() . "</p>";
            
            // 8. Log points earned
            $stmt = $pdo->prepare("
                INSERT INTO loyalty_points_ledger (
                    customer_id, transaction_type, points, balance_before, balance_after,
                    reference_type, reference_id, reference_number, description, processed_by
                ) VALUES (?, 'earned', ?, ?, ?, 'sale', ?, ?, ?, ?)
            ");
            $logResult = $stmt->execute([
                $customerId,
                $pointsToEarn,
                $balanceBefore,
                $balanceAfter,
                $saleId,
                $transactionNumber,
                "Test points earned from purchase",
                1  // admin user
            ]);
            
            echo "<h3>8. Ledger Log Result</h3>";
            echo "<p>Log inserted: " . ($logResult ? 'YES' : 'NO') . "</p>";
            
            // 9. Update sale record
            $stmt = $pdo->prepare("UPDATE sales SET loyalty_points_earned = ? WHERE id = ?");
            $updateSaleResult = $stmt->execute([$pointsToEarn, $saleId]);
            
            echo "<h3>9. Sales Record Update</h3>";
            echo "<p>Updated: " . ($updateSaleResult ? 'YES' : 'NO') . "</p>";
            
            // 10. Verify updates
            $stmt = $pdo->prepare("SELECT available_points, total_points_earned FROM customers WHERE id = ?");
            $stmt->execute([$customerId]);
            $custAfter = $stmt->fetch();
            
            echo "<h3>10. Customer Points After</h3>";
            echo "<p>Available Points: " . $custAfter['available_points'] . "</p>";
            echo "<p>Total Earned: " . $custAfter['total_points_earned'] . "</p>";
            
            echo "<h3>11. Ledger Check</h3>";
            $stmt = $pdo->query("SELECT * FROM loyalty_points_ledger ORDER BY id DESC LIMIT 1");
            $latestLedger = $stmt->fetch();
            echo "<pre>";
            print_r($latestLedger);
            echo "</pre>";
            
            echo "<h3>12. Sales Record Check</h3>";
            $stmt = $pdo->prepare("SELECT * FROM sales WHERE id = ?");
            $stmt->execute([$saleId]);
            $saleRecord = $stmt->fetch();
            echo "<pre>";
            print_r($saleRecord);
            echo "</pre>";
            
            $pdo->commit();
            echo "<h3 style='color: green;'>✅ TEST COMPLETED SUCCESSFULLY</h3>";
            echo "<p>All operations executed. Points should now be in customer account.</p>";
            
        } else {
            echo "<p style='color: orange;'>⚠️ No points calculated (subtotal may be below threshold)</p>";
            $pdo->rollBack();
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color: red;'><strong>Error during transaction: " . $e->getMessage() . "</strong></p>";
        throw $e;
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Fatal Error: " . $e->getMessage() . "</strong></p>";
    echo "<pre>";
    echo $e->getTraceAsString();
    echo "</pre>";
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
    h3 { color: #555; margin-top: 20px; }
    p { font-size: 16px; }
    pre { background: #fff; border: 1px solid #ddd; padding: 10px; overflow-x: auto; }
    strong { font-weight: bold; }
</style>
