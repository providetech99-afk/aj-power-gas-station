<?php
/**
 * Receipt Generation
 * Generates printable receipt for sales transactions
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Get sale ID
$saleId = $_GET['id'] ?? null;

if (!$saleId) {
    die('Sale ID is required');
}

try {
    // Get sale details
    $stmt = $pdo->prepare("
        SELECT s.*, c.full_name as customer_name, c.contact_number as customer_contact,
               u.full_name as cashier_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        JOIN users u ON s.cashier_id = u.id
        WHERE s.id = ?
    ");
    $stmt->execute([$saleId]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        die('Sale not found');
    }
    
    // Get sale items
    $stmt = $pdo->prepare("SELECT * FROM sale_items WHERE sale_id = ? ORDER BY id");
    $stmt->execute([$saleId]);
    $items = $stmt->fetchAll();
    
    // Get business settings
    $businessName = getSetting($pdo, 'business_name', 'AJ Power Gas Station');
    $businessAddress = getSetting($pdo, 'business_address', '');
    $businessContact = getSetting($pdo, 'business_contact', '');
    $receiptFooter = getSetting($pdo, 'receipt_footer', 'Thank you for your business!');
    
} catch (PDOException $e) {
    error_log("Receipt Error: " . $e->getMessage());
    die('Error generating receipt');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?php echo $sale['receipt_number']; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.4;
            padding: 20px;
            max-width: 80mm;
            margin: 0 auto;
            font-weight: bold;
        }
        
        .receipt {
            background: white;
        }
        
        .header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        
        .header h1 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .header p {
            font-size: 11px;
            margin: 2px 0;
            font-weight: bold;
        }
        
        .section {
            margin: 10px 0;
        }
        
        .section-title {
            font-weight: bold;
            margin-bottom: 5px;
            border-bottom: 1px solid #000;
        }
        
        .row {
            display: flex;
            justify-content: space-between;
            margin: 3px 0;
            font-weight: bold;
        }
        
        .items-table {
            width: 100%;
            margin: 10px 0;
        }
        
        .items-table th {
            text-align: left;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
            font-weight: bold;
        }
        
        .items-table td {
            padding: 3px 0;
            font-weight: bold;
        }
        
        .items-table .item-name {
            width: 60%;
        }
        
        .items-table .item-qty {
            width: 15%;
            text-align: right;
        }
        
        .items-table .item-price {
            width: 25%;
            text-align: right;
        }
        
        .totals {
            border-top: 1px solid #000;
            padding-top: 10px;
            margin-top: 10px;
        }
        
        .totals .row {
            margin: 5px 0;
        }
        
        .totals .grand-total {
            font-size: 14px;
            font-weight: bold;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 5px 0;
            margin-top: 5px;
        }
        
        .footer {
            text-align: center;
            border-top: 2px dashed #000;
            padding-top: 10px;
            margin-top: 15px;
        }
        
        .footer p {
            margin: 5px 0;
            font-weight: bold;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .bold {
            font-weight: bold;
        }
        
        @media print {
            body {
                padding: 0;
            }
            
            .no-print {
                display: none;
            }
        }
        
        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .print-btn:hover {
            background: #2563eb;
        }
    </style>
</head>
<body>
    <button class="print-btn no-print" onclick="window.print()">Print Receipt</button>
    
    <div class="receipt">
        <!-- Header -->
        <div class="header">
            <h1><?php echo $businessName; ?></h1>
            <?php if ($businessAddress): ?>
            <p><?php echo $businessAddress; ?></p>
            <?php endif; ?>
            <?php if ($businessContact): ?>
            <p>Tel: <?php echo $businessContact; ?></p>
            <?php endif; ?>
        </div>
        
        <!-- Transaction Info -->
        <div class="section">
            <div class="row">
                <span>Receipt No:</span>
                <span class="bold"><?php echo $sale['receipt_number']; ?></span>
            </div>
            <div class="row">
                <span>Transaction:</span>
                <span><?php echo $sale['transaction_number']; ?></span>
            </div>
            <div class="row">
                <span>Date:</span>
                <span><?php echo date('M d, Y', strtotime($sale['transaction_date'])); ?></span>
            </div>
            <div class="row">
                <span>Time:</span>
                <span><?php echo date('h:i A', strtotime($sale['transaction_time'])); ?></span>
            </div>
            <div class="row">
                <span>Cashier:</span>
                <span><?php echo $sale['cashier_name']; ?></span>
            </div>
            <?php if ($sale['customer_name']): ?>
            <div class="row">
                <span>Customer:</span>
                <span><?php echo $sale['customer_name']; ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Items -->
        <div class="section">
            <div class="section-title">ITEMS PURCHASED</div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th class="item-name">Item</th>
                        <th class="item-qty">Qty</th>
                        <th class="item-price">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="item-name">
                            <?php echo $item['item_name']; ?>
                            <?php if ($item['pump_number']): ?>
                            <br><small>Pump: <?php echo $item['pump_number']; ?></small>
                            <?php endif; ?>
                            <?php if ($item['item_type'] === 'fuel'): ?>
                            <br><small><?php echo formatNumber($item['quantity'], 2); ?> L @ <?php echo formatCurrency($item['unit_price']); ?>/L</small>
                            <?php else: ?>
                            <br><small><?php echo formatNumber($item['quantity'], 2); ?> x <?php echo formatCurrency($item['unit_price']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="item-qty"><?php echo formatNumber($item['quantity'], 2); ?></td>
                        <td class="item-price">
                            <?php 
                            // For fuel items, use subtotal (which should be the exact amount)
                            if ($item['item_type'] === 'fuel') {
                                echo formatCurrency($item['subtotal']);
                            } else {
                                echo formatCurrency($item['total_amount']);
                            }
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Totals -->
        <div class="totals">
            <div class="row">
                <span>Subtotal:</span>
                <span><?php echo formatCurrency($sale['subtotal']); ?></span>
            </div>
            
            <?php if ($sale['discount_amount'] > 0): ?>
            <div class="row">
                <span>Discount:</span>
                <span>-<?php echo formatCurrency($sale['discount_amount']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($sale['voucher_discount'] > 0): ?>
            <div class="row">
                <span>Voucher Discount:</span>
                <span>-<?php echo formatCurrency($sale['voucher_discount']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($sale['points_redeemed_value'] > 0): ?>
            <div class="row">
                <span>Points Redeemed:</span>
                <span>-<?php echo formatCurrency($sale['points_redeemed_value']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($sale['tax_amount'] > 0): ?>
            <div class="row">
                <span>Tax:</span>
                <span><?php echo formatCurrency($sale['tax_amount']); ?></span>
            </div>
            <?php endif; ?>
            
            <div class="row grand-total">
                <span>TOTAL:</span>
                <span><?php echo formatCurrency($sale['total_amount']); ?></span>
            </div>
            
            <div class="row">
                <span>Payment Method:</span>
                <span><?php echo $sale['payment_method']; ?></span>
            </div>
            
            <div class="row">
                <span>Amount Received:</span>
                <span><?php echo formatCurrency($sale['amount_received']); ?></span>
            </div>
            
            <div class="row">
                <span>Change:</span>
                <span><?php echo formatCurrency($sale['change_amount']); ?></span>
            </div>
            
            <?php if ($sale['loyalty_points_earned'] > 0): ?>
            <div class="row">
                <span>Points Earned:</span>
                <span class="bold"><?php echo formatNumber($sale['loyalty_points_earned'], 2); ?> pts</span>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p><?php echo $receiptFooter; ?></p>
            <p>This serves as your official receipt.</p>
            <p class="bold">Please keep this receipt for your records.</p>
            <br>
            <p><small>Powered by AJ Power POS System</small></p>
        </div>
    </div>
    
    <script>
        // Auto print on load
        window.onload = function() {
            // Delay print dialog to ensure content is fully loaded
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
