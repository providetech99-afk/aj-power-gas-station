<?php
/**
 * Products/Inventory API
 * Handles product and inventory operations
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
            requireAdminRole();
            createProduct();
            break;
            
        case 'update':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            requireAdminRole();
            updateProduct();
            break;
            
        case 'get':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getProduct();
            break;
            
        case 'list':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            listProducts();
            break;
            
        case 'delete':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            requireAdminRole();
            deleteProduct();
            break;
            
        case 'adjust_stock':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            requireAdminRole();
            adjustStock();
            break;
            
        case 'stock_in':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            requireAdminRole();
            stockIn();
            break;
            
        case 'stock_out':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            requireAdminRole();
            stockOut();
            break;
            
        case 'movements':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getMovements();
            break;
            
        case 'low_stock':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getLowStock();
            break;
            
        default:
            jsonResponse(false, 'Invalid action', null, 400);
    }
} catch (Exception $e) {
    error_log("Products API Error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred: ' . $e->getMessage(), null, 500);
}

/**
 * Create a new product
 */
function createProduct() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $productName = $input['product_name'] ?? '';
    $categoryId = $input['category_id'] ?? null;
    $costPrice = $input['cost_price'] ?? 0;
    $sellingPrice = $input['selling_price'] ?? 0;
    $currentStock = $input['current_stock'] ?? 0;
    $minimumStock = $input['minimum_stock'] ?? 0;
    
    if (empty($productName)) {
        jsonResponse(false, 'Product name is required');
    }
    
    try {
        // Generate product code
        $productCode = generateUniqueCode('PRD', 6);
        
        // Ensure uniqueness
        $stmt = $pdo->prepare("SELECT id FROM products WHERE product_code = ?");
        $stmt->execute([$productCode]);
        while ($stmt->fetch()) {
            $productCode = generateUniqueCode('PRD', 6);
            $stmt->execute([$productCode]);
        }
        
        // Check for duplicate barcode if provided
        if (!empty($input['barcode'])) {
            $stmt = $pdo->prepare("SELECT id FROM products WHERE barcode = ?");
            $stmt->execute([$input['barcode']]);
            if ($stmt->fetch()) {
                jsonResponse(false, 'Product with this barcode already exists');
            }
        }
        
        // Insert product
        $stmt = $pdo->prepare("
            INSERT INTO products (
                product_code, barcode, product_name, description, category_id,
                brand, unit_of_measurement, cost_price, selling_price,
                current_stock, minimum_stock, maximum_stock, supplier_id,
                earns_loyalty_points, status, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)
        ");
        
        $stmt->execute([
            $productCode,
            $input['barcode'] ?? null,
            $productName,
            $input['description'] ?? null,
            $categoryId,
            $input['brand'] ?? null,
            $input['unit_of_measurement'] ?? 'pcs',
            $costPrice,
            $sellingPrice,
            $currentStock,
            $minimumStock,
            $input['maximum_stock'] ?? null,
            $input['supplier_id'] ?? null,
            $input['earns_loyalty_points'] ?? 1,
            $_SESSION['user_id']
        ]);
        
        $productId = $pdo->lastInsertId();
        
        // Log initial stock if any
        if ($currentStock > 0) {
            $stmt = $pdo->prepare("
                INSERT INTO inventory_movements (
                    product_id, movement_type, previous_quantity, movement_quantity,
                    new_quantity, reason, processed_by
                ) VALUES (?, 'stock_in', 0, ?, ?, 'Initial stock', ?)
            ");
            $stmt->execute([$productId, $currentStock, $currentStock, $_SESSION['user_id']]);
        }
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'product_created',
            'inventory',
            "Product created: {$productCode} - {$productName}"
        );
        
        jsonResponse(true, 'Product created successfully', [
            'product_id' => $productId,
            'product_code' => $productCode
        ]);
        
    } catch (PDOException $e) {
        error_log("Create Product Error: " . $e->getMessage());
        jsonResponse(false, 'Error creating product', null, 500);
    }
}

/**
 * Update product
 */
function updateProduct() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $productId = $input['product_id'] ?? null;
    
    if (!$productId) {
        jsonResponse(false, 'Product ID is required');
    }
    
    try {
        // Check if product exists
        $stmt = $pdo->prepare("SELECT product_code FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        
        if (!$product) {
            jsonResponse(false, 'Product not found');
        }
        
        // Check for duplicate barcode (excluding current product)
        if (!empty($input['barcode'])) {
            $stmt = $pdo->prepare("SELECT id FROM products WHERE barcode = ? AND id != ?");
            $stmt->execute([$input['barcode'], $productId]);
            if ($stmt->fetch()) {
                jsonResponse(false, 'Another product with this barcode already exists');
            }
        }
        
        // Update product (excluding stock - use adjust_stock for that)
        $stmt = $pdo->prepare("
            UPDATE products 
            SET barcode = ?, product_name = ?, description = ?, category_id = ?,
                brand = ?, unit_of_measurement = ?, cost_price = ?, selling_price = ?,
                minimum_stock = ?, maximum_stock = ?, supplier_id = ?,
                earns_loyalty_points = ?, status = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $input['barcode'] ?? null,
            $input['product_name'],
            $input['description'] ?? null,
            $input['category_id'] ?? null,
            $input['brand'] ?? null,
            $input['unit_of_measurement'] ?? 'pcs',
            $input['cost_price'],
            $input['selling_price'],
            $input['minimum_stock'] ?? 0,
            $input['maximum_stock'] ?? null,
            $input['supplier_id'] ?? null,
            $input['earns_loyalty_points'] ?? 1,
            $input['status'] ?? 'active',
            $productId
        ]);
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'product_updated',
            'inventory',
            "Product updated: {$product['product_code']}"
        );
        
        jsonResponse(true, 'Product updated successfully');
        
    } catch (PDOException $e) {
        error_log("Update Product Error: " . $e->getMessage());
        jsonResponse(false, 'Error updating product', null, 500);
    }
}

/**
 * Get product details
 */
function getProduct() {
    global $pdo;
    
    $productId = $_GET['id'] ?? null;
    
    if (!$productId) {
        jsonResponse(false, 'Product ID is required');
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, 
                   pc.category_name,
                   s.supplier_name
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.id = ?
        ");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        
        if (!$product) {
            jsonResponse(false, 'Product not found');
        }
        
        jsonResponse(true, 'Product retrieved successfully', $product);
        
    } catch (PDOException $e) {
        error_log("Get Product Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving product', null, 500);
    }
}

/**
 * List products with pagination
 */
function listProducts() {
    global $pdo;
    
    $page = $_GET['page'] ?? 1;
    $perPage = $_GET['per_page'] ?? 20;
    $offset = ($page - 1) * $perPage;
    $search = $_GET['search'] ?? '';
    $categoryId = $_GET['category_id'] ?? '';
    $status = $_GET['status'] ?? '';
    $stockStatus = $_GET['stock_status'] ?? ''; // low, out, normal
    
    // Build WHERE conditions with proper parameter binding
    $whereConditions = [];
    $params = [];
    
    // Search filter
    if ($search) {
        $searchParam = "%{$search}%";
        $whereConditions[] = "(p.product_name LIKE ? OR p.product_code LIKE ? OR p.barcode LIKE ?)";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    // Category filter
    if ($categoryId) {
        $whereConditions[] = "p.category_id = ?";
        $params[] = $categoryId;
    }
    
    // Status filter
    if ($status) {
        $whereConditions[] = "p.status = ?";
        $params[] = $status;
    }
    
    // Stock status filter - no parameters needed for these
    if ($stockStatus === 'low') {
        $whereConditions[] = "p.current_stock <= p.minimum_stock AND p.current_stock > 0";
    } elseif ($stockStatus === 'out') {
        $whereConditions[] = "p.current_stock = 0";
    }
    
    // If no filters, use default
    if (empty($whereConditions)) {
        $whereConditions[] = "1=1";
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE {$whereClause}");
    if (!$countStmt->execute($params)) {
        jsonResponse(false, 'Count error: ' . json_encode($countStmt->errorInfo()));
    }
    $total = $countStmt->fetchColumn();
    
    // Get products - add LIMIT parameters
    $queryParams = $params;
    $queryParams[] = $offset;
    $queryParams[] = $perPage;
    
    $stmt = $pdo->prepare("
        SELECT p.*, 
               pc.category_name,
               s.supplier_name
        FROM products p
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        LEFT JOIN suppliers s ON p.supplier_id = s.id
        WHERE {$whereClause}
        ORDER BY p.product_name ASC
        LIMIT ?, ?
    ");
    if (!$stmt->execute($queryParams)) {
        jsonResponse(false, 'Query error: ' . json_encode($stmt->errorInfo()));
    }
    $products = $stmt->fetchAll();
    
    jsonResponse(true, 'Products retrieved successfully', [
        'products' => $products,
        'total' => $total,
        'page' => (int)$page,
        'per_page' => (int)$perPage,
        'total_pages' => ceil($total / $perPage)
    ]);
}

/**
 * Delete product
 */
function deleteProduct() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $productId = $input['product_id'] ?? null;
    
    if (!$productId) {
        jsonResponse(false, 'Product ID is required');
    }
    
    try {
        // Check if product has sales
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM sale_items WHERE product_id = ?");
        $stmt->execute([$productId]);
        $salesCount = $stmt->fetchColumn();
        
        if ($salesCount > 0) {
            jsonResponse(false, 'Cannot delete product with existing sales. Consider deactivating instead.');
        }
        
        // Get product details for logging
        $stmt = $pdo->prepare("SELECT product_code, product_name FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        
        if (!$product) {
            jsonResponse(false, 'Product not found');
        }
        
        // Delete product
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'product_deleted',
            'inventory',
            "Product deleted: {$product['product_code']} - {$product['product_name']}"
        );
        
        jsonResponse(true, 'Product deleted successfully');
        
    } catch (PDOException $e) {
        error_log("Delete Product Error: " . $e->getMessage());
        jsonResponse(false, 'Error deleting product', null, 500);
    }
}

/**
 * Adjust stock (general adjustment)
 */
function adjustStock() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $productId = $input['product_id'] ?? null;
    $newQuantity = $input['new_quantity'] ?? null;
    $reason = $input['reason'] ?? '';
    
    if (!$productId || $newQuantity === null) {
        jsonResponse(false, 'Product ID and new quantity are required');
    }
    
    if ($newQuantity < 0) {
        jsonResponse(false, 'Quantity cannot be negative');
    }
    
    $pdo->beginTransaction();
    
    try {
        // Get current stock
        $stmt = $pdo->prepare("SELECT product_code, product_name, current_stock FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        
        if (!$product) {
            jsonResponse(false, 'Product not found');
        }
        
        $previousQty = $product['current_stock'];
        $movementQty = $newQuantity - $previousQty;
        
        // Update stock
        $stmt = $pdo->prepare("UPDATE products SET current_stock = ? WHERE id = ?");
        $stmt->execute([$newQuantity, $productId]);
        
        // Log movement
        $stmt = $pdo->prepare("
            INSERT INTO inventory_movements (
                product_id, movement_type, previous_quantity, movement_quantity,
                new_quantity, reason, processed_by
            ) VALUES (?, 'adjustment', ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $productId,
            $previousQty,
            $movementQty,
            $newQuantity,
            $reason,
            $_SESSION['user_id']
        ]);
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'stock_adjusted',
            'inventory',
            "Stock adjusted: {$product['product_code']} - From {$previousQty} to {$newQuantity}"
        );
        
        $pdo->commit();
        jsonResponse(true, 'Stock adjusted successfully');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Stock in
 */
function stockIn() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $productId = $input['product_id'] ?? null;
    $quantity = $input['quantity'] ?? 0;
    $referenceNumber = $input['reference_number'] ?? '';
    $reason = $input['reason'] ?? 'Stock received';
    
    if (!$productId || $quantity <= 0) {
        jsonResponse(false, 'Product ID and valid quantity are required');
    }
    
    $pdo->beginTransaction();
    
    try {
        // Get current stock
        $stmt = $pdo->prepare("SELECT product_code, product_name, current_stock FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        
        if (!$product) {
            jsonResponse(false, 'Product not found');
        }
        
        $previousQty = $product['current_stock'];
        $newQty = $previousQty + $quantity;
        
        // Update stock
        $stmt = $pdo->prepare("UPDATE products SET current_stock = ? WHERE id = ?");
        $stmt->execute([$newQty, $productId]);
        
        // Log movement
        $stmt = $pdo->prepare("
            INSERT INTO inventory_movements (
                product_id, movement_type, previous_quantity, movement_quantity,
                new_quantity, reference_number, reason, processed_by
            ) VALUES (?, 'stock_in', ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $productId,
            $previousQty,
            $quantity,
            $newQty,
            $referenceNumber,
            $reason,
            $_SESSION['user_id']
        ]);
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'stock_in',
            'inventory',
            "Stock in: {$product['product_code']} - Quantity: {$quantity}"
        );
        
        $pdo->commit();
        jsonResponse(true, 'Stock added successfully');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Stock out (not sale)
 */
function stockOut() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $productId = $input['product_id'] ?? null;
    $quantity = $input['quantity'] ?? 0;
    $reason = $input['reason'] ?? '';
    $movementType = $input['movement_type'] ?? 'stock_out'; // damaged, expired, returned
    
    if (!$productId || $quantity <= 0) {
        jsonResponse(false, 'Product ID and valid quantity are required');
    }
    
    if (empty($reason)) {
        jsonResponse(false, 'Reason is required for stock out');
    }
    
    $pdo->beginTransaction();
    
    try {
        // Get current stock
        $stmt = $pdo->prepare("SELECT product_code, product_name, current_stock FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        
        if (!$product) {
            jsonResponse(false, 'Product not found');
        }
        
        $previousQty = $product['current_stock'];
        $newQty = $previousQty - $quantity;
        
        if ($newQty < 0) {
            jsonResponse(false, 'Insufficient stock');
        }
        
        // Update stock
        $stmt = $pdo->prepare("UPDATE products SET current_stock = ? WHERE id = ?");
        $stmt->execute([$newQty, $productId]);
        
        // Log movement
        $stmt = $pdo->prepare("
            INSERT INTO inventory_movements (
                product_id, movement_type, previous_quantity, movement_quantity,
                new_quantity, reason, processed_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $productId,
            $movementType,
            $previousQty,
            $quantity,
            $newQty,
            $reason,
            $_SESSION['user_id']
        ]);
        
        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $_SESSION['username'],
            'stock_out',
            'inventory',
            "Stock out: {$product['product_code']} - Quantity: {$quantity} - Reason: {$reason}"
        );
        
        $pdo->commit();
        jsonResponse(true, 'Stock removed successfully');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Get inventory movements
 */
function getMovements() {
    global $pdo;
    
    $productId = $_GET['product_id'] ?? null;
    $page = $_GET['page'] ?? 1;
    $perPage = $_GET['per_page'] ?? 20;
    $offset = ($page - 1) * $perPage;
    
    if (!$productId) {
        jsonResponse(false, 'Product ID is required');
    }
    
    try {
        // Get total count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory_movements WHERE product_id = ?");
        $stmt->execute([$productId]);
        $total = $stmt->fetchColumn();
        
        // Get movements
        $stmt = $pdo->prepare("
            SELECT im.*, u.full_name as processed_by_name
            FROM inventory_movements im
            LEFT JOIN users u ON im.processed_by = u.id
            WHERE im.product_id = ?
            ORDER BY im.created_at DESC
            LIMIT ?, ?
        ");
        $stmt->execute([$productId, $offset, $perPage]);
        $movements = $stmt->fetchAll();
        
        jsonResponse(true, 'Movements retrieved successfully', [
            'movements' => $movements,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ]);
        
    } catch (PDOException $e) {
        error_log("Get Movements Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving movements', null, 500);
    }
}

/**
 * Get low stock products
 */
function getLowStock() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT p.*, pc.category_name
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            WHERE p.current_stock <= p.minimum_stock
            AND p.status = 'active'
            ORDER BY p.current_stock ASC
        ");
        $products = $stmt->fetchAll();
        
        jsonResponse(true, 'Low stock products retrieved successfully', $products);
        
    } catch (PDOException $e) {
        error_log("Get Low Stock Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving low stock products', null, 500);
    }
}
?>
