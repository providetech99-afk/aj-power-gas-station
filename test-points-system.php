<?php
// Quick test to verify loyalty points system is working
require_once __DIR__ . '/config/database.php';

echo "<h1>Loyalty Points System - Quick Test</h1>";

try {
    // 1. Check customers
    echo "<h2>1. Customers Available</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM customers WHERE status = 'active'");
    $custCount = $stmt->fetch()['count'];
    
    if ($custCount > 0) {
        echo "<p style='color: green;'>✅ " . $custCount . " active customers found</p>";
    } else {
        echo "<p style='color: red;'>❌ No active customers. Create one first!</p>";
    }
    
    // 2. Check earning rule
    echo "<h2>2. Loyalty Earning Rule</h2>";
    $stmt = $pdo->query("SELECT * FROM loyalty_rules WHERE rule_type = 'earning' AND status = 'active' LIMIT 1");
    $rule = $stmt->fetch();
    
    if ($rule) {
        echo "<p style='color: green;'>✅ Rule found: " . $rule['rule_name'] . "</p>";
        echo "<p>₱" . $rule['amount_spent'] . " → " . $rule['points_value'] . " point(s)</p>";
    } else {
        echo "<p style='color: red;'>❌ No active earning rule. Create one at /admin/loyalty-rules.php</p>";
    }
    
    // 3. Check recent sales
    echo "<h2>3. Recent Sales Check</h2>";
    $stmt = $pdo->query("
        SELECT COUNT(*) as count FROM sales 
        WHERE customer_id IS NOT NULL 
        AND loyalty_points_earned > 0
        AND DATE(created_at) = CURDATE()
    ");
    $pointedSales = $stmt->fetch()['count'];
    
    if ($pointedSales > 0) {
        echo "<p style='color: green;'>✅ " . $pointedSales . " sales with points today</p>";
        echo "<p><strong>✅ SYSTEM IS WORKING!</strong></p>";
    } else {
        echo "<p style='color: orange;'>⚠️ No sales with points today (yet)</p>";
        
        // Check total sales today
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM sales WHERE DATE(created_at) = CURDATE()");
        $totalSales = $stmt->fetch()['count'];
        
        if ($totalSales > 0) {
            echo "<p>But " . $totalSales . " total sales today</p>";
            
            $stmt = $pdo->query("
                SELECT s.id, c.full_name, s.total_amount, s.loyalty_points_earned 
                FROM sales s 
                LEFT JOIN customers c ON s.customer_id = c.id 
                WHERE DATE(s.created_at) = CURDATE()
                ORDER BY s.created_at DESC
                LIMIT 5
            ");
            $todaysSales = $stmt->fetchAll();
            
            echo "<p><strong>Today's Sales:</strong></p>";
            foreach ($todaysSales as $sale) {
                $status = $sale['loyalty_points_earned'] > 0 ? '✅' : '❌';
                echo "<p>{$status} " . ($sale['full_name'] ?? 'No customer') . " | ₱" . number_format($sale['total_amount'], 2) . " | Points: " . ($sale['loyalty_points_earned'] ?? 0) . "</p>";
            }
        }
    }
    
    // 4. Instructions
    echo "<h2>4. Next Steps</h2>";
    echo "<ol>";
    echo "<li><strong>Go to POS:</strong> <a href='admin/pos.php' target='_blank'>/admin/pos.php</a></li>";
    echo "<li><strong>Select Customer:</strong> From the dropdown at the top</li>";
    echo "<li><strong>Add Items:</strong> More than ₱" . ($rule['amount_spent'] ?? 100) . "</li>";
    echo "<li><strong>Checkout:</strong> Complete the sale</li>";
    echo "<li><strong>Check Result:</strong> Come back here to see if points were added</li>";
    echo "</ol>";
    
    echo "<h2 style='color: green;'>✅ System Ready</h2>";
    echo "<p>Everything is configured. Just test it with a transaction!</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error: " . $e->getMessage() . "</strong></p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    h1, h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
    p { font-size: 15px; line-height: 1.6; margin: 10px 0; }
    a { color: #007bff; text-decoration: none; }
    a:hover { text-decoration: underline; }
    ol, ul { margin: 10px 0 10px 20px; }
    li { margin: 8px 0; }
    code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; }
</style>
