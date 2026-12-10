<?php
/**
 * Sales API
 * Handles POS transactions and sales operations
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Check authentication
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', null, 401);
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($action) {
        case 'create':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            createSale();
            break;
            
        case 'void':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            voidSale();
            break;
            
        case 'get':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getSale();
            break;
            
        case 'list':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            listSales();
            break;
            
        default:
            jsonResponse(false, 'Invalid action', null, 400);
    }
} catch (Exception $e) {
    error_log("Sales API Error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred: ' . $e->getMessage(), null, 500);
}

/**
 * Create a new sale
 */
function createSale() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || empty($input['items'])) {
        jsonResponse(false, 'Invalid sale data');
    }
    
    // Validate required fields
    $customerId = $input['customer_id'] ?? null;
    $items = $input['items'];
    $subtotal = $input['subtotal'];
    $taxAmount = $input['tax_amount'] ?? 0;
    $totalAmount = $input['total_amount'];
    $paymentMethod = $input['payment_method'];
    $amountReceived = $input['amount_received'];
    $changeAmount = $input['change_amount'];
    $discountAmount = $input['discount_amount'] ?? 0;
    $voucherDiscount = $input['voucher_discount'] ?? 0;
    $pointsRedeemed = $input['points_redeemed'] ?? 0;
    $pointsRedeemedValue = $input['points_redeemed_value'] ?? 0;
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        // Generate transaction and receipt numbers
        $transactionNumber = generateTransactionNumber('TXN');
        $receiptNumber = generateTransactionNumber('RCT');
        
        // Check if sale has fuel
        $hasFuel = false;
        $transactionType = 'regular';
        foreach ($items as $item) {
            if ($item['type'] === 'fuel') {
                $hasFuel = true;
                break;
            }
        }
        
        if ($hasFuel) {
            $transactionType = count($items) > 1 ? 'mixed' : 'fuel';
        }
        
        // Insert sale record
        $stmt = $pdo->prepare("
            INSERT INTO sales (
                transaction_number, receipt_number, customer_id, cashier_id,
                transaction_date, transaction_time, subtotal, discount_amount,
                voucher_discount, points_redeemed, points_redeemed_value,
                tax_amount, total_amount, payment_method, amount_received,
                change_amount, has_fuel, transaction_type, status
            ) VALUES (?, ?, ?, ?, CURDATE(), CURTIME(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed')
        ");
        
        $stmt->execute([
            $transactionNumber,
            $receiptNumber,
            $customerId,
            $_SESSION['user_id'],
            $subtotal,
            $discountAmount,
            $voucherDiscount,
            $pointsRedeemed,
            $pointsRedeemedValue,
            $taxAmount,
            $totalAmount,
            $paymentMethod,
            $amountReceived,
            $changeAmount,
            $hasFuel ? 1 : 0,
            $transactionType
        ]);
        
        $saleId = $pdo->lastInsertId();
        
        // Insert sale items and update inventory
        foreach ($items as $item) {
            $itemType = $item['type'];
            $productId = $itemType === 'product' ? $item['id'] : null;
            $fuelTypeId = $itemType === 'fuel' ? $item['id'] : null;
            $quantity = $item['quantity'];
            $unitPrice = $item['price'];
            // For fuel items, use totalAmount if available; for products calculate normally
            $itemTotal = ($itemType === 'fuel' && isset($item['totalAmount'])) 
                ? $item['totalAmount'] 
                : $quantity * $unitPrice;
            // For fuel, subtotal is the exact amount entered; for products it's calculated
            $itemSubtotal = ($itemType === 'fuel' && isset($item['totalAmount'])) 
                ? $item['totalAmount'] 
                : $itemTotal;
            $pumpNumber = $item['pumpNumber'] ?? null;
            
            // Insert sale item
            $stmt = $pdo->prepare("
                INSERT INTO sale_items (
                    sale_id, product_id, fuel_type_id, item_type, item_name,
                    quantity, unit_price, subtotal, total_amount, pump_number
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $saleId,
                $productId,
                $fuelTypeId,
                $itemType,
                $item['name'],
                $quantity,
                $unitPrice,
                $itemSubtotal,
                $itemTotal,
                $pumpNumber
            ]);
            
            // Update inventory
            if ($itemType === 'product') {
                // Get current stock
                $stmt = $pdo->prepare("SELECT current_stock FROM products WHERE id = ?");
                $stmt->execute([$productId]);
                $product = $stmt->fetch();
                
                if (!$product) {
                    throw new Exception("Product not found");
                }
                
                $previousQty = $product['current_stock'];
                $newQty = $previousQty - $quantity;
                
                if ($newQty < 0) {
                    throw new Exception("Insufficient stock for " . $item['name']);
                }
                
                // Update product stock
                $stmt = $pdo->prepare("UPDATE products SET current_stock = ? WHERE id = ?");
                $stmt->execute([$newQty, $productId]);
                
                // Log inventory movement
                $stmt = $pdo->prepare("
                    INSERT INTO inventory_movements (
                        product_id, movement_type, previous_quantity, movement_quantity,
                        new_quantity, reference_number, processed_by
                    ) VALUES (?, 'sale', ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $productId,
                    $previousQty,
                    $quantity,
                    $newQty,
                    $transactionNumber,
                    $_SESSION['user_id']
                ]);
                
            } elseif ($itemType === 'fuel') {
                // Get current fuel stock
                $stmt = $pdo->prepare("SELECT current_stock FROM fuel_types WHERE id = ?");
                $stmt->execute([$fuelTypeId]);
                $fuel = $stmt->fetch();
                
                if (!$fuel) {
                    throw new Exception("Fuel type not found");
                }
                
                $previousQty = $fuel['current_stock'];
                $newQty = $previousQty - $quantity;
                
                // Update fuel stock
                $stmt = $pdo->prepare("UPDATE fuel_types SET current_stock = ? WHERE id = ?");
                $stmt->execute([$newQty, $fuelTypeId]);
                
                // Log fuel movement
                $stmt = $pdo->prepare("
                    INSERT INTO fuel_movements (
                        fuel_type_id, movement_type, previous_quantity, movement_quantity,
                        new_quantity, reference_number, pump_number, processed_by
                    ) VALUES (?, 'sale', ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $fuelTypeId,
                    $previousQty,
                    $quantity,
                    $newQty,
                    $transactionNumber,
                    $pumpNumber,
                    $_SESSION['user_id']
                ]);
            }
        }
        
        // Insert payment record
        $stmt = $pdo->prepare("
            INSERT INTO sale_payments (sale_id, payment_method, amount)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$saleId, $paymentMethod, $amountReceived]);
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'sale_created',
            'pos',
            "Sale created: {$transactionNumber} - Total: " . formatCurrency($totalAmount)
        );
        
        // Commit transaction
        $pdo->commit();
        
        // ===== LOYALTY POINTS - PROCESSED AFTER COMMIT =====
        // This is now outside the transaction, so it won't roll back if there's an issue
        try {
            if ($customerId) {
                error_log("=== LOYALTY PROCESSING STARTED ===");
                error_log("Customer ID: {$customerId}");
                error_log("Sale ID: {$saleId}");
                error_log("Subtotal: {$subtotal}");
                
                // DIRECT TEST - Write to a file to confirm execution
                file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                    "[" . date('Y-m-d H:i:s') . "] Processing loyalty for Sale ID {$saleId}, Customer {$customerId}, Subtotal: {$subtotal}\n",
                    FILE_APPEND);
                
                // Get loyalty earning rule
                $stmt = $pdo->query("
                    SELECT * FROM loyalty_rules 
                    WHERE rule_type = 'earning' AND status = 'active' 
                    ORDER BY id ASC LIMIT 1
                ");
                $loyaltyRule = $stmt->fetch();
                
                error_log("Loyalty rule found: " . ($loyaltyRule ? "YES (ID={$loyaltyRule['id']})" : "NO"));
                file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                    "[" . date('Y-m-d H:i:s') . "] Rule found: " . ($loyaltyRule ? "YES" : "NO") . "\n",
                    FILE_APPEND);
                
                if ($loyaltyRule) {
                    error_log("Rule details - Amount: {$loyaltyRule['amount_spent']}, Points: {$loyaltyRule['points_value']}");
                    
                    $eligibleAmount = $subtotal;
                    $pointsToEarn = floor($eligibleAmount / $loyaltyRule['amount_spent']) * $loyaltyRule['points_value'];
                    
                    error_log("Calculation: floor({$eligibleAmount} / {$loyaltyRule['amount_spent']}) * {$loyaltyRule['points_value']} = {$pointsToEarn}");
                    file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                        "[" . date('Y-m-d H:i:s') . "] Points calculation: {$pointsToEarn}\n",
                        FILE_APPEND);
                    
                    if ($pointsToEarn > 0) {
                        error_log("Points to earn: {$pointsToEarn}");
                        
                        // Get current customer points
                        $stmt = $pdo->prepare("SELECT available_points FROM customers WHERE id = ?");
                        $stmt->execute([$customerId]);
                        $customer = $stmt->fetch();
                        
                        if ($customer) {
                            $balanceBefore = $customer['available_points'];
                            $balanceAfter = $balanceBefore + $pointsToEarn;
                            
                            error_log("Customer balance: before={$balanceBefore}, after={$balanceAfter}");
                            file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                                "[" . date('Y-m-d H:i:s') . "] Customer balance: {$balanceBefore} -> {$balanceAfter}\n",
                                FILE_APPEND);
                            
                            // Update customer points
                            $stmt = $pdo->prepare("
                                UPDATE customers 
                                SET available_points = available_points + ?,
                                    total_points_earned = total_points_earned + ?,
                                    total_purchases = total_purchases + ?,
                                    total_transactions = total_transactions + 1
                                WHERE id = ?
                            ");
                            $result = $stmt->execute([$pointsToEarn, $pointsToEarn, $totalAmount, $customerId]);
                            error_log("Customer update: " . ($result ? "SUCCESS" : "FAILED"));
                            file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                                "[" . date('Y-m-d H:i:s') . "] Customer update: " . ($result ? "SUCCESS" : "FAILED") . "\n",
                                FILE_APPEND);
                            
                            // Log points earned in ledger
                            $stmt = $pdo->prepare("
                                INSERT INTO loyalty_points_ledger (
                                    customer_id, transaction_type, points, balance_before, balance_after,
                                    reference_type, reference_id, reference_number, description, processed_by
                                ) VALUES (?, 'earned', ?, ?, ?, 'sale', ?, ?, ?, ?)
                            ");
                            $result = $stmt->execute([
                                $customerId,
                                $pointsToEarn,
                                $balanceBefore,
                                $balanceAfter,
                                $saleId,
                                $transactionNumber,
                                "Points earned from purchase",
                                $_SESSION['user_id'] ?? 1
                            ]);
                            error_log("Ledger entry: " . ($result ? "SUCCESS" : "FAILED"));
                            file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                                "[" . date('Y-m-d H:i:s') . "] Ledger entry: " . ($result ? "SUCCESS" : "FAILED") . "\n",
                                FILE_APPEND);
                            
                            // Update sale record
                            $stmt = $pdo->prepare("UPDATE sales SET loyalty_points_earned = ? WHERE id = ?");
                            $result = $stmt->execute([$pointsToEarn, $saleId]);
                            error_log("Sale update: " . ($result ? "SUCCESS" : "FAILED"));
                            file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                                "[" . date('Y-m-d H:i:s') . "] Sale update: " . ($result ? "SUCCESS" : "FAILED") . "\n",
                                FILE_APPEND);
                            
                            error_log("=== LOYALTY PROCESSING COMPLETED ===");
                            file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                                "[" . date('Y-m-d H:i:s') . "] COMPLETED\n\n",
                                FILE_APPEND);
                        } else {
                            error_log("ERROR: Customer not found");
                            file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                                "[" . date('Y-m-d H:i:s') . "] ERROR: Customer not found\n",
                                FILE_APPEND);
                        }
                    } else {
                        error_log("No points earned - subtotal below threshold");
                        file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                            "[" . date('Y-m-d H:i:s') . "] No points (below threshold)\n",
                            FILE_APPEND);
                    }
                } else {
                    error_log("ERROR: No active loyalty rule found");
                    file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                        "[" . date('Y-m-d H:i:s') . "] ERROR: No active rule\n",
                        FILE_APPEND);
                }
            } else {
                error_log("No customer ID - points not processed");
                file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                    "[" . date('Y-m-d H:i:s') . "] No customer ID\n",
                    FILE_APPEND);
            }
        } catch (Exception $loyaltyEx) {
            error_log("Loyalty processing error (non-critical): " . $loyaltyEx->getMessage());
            file_put_contents(__DIR__ . '/../loyalty-debug.log', 
                "[" . date('Y-m-d H:i:s') . "] ERROR: " . $loyaltyEx->getMessage() . "\n",
                FILE_APPEND);
            // Don't fail the sale if loyalty processing fails
        }
        // ===== END LOYALTY POINTS PROCESSING =====
        
        jsonResponse(true, 'Sale completed successfully', [
            'sale_id' => $saleId,
            'transaction_number' => $transactionNumber,
            'receipt_number' => $receiptNumber,
            'total_amount' => $totalAmount
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Void a sale
 */
function voidSale() {
    global $pdo;
    
    // Only admin can void sales
    if ($_SESSION['role_name'] !== 'Administrator') {
        jsonResponse(false, 'Unauthorized', null, 403);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $saleId = $input['sale_id'] ?? null;
    $reason = $input['reason'] ?? '';
    
    if (!$saleId) {
        jsonResponse(false, 'Sale ID is required');
    }
    
    $pdo->beginTransaction();
    
    try {
        // Get sale details
        $stmt = $pdo->prepare("SELECT * FROM sales WHERE id = ? AND status = 'completed'");
        $stmt->execute([$saleId]);
        $sale = $stmt->fetch();
        
        if (!$sale) {
            jsonResponse(false, 'Sale not found or already voided');
        }
        
        // Update sale status
        $stmt = $pdo->prepare("
            UPDATE sales 
            SET status = 'voided', void_reason = ?, voided_by = ?, voided_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$reason, $_SESSION['user_id'], $saleId]);
        
        // Reverse inventory movements
        $stmt = $pdo->prepare("SELECT * FROM sale_items WHERE sale_id = ?");
        $stmt->execute([$saleId]);
        $items = $stmt->fetchAll();
        
        foreach ($items as $item) {
            if ($item['item_type'] === 'product' && $item['product_id']) {
                // Return stock
                $stmt = $pdo->prepare("
                    UPDATE products 
                    SET current_stock = current_stock + ? 
                    WHERE id = ?
                ");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            } elseif ($item['item_type'] === 'fuel' && $item['fuel_type_id']) {
                // Return fuel stock
                $stmt = $pdo->prepare("
                    UPDATE fuel_types 
                    SET current_stock = current_stock + ? 
                    WHERE id = ?
                ");
                $stmt->execute([$item['quantity'], $item['fuel_type_id']]);
            }
        }
        
        // Reverse loyalty points if applicable
        if ($sale['customer_id'] && $sale['loyalty_points_earned'] > 0) {
            $stmt = $pdo->prepare("
                UPDATE customers 
                SET available_points = available_points - ?,
                    total_points_earned = total_points_earned - ?
                WHERE id = ?
            ");
            $stmt->execute([
                $sale['loyalty_points_earned'],
                $sale['loyalty_points_earned'],
                $sale['customer_id']
            ]);
        }
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'sale_voided',
            'sales',
            "Sale voided: {$sale['transaction_number']} - Reason: {$reason}"
        );
        
        $pdo->commit();
        
        jsonResponse(true, 'Sale voided successfully');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Get sale details
 */
function getSale() {
    global $pdo;
    
    $saleId = $_GET['id'] ?? null;
    
    if (!$saleId) {
        jsonResponse(false, 'Sale ID is required');
    }
    
    $stmt = $pdo->prepare("
        SELECT s.*, c.full_name as customer_name, u.full_name as cashier_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        JOIN users u ON s.cashier_id = u.id
        WHERE s.id = ?
    ");
    $stmt->execute([$saleId]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        jsonResponse(false, 'Sale not found');
    }
    
    // Get sale items
    $stmt = $pdo->prepare("SELECT * FROM sale_items WHERE sale_id = ?");
    $stmt->execute([$saleId]);
    $sale['items'] = $stmt->fetchAll();
    
    jsonResponse(true, 'Sale retrieved successfully', $sale);
}

/**
 * List sales with pagination and filters
 */
function listSales() {
    global $pdo;
    
    $page = $_GET['page'] ?? 1;
    $perPage = $_GET['per_page'] ?? 20;
    $offset = ($page - 1) * $perPage;
    
    $dateFrom = $_GET['date_from'] ?? date('Y-m-d');
    $dateTo = $_GET['date_to'] ?? date('Y-m-d');
    $status = $_GET['status'] ?? '';
    $cashierId = $_GET['cashier_id'] ?? '';
    
    // Build query with explicit WHERE conditions
    $whereConditions = [];
    $params = [];
    
    // Date range filter
    $whereConditions[] = "DATE(s.transaction_date) BETWEEN ? AND ?";
    $params[] = $dateFrom;
    $params[] = $dateTo;
    
    // Status filter
    if ($status) {
        $whereConditions[] = "s.status = ?";
        $params[] = $status;
    }
    
    // Cashier filter
    if ($cashierId) {
        $whereConditions[] = "s.cashier_id = ?";
        $params[] = $cashierId;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM sales s WHERE {$whereClause}");
    if (!$countStmt->execute($params)) {
        jsonResponse(false, 'Count error: ' . json_encode($countStmt->errorInfo()));
    }
    $total = $countStmt->fetchColumn();
    
    // Get sales data - add LIMIT parameters
    $queryParams = $params;
    $queryParams[] = $offset;
    $queryParams[] = $perPage;
    
    $stmt = $pdo->prepare("
        SELECT s.*, c.full_name as customer_name, u.full_name as cashier_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        JOIN users u ON s.cashier_id = u.id
        WHERE {$whereClause}
        ORDER BY s.created_at DESC
        LIMIT ?, ?
    ");
    if (!$stmt->execute($queryParams)) {
        jsonResponse(false, 'Query error: ' . json_encode($stmt->errorInfo()));
    }
    $sales = $stmt->fetchAll();
    
    jsonResponse(true, 'Sales retrieved successfully', [
        'sales' => $sales,
        'total' => $total,
        'page' => (int)$page,
        'per_page' => (int)$perPage,
        'total_pages' => ceil($total / $perPage)
    ]);
}
?>
