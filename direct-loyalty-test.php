<?php
// Direct API test - simulates exact POS flow
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

echo "<h1>Direct Loyalty Test - Simulating POS Transaction</h1>";

try {
    // Setup session for API
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    
    // 1. Verify setup
    echo "<h2>Step 1: Verify System Setup</h2>";
    
    $stmt = $pdo->query("SELECT * FROM loyalty_rules WHERE rule_type = 'earning' AND status = 'active' LIMIT 1");
    $earningRule = $stmt->fetch();
    
    if (!$earningRule) {
        echo "<p style='color: red;'>❌ No active earning rule found</p>";
        exit;
    }
    echo "<p style='color: green;'>✅ Active earning rule found: " . $earningRule['rule_name'] . "</p>";
    echo "<p>Rule: ₱" . $earningRule['amount_spent'] . " = " . $earningRule['points_value'] . " point(s)</p>";
    
    // Get a customer
    $stmt = $pdo->query("SELECT * FROM customers WHERE status = 'active' LIMIT 1");
    $customer = $stmt->fetch();
    
    if (!$customer) {
        echo "<p style='color: red;'>❌ No active customer found</p>";
        exit;
    }
    echo "<p style='color: green;'>✅ Customer found: " . $customer['full_name'] . " (ID: " . $customer['id'] . ")</p>";
    echo "<p>Current points: " . $customer['available_points'] . "</p>";
    
    // 2. Simulate POS sale data
    echo "<h2>Step 2: Simulate POS Sale Data</h2>";
    
    $saleData = [
        'customer_id' => $customer['id'],
        'items' => [
            [
                'id' => 1,
                'type' => 'product',
                'name' => 'Test Product',
                'price' => 150.00,
                'quantity' => 1
            ]
        ],
        'subtotal' => 150.00,
        'tax_amount' => 0,
        'total_amount' => 150.00,
        'payment_method' => 'Cash',
        'amount_received' => 150.00,
        'change_amount' => 0
    ];
    
    echo "<p>Sale Data:</p>";
    echo "<pre>";
    print_r($saleData);
    echo "</pre>";
    
    // 3. Simulate the API call
    echo "<h2>Step 3: Execute Sale Creation</h2>";
    
    // Manually execute the createSale logic
    $pdo->beginTransaction();
    
    try {
        // Input validation
        if (!$saleData || empty($saleData['items'])) {
            throw new Exception('Invalid sale data');
        }
        
        $customerId = $saleData['customer_id'] ?? null;
        $items = $saleData['items'];
        $subtotal = $saleData['subtotal'];
        $taxAmount = $saleData['tax_amount'] ?? 0;
        $totalAmount = $saleData['total_amount'];
        $paymentMethod = $saleData['payment_method'];
        $amountReceived = $saleData['amount_received'];
        $changeAmount = $saleData['change_amount'];
        
        echo "<p>✅ Input validated</p>";
        
        // Generate transaction numbers
        $transactionNumber = "DIRECT_" . date('YmdHis');
        $receiptNumber = "REC_" . date('YmdHis');
        
        // Insert sale record
        $stmt = $pdo->prepare("
            INSERT INTO sales (
                transaction_number, receipt_number, customer_id, cashier_id,
                transaction_date, transaction_time, subtotal, tax_amount,
                total_amount, payment_method, amount_received, change_amount,
                status
            ) VALUES (?, ?, ?, ?, CURDATE(), CURTIME(), ?, ?, ?, ?, ?, ?, 'completed')
        ");
        
        $stmt->execute([
            $transactionNumber,
            $receiptNumber,
            $customerId,
            $_SESSION['user_id'],
            $subtotal,
            $taxAmount,
            $totalAmount,
            $paymentMethod,
            $amountReceived,
            $changeAmount
        ]);
        
        $saleId = $pdo->lastInsertId();
        echo "<p>✅ Sale record created (ID: $saleId, TXN: $transactionNumber)</p>";
        
        // Insert sale item (simplified - just for products)
        $stmt = $pdo->prepare("
            INSERT INTO sale_items (
                sale_id, product_id, item_type, item_name,
                quantity, unit_price, subtotal, total_amount
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($items as $item) {
            $itemType = $item['type'];
            $productId = $itemType === 'product' ? $item['id'] : null;
            $quantity = $item['quantity'];
            $unitPrice = $item['price'];
            $itemTotal = $quantity * $unitPrice;
            
            $stmt->execute([
                $saleId,
                $productId,
                $itemType,
                $item['name'],
                $quantity,
                $unitPrice,
                $itemTotal,
                $itemTotal
            ]);
        }
        echo "<p>✅ Sale items inserted</p>";
        
        // NOW THE CRITICAL PART - LOYALTY POINTS
        echo "<h2>Step 4: Loyalty Points Calculation & Update</h2>";
        
        if ($customerId) {
            echo "<p>Customer ID: $customerId (not null) ✅</p>";
            
            // Get earning rule
            $stmt = $pdo->query("
                SELECT * FROM loyalty_rules 
                WHERE rule_type = 'earning' AND status = 'active' 
                ORDER BY id ASC LIMIT 1
            ");
            $loyaltyRule = $stmt->fetch();
            
            if ($loyaltyRule) {
                echo "<p>Loyalty rule found ✅</p>";
                echo "<pre>";
                print_r($loyaltyRule);
                echo "</pre>";
                
                $eligibleAmount = $subtotal;
                $pointsToEarn = floor($eligibleAmount / $loyaltyRule['amount_spent']) * $loyaltyRule['points_value'];
                
                echo "<p>Calculation:</p>";
                echo "<p>  Subtotal: ₱" . number_format($eligibleAmount, 2) . "</p>";
                echo "<p>  Amount per point: ₱" . number_format($loyaltyRule['amount_spent'], 2) . "</p>";
                echo "<p>  Points value: " . $loyaltyRule['points_value'] . "</p>";
                echo "<p>  <strong>Points to earn: " . $pointsToEarn . "</strong></p>";
                
                if ($pointsToEarn > 0) {
                    // Get current customer points
                    $stmt = $pdo->prepare("SELECT available_points FROM customers WHERE id = ?");
                    $stmt->execute([$customerId]);
                    $custData = $stmt->fetch();
                    
                    if (!$custData) {
                        throw new Exception("Customer not found");
                    }
                    
                    $balanceBefore = $custData['available_points'];
                    $balanceAfter = $balanceBefore + $pointsToEarn;
                    
                    echo "<p>Balance before: " . $balanceBefore . " points</p>";
                    echo "<p>Balance after: " . $balanceAfter . " points</p>";
                    
                    // Update customer points
                    $updateStmt = $pdo->prepare("
                        UPDATE customers 
                        SET available_points = available_points + ?,
                            total_points_earned = total_points_earned + ?,
                            total_transactions = total_transactions + 1
                        WHERE id = ?
                    ");
                    $updateStmt->execute([$pointsToEarn, $pointsToEarn, $customerId]);
                    
                    echo "<p style='color: green;'>✅ Customer points updated</p>";
                    echo "<p>  Rows affected: " . $updateStmt->rowCount() . "</p>";
                    
                    // Log points earned
                    $logStmt = $pdo->prepare("
                        INSERT INTO loyalty_points_ledger (
                            customer_id, transaction_type, points, balance_before, balance_after,
                            reference_type, reference_id, reference_number, description, processed_by
                        ) VALUES (?, 'earned', ?, ?, ?, 'sale', ?, ?, ?, ?)
                    ");
                    $logStmt->execute([
                        $customerId,
                        $pointsToEarn,
                        $balanceBefore,
                        $balanceAfter,
                        $saleId,
                        $transactionNumber,
                        "Points earned from purchase",
                        $_SESSION['user_id']
                    ]);
                    
                    echo "<p style='color: green;'>✅ Loyalty ledger entry created</p>";
                    
                    // Update sale record with points earned
                    $saleUpdateStmt = $pdo->prepare("UPDATE sales SET loyalty_points_earned = ? WHERE id = ?");
                    $saleUpdateStmt->execute([$pointsToEarn, $saleId]);
                    
                    echo "<p style='color: green;'>✅ Sales record updated with points earned</p>";
                    
                } else {
                    echo "<p style='color: orange;'>⚠️ No points earned (subtotal below threshold)</p>";
                }
            } else {
                echo "<p style='color: red;'>❌ No active loyalty rule found</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ No customer ID provided</p>";
        }
        
        $pdo->commit();
        
        // 5. Verify results
        echo "<h2>Step 5: Verify Results</h2>";
        
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$customerId]);
        $custAfter = $stmt->fetch();
        
        echo "<p>Customer points after:</p>";
        echo "<p>  Available: " . $custAfter['available_points'] . "</p>";
        echo "<p>  Total earned: " . $custAfter['total_points_earned'] . "</p>";
        
        $stmt = $pdo->prepare("SELECT * FROM sales WHERE id = ?");
        $stmt->execute([$saleId]);
        $saleAfter = $stmt->fetch();
        
        echo "<p>Sale record:</p>";
        echo "<p>  Total amount: ₱" . number_format($saleAfter['total_amount'], 2) . "</p>";
        echo "<p>  Points earned: " . $saleAfter['loyalty_points_earned'] . "</p>";
        
        $stmt = $pdo->query("SELECT * FROM loyalty_points_ledger ORDER BY id DESC LIMIT 1");
        $latestLedger = $stmt->fetch();
        
        echo "<p>Latest ledger entry:</p>";
        echo "<pre>";
        print_r($latestLedger);
        echo "</pre>";
        
        echo "<h2 style='color: green;'>✅ TEST COMPLETED</h2>";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color: red;'><strong>Error: " . $e->getMessage() . "</strong></p>";
        echo "<pre>";
        echo $e->getTraceAsString();
        echo "</pre>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Fatal Error: " . $e->getMessage() . "</strong></p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    h1, h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
    p { font-size: 15px; margin: 8px 0; }
    pre { background: #fff; border: 1px solid #ddd; padding: 10px; overflow-x: auto; margin: 10px 0; }
    strong { font-weight: bold; }
</style>
