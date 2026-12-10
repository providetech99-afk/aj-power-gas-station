<?php
/**
 * Fuel Management API
 * Handles fuel deliveries, inventory, and movements
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Check authentication
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', null, 401);
}

// Admin only
requireAdminRole();

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$userId = $_SESSION['user_id'] ?? null;

try {
    switch ($action) {
        // Fuel Deliveries
        case 'create':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            createDelivery();
            break;
            
        case 'list_deliveries':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            listDeliveries();
            break;
            
        case 'get_delivery':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            getDelivery();
            break;
            
        case 'delete_delivery':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            deleteDelivery();
            break;
            
        // Fuel Inventory
        case 'list_inventory':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            listInventory();
            break;
            
        case 'adjust_stock':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            adjustStock();
            break;
            
        case 'update_price':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            updatePrice();
            break;
            
        // Fuel Movements
        case 'list_movements':
            if ($method !== 'GET') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            listMovements();
            break;
            
        // Fuel Type Management
        case 'add_fuel_type':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            addFuelType();
            break;
            
        case 'update_fuel_type':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            updateFuelType();
            break;
            
        case 'delete_fuel_type':
            if ($method !== 'POST') {
                jsonResponse(false, 'Invalid request method', null, 405);
            }
            deleteFuelType();
            break;
        
        default:
            jsonResponse(false, 'Invalid action', null, 400);
    }
} catch (Exception $e) {
    error_log("Fuel API Error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred: ' . $e->getMessage(), null, 500);
}

// ============================================
// FUEL DELIVERIES FUNCTIONS
// ============================================

function createDelivery() {
    global $pdo, $userId;
    
    $fuelTypeId = $_POST['fuel_type_id'] ?? null;
    $supplierId = $_POST['supplier_id'] ?? null;
    $quantityDelivered = $_POST['quantity_delivered'] ?? 0;
    $costPerUnit = $_POST['cost_per_unit'] ?? 0;
    $totalCost = $_POST['total_cost'] ?? 0;
    $deliveryDate = $_POST['delivery_date'] ?? date('Y-m-d');
    $deliveryTime = $_POST['delivery_time'] ?? null;
    $truckPlate = $_POST['truck_plate'] ?? null;
    $driverName = $_POST['driver_name'] ?? null;
    $notes = $_POST['notes'] ?? null;
    
    // Validation
    if (!$fuelTypeId || $quantityDelivered <= 0 || $costPerUnit <= 0) {
        jsonResponse(false, 'Missing or invalid required fields', null, 400);
    }
    
    try {
        // Generate delivery number
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM fuel_deliveries WHERE DATE(created_at) = CURDATE()");
        $result = $stmt->fetch();
        $sequence = str_pad($result['count'] + 1, 4, '0', STR_PAD_LEFT);
        $deliveryNumber = 'FD-' . date('Ymd') . '-' . $sequence;
        
        // Insert delivery
        $stmt = $pdo->prepare("
            INSERT INTO fuel_deliveries (
                delivery_number, fuel_type_id, supplier_id, quantity_delivered, 
                cost_per_unit, total_cost, delivery_date, delivery_time, 
                truck_plate, driver_name, received_by, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $deliveryNumber, $fuelTypeId, $supplierId ?: null, $quantityDelivered,
            $costPerUnit, $totalCost, $deliveryDate, $deliveryTime ?: null,
            $truckPlate ?: null, $driverName ?: null, $userId, $notes ?: null
        ]);
        
        $deliveryId = $pdo->lastInsertId();
        
        // Update fuel stock
        $stmt = $pdo->prepare("
            UPDATE fuel_types 
            SET current_stock = current_stock + ? 
            WHERE id = ?
        ");
        $stmt->execute([$quantityDelivered, $fuelTypeId]);
        
        // Log fuel movement
        $stmt = $pdo->prepare("
            SELECT current_stock - ? as previous_stock FROM fuel_types WHERE id = ?
        ");
        $stmt->execute([$quantityDelivered, $fuelTypeId]);
        $result = $stmt->fetch();
        
        $stmt = $pdo->prepare("
            INSERT INTO fuel_movements (
                fuel_type_id, movement_type, previous_quantity, movement_quantity,
                new_quantity, reference_number, processed_by, reason
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $fuelTypeId, 'delivery', $result['previous_stock'], $quantityDelivered,
            $result['previous_stock'] + $quantityDelivered, $deliveryNumber, $userId, 'Delivery received'
        ]);
        
        // Log activity
        logFuelActivity(
            'fuel_delivery_recorded',
            'Fuel Management',
            "Recorded fuel delivery: $deliveryNumber - $quantityDelivered liters"
        );
        
        jsonResponse(true, 'Delivery recorded successfully', ['id' => $deliveryId, 'number' => $deliveryNumber]);
    } catch (Exception $e) {
        error_log("Create Delivery Error: " . $e->getMessage());
        jsonResponse(false, 'Error recording delivery: ' . $e->getMessage(), null, 500);
    }
}

function listDeliveries() {
    global $pdo;
    
    $page = $_GET['page'] ?? 1;
    $limit = $_GET['limit'] ?? 15;
    $offset = ($page - 1) * $limit;
    
    $search = $_GET['search'] ?? '';
    $fuelType = $_GET['fuel_type'] ?? '';
    $dateFrom = $_GET['date_from'] ?? '';
    $dateTo = $_GET['date_to'] ?? '';
    
    try {
        $where = "WHERE 1=1";
        $params = [];
        
        if ($search) {
            $where .= " AND fd.delivery_number LIKE ?";
            $params[] = "%$search%";
        }
        
        if ($fuelType) {
            $where .= " AND fd.fuel_type_id = ?";
            $params[] = $fuelType;
        }
        
        if ($dateFrom) {
            $where .= " AND DATE(fd.delivery_date) >= ?";
            $params[] = $dateFrom;
        }
        
        if ($dateTo) {
            $where .= " AND DATE(fd.delivery_date) <= ?";
            $params[] = $dateTo;
        }
        
        // Get total count
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM fuel_deliveries fd $where");
        $stmt->execute($params);
        $totalResult = $stmt->fetch();
        $total = $totalResult['total'];
        
        // Get deliveries
        $stmt = $pdo->prepare("
            SELECT 
                fd.*,
                ft.fuel_name,
                s.supplier_name,
                u.username as receiver_name
            FROM fuel_deliveries fd
            LEFT JOIN fuel_types ft ON fd.fuel_type_id = ft.id
            LEFT JOIN suppliers s ON fd.supplier_id = s.id
            LEFT JOIN users u ON fd.received_by = u.id
            $where
            ORDER BY fd.created_at DESC
            LIMIT ? OFFSET ?
        ");
        
        $stmt->execute(array_merge($params, [$limit, $offset]));
        $deliveries = $stmt->fetchAll();
        
        // Get statistics
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_deliveries,
                COALESCE(SUM(quantity_delivered), 0) as total_quantity,
                COALESCE(SUM(CASE WHEN MONTH(delivery_date) = MONTH(CURDATE()) AND YEAR(delivery_date) = YEAR(CURDATE()) THEN total_cost ELSE 0 END), 0) as total_cost_month,
                COALESCE(SUM(CASE WHEN MONTH(delivery_date) = MONTH(CURDATE()) AND YEAR(delivery_date) = YEAR(CURDATE()) THEN 1 ELSE 0 END), 0) as month_deliveries,
                COALESCE(SUM(total_cost) / NULLIF(SUM(quantity_delivered), 0), 0) as avg_cost_per_liter
            FROM fuel_deliveries
        ");
        $stmt->execute();
        $statistics = $stmt->fetch();
        
        jsonResponse(true, 'Deliveries retrieved', [
            'deliveries' => $deliveries,
            'statistics' => $statistics,
            'pagination' => [
                'current_page' => (int)$page,
                'total_pages' => (int)ceil($total / $limit),
                'total' => (int)$total,
                'per_page' => (int)$limit
            ]
        ]);
    } catch (Exception $e) {
        error_log("List Deliveries Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving deliveries', null, 500);
    }
}

function getDelivery() {
    global $pdo;
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        jsonResponse(false, 'Delivery ID is required', null, 400);
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                fd.*,
                ft.fuel_name,
                s.supplier_name,
                u.username as receiver_name
            FROM fuel_deliveries fd
            LEFT JOIN fuel_types ft ON fd.fuel_type_id = ft.id
            LEFT JOIN suppliers s ON fd.supplier_id = s.id
            LEFT JOIN users u ON fd.received_by = u.id
            WHERE fd.id = ?
        ");
        
        $stmt->execute([$id]);
        $delivery = $stmt->fetch();
        
        if (!$delivery) {
            jsonResponse(false, 'Delivery not found', null, 404);
        }
        
        jsonResponse(true, 'Delivery retrieved', $delivery);
    } catch (Exception $e) {
        error_log("Get Delivery Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving delivery', null, 500);
    }
}

function deleteDelivery() {
    global $pdo, $userId;
    
    $id = $_POST['id'] ?? null;
    
    if (!$id) {
        jsonResponse(false, 'Delivery ID is required', null, 400);
    }
    
    try {
        // Get delivery details
        $stmt = $pdo->prepare("SELECT * FROM fuel_deliveries WHERE id = ?");
        $stmt->execute([$id]);
        $delivery = $stmt->fetch();
        
        if (!$delivery) {
            jsonResponse(false, 'Delivery not found', null, 404);
        }
        
        // Reverse fuel stock
        $stmt = $pdo->prepare("
            UPDATE fuel_types 
            SET current_stock = current_stock - ? 
            WHERE id = ?
        ");
        $stmt->execute([$delivery['quantity_delivered'], $delivery['fuel_type_id']]);
        
        // Log reverse movement
        $stmt = $pdo->prepare("
            SELECT current_stock FROM fuel_types WHERE id = ?
        ");
        $stmt->execute([$delivery['fuel_type_id']]);
        $fuelResult = $stmt->fetch();
        
        $stmt = $pdo->prepare("
            INSERT INTO fuel_movements (
                fuel_type_id, movement_type, previous_quantity, movement_quantity,
                new_quantity, reference_number, processed_by, reason
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $delivery['fuel_type_id'], 'adjustment', $fuelResult['current_stock'] + $delivery['quantity_delivered'], 
            -$delivery['quantity_delivered'], $fuelResult['current_stock'], 'DEL-REV-' . $delivery['delivery_number'], $userId, 'Delivery reversal'
        ]);
        
        // Delete delivery
        $stmt = $pdo->prepare("DELETE FROM fuel_deliveries WHERE id = ?");
        $stmt->execute([$id]);
        
        // Log activity
        logFuelActivity(
            'fuel_delivery_deleted',
            'Fuel Management',
            "Deleted fuel delivery: {$delivery['delivery_number']}"
        );
        
        jsonResponse(true, 'Delivery deleted successfully');
    } catch (Exception $e) {
        error_log("Delete Delivery Error: " . $e->getMessage());
        jsonResponse(false, 'Error deleting delivery', null, 500);
    }
}

// ============================================
// FUEL INVENTORY FUNCTIONS
// ============================================

function listInventory() {
    global $pdo;
    
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    
    try {
        $where = "WHERE 1=1";
        $params = [];
        
        if ($search) {
            $where .= " AND fuel_name LIKE ?";
            $params[] = "%$search%";
        }
        
        if ($status === 'active') {
            $where .= " AND status = 'active'";
        } elseif ($status === 'inactive') {
            $where .= " AND status = 'inactive'";
        } elseif ($status === 'low') {
            $where .= " AND current_stock <= minimum_stock";
        }
        
        // Get fuel types
        $stmt = $pdo->prepare("
            SELECT * FROM fuel_types 
            $where
            ORDER BY fuel_name ASC
        ");
        
        $stmt->execute($params);
        $fuels = $stmt->fetchAll();
        
        // Calculate summary - ALWAYS exclude inactive fuel types from summary stats
        $summaryWhere = "WHERE status = 'active'";
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_fuel_types,
                COALESCE(SUM(current_stock), 0) as total_quantity,
                COALESCE(SUM(current_stock * current_price), 0) as total_inventory_value,
                COALESCE(SUM(CASE WHEN current_stock <= minimum_stock THEN 1 ELSE 0 END), 0) as low_stock_count
            FROM fuel_types
            $summaryWhere
        ");
        $stmt->execute();
        $summary = $stmt->fetch();
        
        jsonResponse(true, 'Inventory retrieved', [
            'fuels' => $fuels,
            'summary' => [
                'total_fuel_types' => (int)$summary['total_fuel_types'],
                'total_quantity' => (float)$summary['total_quantity'],
                'total_inventory_value' => (float)$summary['total_inventory_value'],
                'low_stock_count' => (int)$summary['low_stock_count']
            ]
        ]);
    } catch (Exception $e) {
        error_log("List Inventory Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving inventory', null, 500);
    }
}

function adjustStock() {
    global $pdo, $userId;
    
    $fuelTypeId = $_POST['fuel_type_id'] ?? null;
    $adjustmentType = $_POST['adjustment_type'] ?? 'add';
    $quantity = $_POST['quantity'] ?? 0;
    $reason = $_POST['reason'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    // Validation
    if (!$fuelTypeId || $quantity <= 0) {
        jsonResponse(false, 'Missing or invalid required fields', null, 400);
    }
    
    try {
        // Get current stock
        $stmt = $pdo->prepare("SELECT current_stock FROM fuel_types WHERE id = ?");
        $stmt->execute([$fuelTypeId]);
        $result = $stmt->fetch();
        
        if (!$result) {
            jsonResponse(false, 'Fuel type not found', null, 404);
        }
        
        $previousStock = $result['current_stock'];
        $movementQuantity = $adjustmentType === 'add' ? $quantity : -$quantity;
        $newStock = $previousStock + $movementQuantity;
        
        // Prevent negative stock
        if ($newStock < 0) {
            jsonResponse(false, 'Adjustment would result in negative stock', null, 400);
        }
        
        // Update fuel stock
        $stmt = $pdo->prepare("
            UPDATE fuel_types 
            SET current_stock = ? 
            WHERE id = ?
        ");
        $stmt->execute([$newStock, $fuelTypeId]);
        
        // Log movement
        $stmt = $pdo->prepare("
            INSERT INTO fuel_movements (
                fuel_type_id, movement_type, previous_quantity, movement_quantity,
                new_quantity, processed_by, reason
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $fuelTypeId, 'adjustment', $previousStock, $movementQuantity,
            $newStock, $userId, $reason . ($notes ? ": $notes" : '')
        ]);
        
        // Log activity
        logFuelActivity(
            'fuel_stock_adjusted',
            'Fuel Management',
            "Adjusted fuel stock: $adjustmentType $quantity liters - Reason: $reason"
        );
        
        jsonResponse(true, 'Stock adjusted successfully', ['new_stock' => $newStock]);
    } catch (Exception $e) {
        error_log("Adjust Stock Error: " . $e->getMessage());
        jsonResponse(false, 'Error adjusting stock', null, 500);
    }
}

function updatePrice() {
    global $pdo, $userId;
    
    $fuelTypeId = $_POST['fuel_type_id'] ?? null;
    $newPrice = $_POST['new_price'] ?? 0;
    $effectiveDate = $_POST['effective_date'] ?? date('Y-m-d');
    
    // Validation
    if (!$fuelTypeId || $newPrice < 0) {
        jsonResponse(false, 'Missing or invalid required fields', null, 400);
    }
    
    try {
        // Get current price
        $stmt = $pdo->prepare("SELECT current_price FROM fuel_types WHERE id = ?");
        $stmt->execute([$fuelTypeId]);
        $result = $stmt->fetch();
        
        if (!$result) {
            jsonResponse(false, 'Fuel type not found', null, 404);
        }
        
        $oldPrice = $result['current_price'];
        
        // Update price
        $stmt = $pdo->prepare("
            UPDATE fuel_types 
            SET current_price = ? 
            WHERE id = ?
        ");
        $stmt->execute([$newPrice, $fuelTypeId]);
        
        // Log price history
        $stmt = $pdo->prepare("
            INSERT INTO fuel_price_history (
                fuel_type_id, old_price, new_price, effective_date, changed_by
            ) VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $fuelTypeId, $oldPrice, $newPrice, $effectiveDate, $userId
        ]);
        
        // Log activity
        $difference = $newPrice - $oldPrice;
        logFuelActivity(
            'fuel_price_updated',
            'Fuel Management',
            "Updated fuel price: ₱$oldPrice → ₱$newPrice (Change: ₱$difference)"
        );
        
        jsonResponse(true, 'Price updated successfully', [
            'old_price' => $oldPrice,
            'new_price' => $newPrice,
            'difference' => $difference
        ]);
    } catch (Exception $e) {
        error_log("Update Price Error: " . $e->getMessage());
        jsonResponse(false, 'Error updating price', null, 500);
    }
}

// ============================================
// FUEL MOVEMENTS FUNCTIONS
// ============================================

function listMovements() {
    global $pdo;
    
    $limit = $_GET['limit'] ?? 20;
    $fuelType = $_GET['fuel_type'] ?? '';
    
    try {
        $where = "WHERE 1=1";
        $params = [];
        
        if ($fuelType) {
            $where .= " AND fm.fuel_type_id = ?";
            $params[] = $fuelType;
        }
        
        $stmt = $pdo->prepare("
            SELECT 
                fm.*,
                ft.fuel_name,
                u.username as user_name
            FROM fuel_movements fm
            LEFT JOIN fuel_types ft ON fm.fuel_type_id = ft.id
            LEFT JOIN users u ON fm.processed_by = u.id
            $where
            ORDER BY fm.created_at DESC
            LIMIT ?
        ");
        
        $stmt->execute(array_merge($params, [$limit]));
        $movements = $stmt->fetchAll();
        
        jsonResponse(true, 'Movements retrieved', ['movements' => $movements]);
    } catch (Exception $e) {
        error_log("List Movements Error: " . $e->getMessage());
        jsonResponse(false, 'Error retrieving movements', null, 500);
    }
}

// ============================================
// FUEL TYPE MANAGEMENT FUNCTIONS
// ============================================

function addFuelType() {
    global $pdo, $userId;
    
    error_log("addFuelType called");
    
    $fuelName = $_POST['fuel_name'] ?? null;
    $minimumStock = $_POST['minimum_stock'] ?? 0;
    $currentPrice = $_POST['current_price'] ?? 0;
    $initialStock = $_POST['initial_stock'] ?? 0;
    $status = $_POST['status'] ?? 'active';
    
    error_log("Received data: fuel_name=$fuelName, min_stock=$minimumStock, price=$currentPrice, initial=$initialStock, status=$status");
    
    // Validation
    if (!$fuelName || $minimumStock < 0 || $currentPrice < 0) {
        error_log("Validation failed: Missing or invalid fields");
        jsonResponse(false, 'Missing or invalid required fields', null, 400);
    }
    
    try {
        // Check if fuel type already exists
        $stmt = $pdo->prepare("SELECT id FROM fuel_types WHERE fuel_name = ?");
        $stmt->execute([$fuelName]);
        if ($stmt->fetch()) {
            error_log("Fuel type already exists: $fuelName");
            jsonResponse(false, 'Fuel type already exists', null, 400);
        }
        
        // Insert fuel type
        $stmt = $pdo->prepare("
            INSERT INTO fuel_types (
                fuel_name, minimum_stock, current_stock, current_price, status
            ) VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $fuelName, $minimumStock, $initialStock, $currentPrice, $status
        ]);
        
        $fuelTypeId = $pdo->lastInsertId();
        error_log("Fuel type added with ID: $fuelTypeId");
        
        // Log initial movement if initial stock > 0
        if ($initialStock > 0) {
            $stmt = $pdo->prepare("
                INSERT INTO fuel_movements (
                    fuel_type_id, movement_type, previous_quantity, movement_quantity,
                    new_quantity, processed_by, reason
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $fuelTypeId, 'delivery', 0, $initialStock,
                $initialStock, $userId, 'Initial stock setup'
            ]);
            error_log("Initial fuel movement logged");
        }
        
        // Log activity
        logFuelActivity(
            'fuel_type_added',
            'Fuel Management',
            "Added new fuel type: $fuelName - Min Stock: $minimumStock L, Price: ₱$currentPrice"
        );
        
        jsonResponse(true, 'Fuel type added successfully', ['id' => $fuelTypeId]);
    } catch (Exception $e) {
        error_log("Add Fuel Type Error: " . $e->getMessage());
        jsonResponse(false, 'Error adding fuel type: ' . $e->getMessage(), null, 500);
    }
}

function updateFuelType() {
    global $pdo, $userId;
    
    error_log("updateFuelType called");
    
    $fuelTypeId = $_POST['fuel_type_id'] ?? null;
    $fuelName = $_POST['fuel_name'] ?? null;
    $minimumStock = $_POST['minimum_stock'] ?? 0;
    $currentPrice = $_POST['current_price'] ?? 0;
    $status = $_POST['status'] ?? 'active';
    
    error_log("Received data: ID=$fuelTypeId, fuel_name=$fuelName, min_stock=$minimumStock, price=$currentPrice, status=$status");
    
    // Validation
    if (!$fuelTypeId || !$fuelName || $minimumStock < 0 || $currentPrice < 0) {
        error_log("Validation failed");
        jsonResponse(false, 'Missing or invalid required fields', null, 400);
    }
    
    try {
        // Get current fuel type
        $stmt = $pdo->prepare("SELECT * FROM fuel_types WHERE id = ?");
        $stmt->execute([$fuelTypeId]);
        $fuel = $stmt->fetch();
        
        if (!$fuel) {
            error_log("Fuel type not found: ID=$fuelTypeId");
            jsonResponse(false, 'Fuel type not found', null, 404);
        }
        
        error_log("Current fuel: " . json_encode($fuel));
        
        // Check if name is changed and new name already exists
        if ($fuelName !== $fuel['fuel_name']) {
            $stmt = $pdo->prepare("SELECT id FROM fuel_types WHERE fuel_name = ? AND id != ?");
            $stmt->execute([$fuelName, $fuelTypeId]);
            if ($stmt->fetch()) {
                error_log("Fuel type name already exists: $fuelName");
                jsonResponse(false, 'Fuel type name already exists', null, 400);
            }
        }
        
        // Update fuel type
        $stmt = $pdo->prepare("
            UPDATE fuel_types 
            SET fuel_name = ?, minimum_stock = ?, current_price = ?, status = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $fuelName, $minimumStock, $currentPrice, $status, $fuelTypeId
        ]);
        
        error_log("Fuel type updated successfully");
        
        // Log activity
        $changes = [];
        if ($fuel['fuel_name'] !== $fuelName) $changes[] = "Name: {$fuel['fuel_name']} → $fuelName";
        if ($fuel['minimum_stock'] != $minimumStock) $changes[] = "Min Stock: {$fuel['minimum_stock']} → $minimumStock L";
        if ($fuel['current_price'] != $currentPrice) $changes[] = "Price: ₱{$fuel['current_price']} → ₱$currentPrice";
        if ($fuel['status'] !== $status) $changes[] = "Status: {$fuel['status']} → $status";
        
        if (!empty($changes)) {
            logFuelActivity(
                'fuel_type_updated',
                'Fuel Management',
                "Updated fuel type: " . implode(', ', $changes)
            );
        }
        
        jsonResponse(true, 'Fuel type updated successfully');
    } catch (Exception $e) {
        error_log("Update Fuel Type Error: " . $e->getMessage());
        jsonResponse(false, 'Error updating fuel type: ' . $e->getMessage(), null, 500);
    }
}

function deleteFuelType() {
    global $pdo, $userId;
    
    $fuelTypeId = $_POST['fuel_type_id'] ?? null;
    
    if (!$fuelTypeId) {
        jsonResponse(false, 'Fuel type ID is required', null, 400);
    }
    
    try {
        // Get fuel type details
        $stmt = $pdo->prepare("SELECT * FROM fuel_types WHERE id = ?");
        $stmt->execute([$fuelTypeId]);
        $fuel = $stmt->fetch();
        
        if (!$fuel) {
            jsonResponse(false, 'Fuel type not found', null, 404);
        }
        
        // Instead of hard delete, deactivate the fuel type
        // This preserves historical data while preventing new transactions
        $stmt = $pdo->prepare("
            UPDATE fuel_types 
            SET status = 'inactive'
            WHERE id = ?
        ");
        $stmt->execute([$fuelTypeId]);
        
        // Log activity
        logFuelActivity(
            'fuel_type_deleted',
            'Fuel Management',
            "Deactivated fuel type: {$fuel['fuel_name']}"
        );
        
        jsonResponse(true, 'Fuel type deactivated successfully');
    } catch (Exception $e) {
        error_log("Delete Fuel Type Error: " . $e->getMessage());
        jsonResponse(false, 'Error deleting fuel type: ' . $e->getMessage(), null, 500);
    }
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function logFuelActivity($action, $module, $description) {
    global $pdo, $userId;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, module, description, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $userId,
            $action,
            $module,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (Exception $e) {
        error_log("Activity Log Error: " . $e->getMessage());
    }
}
