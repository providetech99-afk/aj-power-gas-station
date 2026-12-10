<?php
$pageTitle = "Inventory Report";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Ensure only admin can access
requireAdminRole();

// Get date range from query params or use current month
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-t');
$reportType = $_GET['report_type'] ?? 'stock-status';
$categoryFilter = $_GET['category_id'] ?? '';

try {
    // Current Stock Status
    if ($reportType === 'stock-status') {
        $query = "
            SELECT 
                p.id,
                p.product_code,
                p.product_name,
                pc.category_name,
                p.unit_of_measurement,
                p.current_stock,
                p.minimum_stock,
                p.maximum_stock,
                p.cost_price,
                p.selling_price,
                (p.current_stock * p.cost_price) as inventory_value,
                CASE 
                    WHEN p.current_stock = 0 THEN 'out_of_stock'
                    WHEN p.current_stock <= p.minimum_stock THEN 'low_stock'
                    WHEN p.current_stock >= p.maximum_stock THEN 'overstocked'
                    ELSE 'normal'
                END as stock_status,
                p.supplier_id,
                s.supplier_name
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.status = 'active'
        ";
        
        if ($categoryFilter) {
            $query .= " AND p.category_id = " . intval($categoryFilter);
        }
        
        $query .= " ORDER BY p.product_code";
        
        $stmt = $pdo->query($query);
        $reportData = $stmt->fetchAll();
    }
    
    // Inventory Movement Report
    elseif ($reportType === 'movements') {
        $stmt = $pdo->prepare("
            SELECT 
                im.id,
                p.product_code,
                p.product_name,
                im.movement_type,
                im.previous_quantity,
                im.movement_quantity,
                im.new_quantity,
                im.reason,
                u.full_name as processed_by,
                im.created_at
            FROM inventory_movements im
            JOIN products p ON im.product_id = p.id
            LEFT JOIN users u ON im.processed_by = u.id
            WHERE DATE(im.created_at) BETWEEN ? AND ?
            ORDER BY im.created_at DESC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
    }
    
    // Category Inventory Summary
    elseif ($reportType === 'category-summary') {
        $stmt = $pdo->prepare("
            SELECT 
                pc.category_name,
                COUNT(p.id) as total_products,
                COALESCE(SUM(p.current_stock), 0) as total_stock,
                COALESCE(SUM(p.current_stock * p.cost_price), 0) as inventory_value,
                COALESCE(SUM(CASE WHEN p.current_stock <= p.minimum_stock THEN 1 ELSE 0 END), 0) as low_stock_items,
                COALESCE(SUM(CASE WHEN p.current_stock = 0 THEN 1 ELSE 0 END), 0) as out_of_stock_items,
                COALESCE(MIN(p.cost_price), 0) as min_cost,
                COALESCE(MAX(p.cost_price), 0) as max_cost
            FROM product_categories pc
            LEFT JOIN products p ON pc.id = p.category_id AND p.status = 'active'
            WHERE pc.status = 'active'
            GROUP BY pc.id, pc.category_name
            ORDER BY inventory_value DESC
        ");
        $stmt->execute([]);
        $reportData = $stmt->fetchAll();
    }
    
    // Supplier Performance
    elseif ($reportType === 'supplier-performance') {
        $stmt = $pdo->prepare("
            SELECT 
                s.supplier_code,
                s.supplier_name,
                s.contact_person,
                s.contact_number,
                COUNT(DISTINCT p.id) as total_products,
                COALESCE(SUM(p.current_stock), 0) as total_stock_supplied,
                COALESCE(SUM(p.current_stock * p.cost_price), 0) as inventory_value,
                COALESCE(SUM(im.movement_quantity), 0) as total_stock_in,
                COUNT(DISTINCT im.id) as total_movements
            FROM suppliers s
            LEFT JOIN products p ON s.id = p.supplier_id AND p.status = 'active'
            LEFT JOIN inventory_movements im ON p.id = im.product_id AND im.movement_type = 'stock_in' AND DATE(im.created_at) BETWEEN ? AND ?
            WHERE s.status = 'active'
            GROUP BY s.id, s.supplier_code, s.supplier_name, s.contact_person, s.contact_number
            ORDER BY inventory_value DESC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
    }
    
    // Low Stock Alert Report
    elseif ($reportType === 'low-stock-alert') {
        $stmt = $pdo->prepare("
            SELECT 
                p.product_code,
                p.product_name,
                pc.category_name,
                p.current_stock,
                p.minimum_stock,
                (p.minimum_stock - p.current_stock) as shortage,
                p.unit_of_measurement,
                p.supplier_id,
                s.supplier_name,
                s.contact_number,
                (p.minimum_stock - p.current_stock) * p.cost_price as reorder_value
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.status = 'active'
            AND (p.current_stock <= p.minimum_stock OR p.current_stock = 0)
            ORDER BY reorder_value DESC, p.current_stock ASC
        ");
        $stmt->execute([]);
        $reportData = $stmt->fetchAll();
    }
    
    // Cost Analysis Report
    elseif ($reportType === 'cost-analysis') {
        $stmt = $pdo->prepare("
            SELECT 
                p.product_code,
                p.product_name,
                pc.category_name,
                p.cost_price,
                p.selling_price,
                (p.selling_price - p.cost_price) as profit_per_unit,
                CASE 
                    WHEN p.cost_price > 0 THEN ((p.selling_price - p.cost_price) / p.cost_price * 100)
                    ELSE 0
                END as profit_margin_percent,
                p.current_stock,
                (p.current_stock * p.cost_price) as total_cost_value,
                (p.current_stock * p.selling_price) as total_retail_value,
                (p.current_stock * (p.selling_price - p.cost_price)) as total_potential_profit
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            WHERE p.status = 'active'
            AND p.current_stock > 0
        ");
        if ($categoryFilter) {
            $stmt = $pdo->prepare($query . " AND p.category_id = ?");
            $stmt->execute([$categoryFilter]);
        } else {
            $stmt->execute([]);
        }
        $reportData = $stmt->fetchAll();
    }
    
    // Get overall inventory summary
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT p.id) as total_products,
            COUNT(DISTINCT CASE WHEN p.status = 'active' THEN p.id END) as active_products,
            COUNT(DISTINCT CASE WHEN p.current_stock = 0 THEN p.id END) as out_of_stock_items,
            COUNT(DISTINCT CASE WHEN p.current_stock <= p.minimum_stock AND p.current_stock > 0 THEN p.id END) as low_stock_items,
            COALESCE(SUM(p.current_stock), 0) as total_units,
            COALESCE(SUM(p.current_stock * p.cost_price), 0) as total_cost_value,
            COALESCE(SUM(p.current_stock * p.selling_price), 0) as total_retail_value,
            COALESCE(SUM(p.current_stock * (p.selling_price - p.cost_price)), 0) as total_potential_profit
        FROM products p
        WHERE p.status = 'active'
    ");
    $stmt->execute([]);
    $summary = $stmt->fetch();
    
    // Get categories for filter dropdown
    $stmt = $pdo->query("SELECT id, category_name FROM product_categories WHERE status = 'active' ORDER BY category_name");
    $categories = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Inventory Reports Error: " . $e->getMessage());
    $reportData = [];
}
?>

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="lg:ml-64 min-h-screen bg-gray-100 dark:bg-gray-900">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>
    
    <!-- Page Content -->
    <div class="pt-20 px-6 pb-6">
        <!-- Page Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Inventory Report</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Monitor stock levels, movements, and valuations</p>
        </div>
        
        <!-- Filter Section -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="form-label">From Date</label>
                    <input type="date" name="date_from" value="<?php echo $dateFrom; ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label">To Date</label>
                    <input type="date" name="date_to" value="<?php echo $dateTo; ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label">Report Type</label>
                    <select name="report_type" class="form-input">
                        <option value="stock-status" <?php echo $reportType === 'stock-status' ? 'selected' : ''; ?>>Stock Status</option>
                        <option value="movements" <?php echo $reportType === 'movements' ? 'selected' : ''; ?>>Stock Movements</option>
                        <option value="category-summary" <?php echo $reportType === 'category-summary' ? 'selected' : ''; ?>>Category Summary</option>
                        <option value="supplier-performance" <?php echo $reportType === 'supplier-performance' ? 'selected' : ''; ?>>Supplier Performance</option>
                        <option value="low-stock-alert" <?php echo $reportType === 'low-stock-alert' ? 'selected' : ''; ?>>Low Stock Alert</option>
                        <option value="cost-analysis" <?php echo $reportType === 'cost-analysis' ? 'selected' : ''; ?>>Cost Analysis</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-input">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $categoryFilter == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo $cat['category_name']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 btn-primary">
                        <i data-lucide="filter" class="w-4 h-4 inline mr-2"></i>
                        Filter
                    </button>
                    <button type="button" onclick="printReport()" class="flex-1 btn-secondary">
                        <i data-lucide="printer" class="w-4 h-4 inline mr-2"></i>
                        Print
                    </button>
                </div>
                <div>
                    <button type="button" onclick="exportToCSV()" class="w-full btn-secondary">
                        <i data-lucide="download" class="w-4 h-4 inline mr-2"></i>
                        Export CSV
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-gradient-to-br from-blue-600 to-blue-700 text-white rounded-lg shadow-lg p-6">
                <p class="text-sm text-blue-100">Total Products</p>
                <h3 class="text-3xl font-bold mt-2"><?php echo number_format($summary['total_products']); ?></h3>
                <p class="text-sm text-blue-100 mt-1"><?php echo number_format($summary['active_products']); ?> active</p>
            </div>
            
            <div class="bg-gradient-to-br from-purple-600 to-purple-700 text-white rounded-lg shadow-lg p-6">
                <p class="text-sm text-purple-100">Total Inventory Value</p>
                <h3 class="text-3xl font-bold mt-2"><?php echo formatCurrency($summary['total_cost_value']); ?></h3>
                <p class="text-sm text-purple-100 mt-1"><?php echo number_format($summary['total_units']); ?> units</p>
            </div>
            
            <div class="bg-gradient-to-br from-orange-600 to-orange-700 text-white rounded-lg shadow-lg p-6">
                <p class="text-sm text-orange-100">Out of Stock</p>
                <h3 class="text-3xl font-bold mt-2"><?php echo number_format($summary['out_of_stock_items']); ?></h3>
                <p class="text-sm text-orange-100 mt-1">Items to reorder</p>
            </div>
            
            <div class="bg-gradient-to-br from-red-600 to-red-700 text-white rounded-lg shadow-lg p-6">
                <p class="text-sm text-red-100">Low Stock</p>
                <h3 class="text-3xl font-bold mt-2"><?php echo number_format($summary['low_stock_items']); ?></h3>
                <p class="text-sm text-red-100 mt-1">Below minimum threshold</p>
            </div>
        </div>
        
        <!-- Report Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                <?php 
                $reportTitles = [
                    'stock-status' => 'Current Stock Status',
                    'movements' => 'Inventory Movements',
                    'category-summary' => 'Category Inventory Summary',
                    'supplier-performance' => 'Supplier Performance',
                    'low-stock-alert' => 'Low Stock Alert',
                    'cost-analysis' => 'Cost Analysis'
                ];
                echo $reportTitles[$reportType] ?? 'Inventory Report';
                ?>
            </h3>
            
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <?php if ($reportType === 'stock-status'): ?>
                                <th>Product Code</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Current Stock</th>
                                <th>Min Stock</th>
                                <th>Max Stock</th>
                                <th>Unit</th>
                                <th>Cost Price</th>
                                <th>Inventory Value</th>
                                <th>Status</th>
                                <th>Supplier</th>
                            <?php elseif ($reportType === 'movements'): ?>
                                <th>Date</th>
                                <th>Product Code</th>
                                <th>Product Name</th>
                                <th>Movement Type</th>
                                <th>Previous Qty</th>
                                <th>Movement Qty</th>
                                <th>New Qty</th>
                                <th>Reason</th>
                                <th>Processed By</th>
                            <?php elseif ($reportType === 'category-summary'): ?>
                                <th>Category</th>
                                <th>Total Products</th>
                                <th>Total Stock</th>
                                <th>Inventory Value</th>
                                <th>Low Stock Items</th>
                                <th>Out of Stock</th>
                                <th>Min Cost</th>
                                <th>Max Cost</th>
                            <?php elseif ($reportType === 'supplier-performance'): ?>
                                <th>Supplier Code</th>
                                <th>Supplier Name</th>
                                <th>Contact Person</th>
                                <th>Contact Number</th>
                                <th>Total Products</th>
                                <th>Total Stock</th>
                                <th>Inventory Value</th>
                                <th>Total Stock In</th>
                                <th>Movements</th>
                            <?php elseif ($reportType === 'low-stock-alert'): ?>
                                <th>Product Code</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Current Stock</th>
                                <th>Min Stock</th>
                                <th>Shortage</th>
                                <th>Unit</th>
                                <th>Supplier</th>
                                <th>Contact</th>
                                <th>Reorder Value</th>
                            <?php elseif ($reportType === 'cost-analysis'): ?>
                                <th>Product Code</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Cost Price</th>
                                <th>Selling Price</th>
                                <th>Profit/Unit</th>
                                <th>Profit Margin %</th>
                                <th>Stock</th>
                                <th>Total Cost Value</th>
                                <th>Total Retail Value</th>
                                <th>Potential Profit</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reportData)): ?>
                        <tr>
                            <td colspan="12" class="text-center py-8 text-gray-500">No data available</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($reportData as $row): ?>
                            <tr>
                                <?php if ($reportType === 'stock-status'): ?>
                                    <td><?php echo $row['product_code']; ?></td>
                                    <td><?php echo $row['product_name']; ?></td>
                                    <td><?php echo $row['category_name'] ?? '-'; ?></td>
                                    <td><?php echo formatNumber($row['current_stock'], 2); ?></td>
                                    <td><?php echo formatNumber($row['minimum_stock'], 2); ?></td>
                                    <td><?php echo formatNumber($row['maximum_stock'] ?? 0, 2); ?></td>
                                    <td><?php echo $row['unit_of_measurement']; ?></td>
                                    <td><?php echo formatCurrency($row['cost_price']); ?></td>
                                    <td><?php echo formatCurrency($row['inventory_value']); ?></td>
                                    <td>
                                        <?php
                                        $statusClass = [
                                            'out_of_stock' => 'badge-danger',
                                            'low_stock' => 'badge-warning',
                                            'overstocked' => 'badge-info',
                                            'normal' => 'badge-success'
                                        ];
                                        $statusName = [
                                            'out_of_stock' => 'Out of Stock',
                                            'low_stock' => 'Low Stock',
                                            'overstocked' => 'Overstocked',
                                            'normal' => 'Normal'
                                        ];
                                        $status = $row['stock_status'];
                                        echo '<span class="badge ' . $statusClass[$status] . '">' . $statusName[$status] . '</span>';
                                        ?>
                                    </td>
                                    <td><?php echo $row['supplier_name'] ?? '-'; ?></td>
                                <?php elseif ($reportType === 'movements'): ?>
                                    <td><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></td>
                                    <td><?php echo $row['product_code']; ?></td>
                                    <td><?php echo $row['product_name']; ?></td>
                                    <td><span class="badge badge-info"><?php echo str_replace('_', ' ', ucfirst($row['movement_type'])); ?></span></td>
                                    <td><?php echo formatNumber($row['previous_quantity'], 2); ?></td>
                                    <td><?php echo formatNumber($row['movement_quantity'], 2); ?></td>
                                    <td><?php echo formatNumber($row['new_quantity'], 2); ?></td>
                                    <td><?php echo $row['reason'] ?? '-'; ?></td>
                                    <td><?php echo $row['processed_by'] ?? 'System'; ?></td>
                                <?php elseif ($reportType === 'category-summary'): ?>
                                    <td><?php echo $row['category_name']; ?></td>
                                    <td><?php echo number_format($row['total_products']); ?></td>
                                    <td><?php echo formatNumber($row['total_stock'], 2); ?></td>
                                    <td><?php echo formatCurrency($row['inventory_value']); ?></td>
                                    <td><?php echo number_format($row['low_stock_items']); ?></td>
                                    <td><?php echo number_format($row['out_of_stock_items']); ?></td>
                                    <td><?php echo formatCurrency($row['min_cost']); ?></td>
                                    <td><?php echo formatCurrency($row['max_cost']); ?></td>
                                <?php elseif ($reportType === 'supplier-performance'): ?>
                                    <td><?php echo $row['supplier_code']; ?></td>
                                    <td><?php echo $row['supplier_name']; ?></td>
                                    <td><?php echo $row['contact_person'] ?? '-'; ?></td>
                                    <td><?php echo $row['contact_number'] ?? '-'; ?></td>
                                    <td><?php echo number_format($row['total_products']); ?></td>
                                    <td><?php echo formatNumber($row['total_stock_supplied'], 2); ?></td>
                                    <td><?php echo formatCurrency($row['inventory_value']); ?></td>
                                    <td><?php echo formatNumber($row['total_stock_in'], 2); ?></td>
                                    <td><?php echo number_format($row['total_movements']); ?></td>
                                <?php elseif ($reportType === 'low-stock-alert'): ?>
                                    <td><?php echo $row['product_code']; ?></td>
                                    <td><?php echo $row['product_name']; ?></td>
                                    <td><?php echo $row['category_name'] ?? '-'; ?></td>
                                    <td><span class="text-red-600 font-bold"><?php echo formatNumber($row['current_stock'], 2); ?></span></td>
                                    <td><?php echo formatNumber($row['minimum_stock'], 2); ?></td>
                                    <td><span class="text-orange-600 font-bold"><?php echo formatNumber($row['shortage'], 2); ?></span></td>
                                    <td><?php echo $row['unit_of_measurement']; ?></td>
                                    <td><?php echo $row['supplier_name'] ?? '-'; ?></td>
                                    <td><?php echo $row['contact_number'] ?? '-'; ?></td>
                                    <td><?php echo formatCurrency($row['reorder_value']); ?></td>
                                <?php elseif ($reportType === 'cost-analysis'): ?>
                                    <td><?php echo $row['product_code']; ?></td>
                                    <td><?php echo $row['product_name']; ?></td>
                                    <td><?php echo $row['category_name'] ?? '-'; ?></td>
                                    <td><?php echo formatCurrency($row['cost_price']); ?></td>
                                    <td><?php echo formatCurrency($row['selling_price']); ?></td>
                                    <td class="font-semibold text-green-600"><?php echo formatCurrency($row['profit_per_unit']); ?></td>
                                    <td><?php echo number_format($row['profit_margin_percent'], 1); ?>%</td>
                                    <td><?php echo formatNumber($row['current_stock'], 2); ?></td>
                                    <td><?php echo formatCurrency($row['total_cost_value']); ?></td>
                                    <td><?php echo formatCurrency($row['total_retail_value']); ?></td>
                                    <td class="font-semibold text-green-600"><?php echo formatCurrency($row['total_potential_profit']); ?></td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function printReport() {
        window.print();
    }
    
    function exportToCSV() {
        const table = document.querySelector('.data-table');
        let csv = [];
        let rows = table.querySelectorAll('tr');
        
        for (let i = 0; i < rows.length; i++) {
            let row = [], cols = rows[i].querySelectorAll('td, th');
            
            for (let j = 0; j < cols.length; j++) {
                let text = cols[j].innerText.replace(/"/g, '""');
                row.push('"' + text + '"');
            }
            
            csv.push(row.join(','));
        }
        
        let csvFile = new Blob([csv.join('\n')], {type: 'text/csv'});
        let csvUrl = URL.createObjectURL(csvFile);
        let link = document.createElement('a');
        link.href = csvUrl;
        link.download = 'inventory_report_<?php echo date('Y-m-d'); ?>.csv';
        link.click();
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
