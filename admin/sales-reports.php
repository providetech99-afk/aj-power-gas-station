<?php
$pageTitle = "Sales Report";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Ensure only admin can access
requireAdminRole();

// Get date range from query params or use current month
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-t');
$reportType = $_GET['report_type'] ?? 'summary';

try {
    // Sales Summary Report
    if ($reportType === 'summary') {
        $stmt = $pdo->prepare("
            SELECT 
                DATE(transaction_date) as date,
                COUNT(*) as transaction_count,
                COALESCE(SUM(subtotal), 0) as subtotal,
                COALESCE(SUM(discount_amount + voucher_discount), 0) as total_discount,
                COALESCE(SUM(tax_amount), 0) as tax,
                COALESCE(SUM(total_amount), 0) as total_sales,
                COALESCE(SUM(CASE WHEN has_fuel = 1 THEN total_amount ELSE 0 END), 0) as fuel_sales,
                COALESCE(SUM(CASE WHEN has_fuel = 0 THEN total_amount ELSE 0 END), 0) as store_sales
            FROM sales 
            WHERE DATE(transaction_date) BETWEEN ? AND ?
            AND status = 'completed'
            GROUP BY DATE(transaction_date)
            ORDER BY date ASC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
    }
    
    // Top Products Report
    elseif ($reportType === 'top-products') {
        $stmt = $pdo->prepare("
            SELECT 
                p.product_code,
                p.product_name,
                pc.category_name,
                SUM(si.quantity) as total_quantity,
                SUM(si.subtotal) as total_sales,
                COALESCE(SUM(si.quantity * p.cost_price), 0) as cost_of_goods,
                COALESCE(SUM(si.subtotal) - SUM(si.quantity * p.cost_price), 0) as profit
            FROM sale_items si
            JOIN sales s ON si.sale_id = s.id
            LEFT JOIN products p ON si.product_id = p.id
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            WHERE si.item_type = 'product'
            AND DATE(s.transaction_date) BETWEEN ? AND ?
            AND s.status = 'completed'
            GROUP BY si.product_id, p.id, p.product_code, p.product_name, pc.category_name
            ORDER BY total_sales DESC
            LIMIT 50
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
    }
    
    // Top Fuel Report
    elseif ($reportType === 'top-fuel') {
        $stmt = $pdo->prepare("
            SELECT 
                ft.fuel_name,
                SUM(si.quantity) as total_liters,
                SUM(si.subtotal) as total_sales,
                COALESCE(SUM(si.quantity * si.cost_price), 0) as cost_of_goods,
                COALESCE(SUM(si.subtotal) - SUM(si.quantity * si.cost_price), 0) as profit,
                COUNT(DISTINCT s.id) as transaction_count
            FROM sale_items si
            JOIN sales s ON si.sale_id = s.id
            JOIN fuel_types ft ON si.fuel_type_id = ft.id
            WHERE si.item_type = 'fuel'
            AND DATE(s.transaction_date) BETWEEN ? AND ?
            AND s.status = 'completed'
            GROUP BY si.fuel_type_id, ft.fuel_name
            ORDER BY total_sales DESC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
    }
    
    // Category Performance Report
    elseif ($reportType === 'category-performance') {
        $stmt = $pdo->prepare("
            SELECT 
                pc.category_name,
                COUNT(DISTINCT si.id) as item_count,
                SUM(si.quantity) as total_quantity,
                SUM(si.subtotal) as total_sales,
                COALESCE(SUM(si.quantity * p.cost_price), 0) as cost_of_goods,
                COALESCE(SUM(si.subtotal) - SUM(si.quantity * p.cost_price), 0) as profit
            FROM sale_items si
            JOIN sales s ON si.sale_id = s.id
            LEFT JOIN products p ON si.product_id = p.id
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            WHERE si.item_type = 'product'
            AND DATE(s.transaction_date) BETWEEN ? AND ?
            AND s.status = 'completed'
            AND pc.category_name IS NOT NULL
            GROUP BY p.category_id, pc.category_name
            ORDER BY total_sales DESC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
    }
    
    // Cashier Performance Report
    elseif ($reportType === 'cashier-performance') {
        $stmt = $pdo->prepare("
            SELECT 
                u.full_name as cashier_name,
                COUNT(*) as transaction_count,
                COALESCE(SUM(s.subtotal), 0) as subtotal,
                COALESCE(SUM(s.discount_amount + s.voucher_discount), 0) as discount,
                COALESCE(SUM(s.total_amount), 0) as total_sales,
                COALESCE(AVG(s.total_amount), 0) as avg_transaction,
                COALESCE(SUM(CASE WHEN s.payment_method = 'Cash' THEN s.total_amount ELSE 0 END), 0) as cash_sales,
                COALESCE(SUM(CASE WHEN s.payment_method IN ('GCash', 'Maya') THEN s.total_amount ELSE 0 END), 0) as digital_sales,
                COALESCE(SUM(s.loyalty_points_earned), 0) as points_earned
            FROM sales s
            JOIN users u ON s.cashier_id = u.id
            WHERE DATE(s.transaction_date) BETWEEN ? AND ?
            AND s.status = 'completed'
            GROUP BY s.cashier_id, u.full_name
            ORDER BY total_sales DESC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
    }
    
    // Payment Method Report
    elseif ($reportType === 'payment-method') {
        $stmt = $pdo->prepare("
            SELECT 
                payment_method,
                COUNT(*) as transaction_count,
                COALESCE(SUM(total_amount), 0) as total_amount,
                COALESCE(AVG(total_amount), 0) as avg_amount,
                COALESCE(MIN(total_amount), 0) as min_amount,
                COALESCE(MAX(total_amount), 0) as max_amount
            FROM sales
            WHERE DATE(transaction_date) BETWEEN ? AND ?
            AND status = 'completed'
            GROUP BY payment_method
            ORDER BY total_amount DESC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
    }
    
    // Hourly Sales Report
    elseif ($reportType === 'hourly-sales') {
        $stmt = $pdo->prepare("
            SELECT 
                HOUR(transaction_time) as hour,
                CONCAT(LPAD(HOUR(transaction_time), 2, '0'), ':00 - ', LPAD(HOUR(transaction_time), 2, '0'), ':59') as time_slot,
                COUNT(*) as transaction_count,
                COALESCE(SUM(total_amount), 0) as total_sales,
                COALESCE(AVG(total_amount), 0) as avg_transaction
            FROM sales
            WHERE DATE(transaction_date) BETWEEN ? AND ?
            AND status = 'completed'
            GROUP BY HOUR(transaction_time)
            ORDER BY hour ASC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $reportData = $stmt->fetchAll();
    }
    
    // Get overall summary for all report types
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            COALESCE(SUM(subtotal), 0) as subtotal,
            COALESCE(SUM(discount_amount + voucher_discount), 0) as total_discount,
            COALESCE(SUM(tax_amount), 0) as total_tax,
            COALESCE(SUM(total_amount), 0) as total_sales,
            COALESCE(SUM(CASE WHEN has_fuel = 1 THEN total_amount ELSE 0 END), 0) as fuel_sales,
            COALESCE(SUM(CASE WHEN has_fuel = 0 THEN total_amount ELSE 0 END), 0) as store_sales,
            COALESCE(SUM(loyalty_points_earned), 0) as total_points_earned,
            COALESCE(COUNT(DISTINCT customer_id), 0) as unique_customers
        FROM sales 
        WHERE DATE(transaction_date) BETWEEN ? AND ?
        AND status = 'completed'
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $summary = $stmt->fetch();
    
} catch (PDOException $e) {
    error_log("Sales Reports Error: " . $e->getMessage());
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
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Sales Report</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Detailed sales analytics and insights</p>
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
                        <option value="summary" <?php echo $reportType === 'summary' ? 'selected' : ''; ?>>Daily Summary</option>
                        <option value="top-products" <?php echo $reportType === 'top-products' ? 'selected' : ''; ?>>Top Products</option>
                        <option value="top-fuel" <?php echo $reportType === 'top-fuel' ? 'selected' : ''; ?>>Fuel Performance</option>
                        <option value="category-performance" <?php echo $reportType === 'category-performance' ? 'selected' : ''; ?>>Category Performance</option>
                        <option value="cashier-performance" <?php echo $reportType === 'cashier-performance' ? 'selected' : ''; ?>>Cashier Performance</option>
                        <option value="payment-method" <?php echo $reportType === 'payment-method' ? 'selected' : ''; ?>>Payment Methods</option>
                        <option value="hourly-sales" <?php echo $reportType === 'hourly-sales' ? 'selected' : ''; ?>>Hourly Sales</option>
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
        <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-6">
            <div class="bg-gradient-to-br from-blue-600 to-blue-700 text-white rounded-lg shadow-lg p-6">
                <p class="text-sm text-blue-100">Total Sales</p>
                <h3 class="text-3xl font-bold mt-2"><?php echo formatCurrency($summary['total_sales']); ?></h3>
                <p class="text-sm text-blue-100 mt-1"><?php echo number_format($summary['total_transactions']); ?> transactions</p>
            </div>
            
            <div class="bg-gradient-to-br from-green-600 to-green-700 text-white rounded-lg shadow-lg p-6">
                <p class="text-sm text-green-100">Subtotal</p>
                <h3 class="text-3xl font-bold mt-2"><?php echo formatCurrency($summary['subtotal']); ?></h3>
                <p class="text-sm text-green-100 mt-1">Before discounts & tax</p>
            </div>
            
            <div class="bg-gradient-to-br from-orange-600 to-orange-700 text-white rounded-lg shadow-lg p-6">
                <p class="text-sm text-orange-100">Discounts</p>
                <h3 class="text-3xl font-bold mt-2"><?php echo formatCurrency($summary['total_discount']); ?></h3>
                <p class="text-sm text-orange-100 mt-1">Total discount applied</p>
            </div>
            
            <div class="bg-gradient-to-br from-purple-600 to-purple-700 text-white rounded-lg shadow-lg p-6">
                <p class="text-sm text-purple-100">Fuel Sales</p>
                <h3 class="text-3xl font-bold mt-2"><?php echo formatCurrency($summary['fuel_sales']); ?></h3>
                <p class="text-sm text-purple-100 mt-1">
                    <?php 
                    $fuelPercentage = $summary['total_sales'] > 0 ? ($summary['fuel_sales'] / $summary['total_sales']) * 100 : 0;
                    echo number_format($fuelPercentage, 1) . '%';
                    ?>
                </p>
            </div>
            
            <div class="bg-gradient-to-br from-pink-600 to-pink-700 text-white rounded-lg shadow-lg p-6">
                <p class="text-sm text-pink-100">Store Sales</p>
                <h3 class="text-3xl font-bold mt-2"><?php echo formatCurrency($summary['store_sales']); ?></h3>
                <p class="text-sm text-pink-100 mt-1">
                    <?php 
                    $storePercentage = $summary['total_sales'] > 0 ? ($summary['store_sales'] / $summary['total_sales']) * 100 : 0;
                    echo number_format($storePercentage, 1) . '%';
                    ?>
                </p>
            </div>
        </div>
        
        <!-- Report Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                <?php 
                $reportTitles = [
                    'summary' => 'Daily Summary',
                    'top-products' => 'Top Products',
                    'top-fuel' => 'Fuel Performance',
                    'category-performance' => 'Category Performance',
                    'cashier-performance' => 'Cashier Performance',
                    'payment-method' => 'Payment Method Analysis',
                    'hourly-sales' => 'Hourly Sales'
                ];
                echo $reportTitles[$reportType] ?? 'Sales Report';
                ?>
            </h3>
            
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <?php if ($reportType === 'summary'): ?>
                                <th>Date</th>
                                <th>Transactions</th>
                                <th>Subtotal</th>
                                <th>Discount</th>
                                <th>Tax</th>
                                <th>Total Sales</th>
                                <th>Fuel Sales</th>
                                <th>Store Sales</th>
                            <?php elseif ($reportType === 'top-products'): ?>
                                <th>Product Code</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Quantity Sold</th>
                                <th>Total Sales</th>
                                <th>Cost of Goods</th>
                                <th>Profit</th>
                                <th>Profit Margin</th>
                            <?php elseif ($reportType === 'top-fuel'): ?>
                                <th>Fuel Type</th>
                                <th>Liters Sold</th>
                                <th>Total Sales</th>
                                <th>Cost of Goods</th>
                                <th>Profit</th>
                                <th>Profit Margin</th>
                                <th>Transactions</th>
                            <?php elseif ($reportType === 'category-performance'): ?>
                                <th>Category</th>
                                <th>Items Sold</th>
                                <th>Quantity</th>
                                <th>Total Sales</th>
                                <th>Cost of Goods</th>
                                <th>Profit</th>
                                <th>Profit Margin</th>
                            <?php elseif ($reportType === 'cashier-performance'): ?>
                                <th>Cashier Name</th>
                                <th>Transactions</th>
                                <th>Subtotal</th>
                                <th>Discount</th>
                                <th>Total Sales</th>
                                <th>Avg Transaction</th>
                                <th>Cash Sales</th>
                                <th>Digital Sales</th>
                            <?php elseif ($reportType === 'payment-method'): ?>
                                <th>Payment Method</th>
                                <th>Transaction Count</th>
                                <th>Total Amount</th>
                                <th>Average Amount</th>
                                <th>Min Amount</th>
                                <th>Max Amount</th>
                            <?php elseif ($reportType === 'hourly-sales'): ?>
                                <th>Hour</th>
                                <th>Transactions</th>
                                <th>Total Sales</th>
                                <th>Average Transaction</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reportData)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-8 text-gray-500">No data available</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($reportData as $row): ?>
                            <tr>
                                <?php if ($reportType === 'summary'): ?>
                                    <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                                    <td><?php echo number_format($row['transaction_count']); ?></td>
                                    <td><?php echo formatCurrency($row['subtotal']); ?></td>
                                    <td><?php echo formatCurrency($row['total_discount']); ?></td>
                                    <td><?php echo formatCurrency($row['tax']); ?></td>
                                    <td class="font-semibold"><?php echo formatCurrency($row['total_sales']); ?></td>
                                    <td><?php echo formatCurrency($row['fuel_sales']); ?></td>
                                    <td><?php echo formatCurrency($row['store_sales']); ?></td>
                                <?php elseif ($reportType === 'top-products'): ?>
                                    <td><?php echo $row['product_code']; ?></td>
                                    <td><?php echo $row['product_name']; ?></td>
                                    <td><?php echo $row['category_name'] ?? '-'; ?></td>
                                    <td><?php echo formatNumber($row['total_quantity'], 2); ?></td>
                                    <td><?php echo formatCurrency($row['total_sales']); ?></td>
                                    <td><?php echo formatCurrency($row['cost_of_goods']); ?></td>
                                    <td class="font-semibold text-green-600"><?php echo formatCurrency($row['profit']); ?></td>
                                    <td>
                                        <?php 
                                        $margin = $row['total_sales'] > 0 ? ($row['profit'] / $row['total_sales']) * 100 : 0;
                                        echo number_format($margin, 1) . '%';
                                        ?>
                                    </td>
                                <?php elseif ($reportType === 'top-fuel'): ?>
                                    <td><?php echo $row['fuel_name']; ?></td>
                                    <td><?php echo formatNumber($row['total_liters'], 2); ?> L</td>
                                    <td><?php echo formatCurrency($row['total_sales']); ?></td>
                                    <td><?php echo formatCurrency($row['cost_of_goods']); ?></td>
                                    <td class="font-semibold text-green-600"><?php echo formatCurrency($row['profit']); ?></td>
                                    <td>
                                        <?php 
                                        $margin = $row['total_sales'] > 0 ? ($row['profit'] / $row['total_sales']) * 100 : 0;
                                        echo number_format($margin, 1) . '%';
                                        ?>
                                    </td>
                                    <td><?php echo number_format($row['transaction_count']); ?></td>
                                <?php elseif ($reportType === 'category-performance'): ?>
                                    <td><?php echo $row['category_name']; ?></td>
                                    <td><?php echo number_format($row['item_count']); ?></td>
                                    <td><?php echo formatNumber($row['total_quantity'], 2); ?></td>
                                    <td><?php echo formatCurrency($row['total_sales']); ?></td>
                                    <td><?php echo formatCurrency($row['cost_of_goods']); ?></td>
                                    <td class="font-semibold text-green-600"><?php echo formatCurrency($row['profit']); ?></td>
                                    <td>
                                        <?php 
                                        $margin = $row['total_sales'] > 0 ? ($row['profit'] / $row['total_sales']) * 100 : 0;
                                        echo number_format($margin, 1) . '%';
                                        ?>
                                    </td>
                                <?php elseif ($reportType === 'cashier-performance'): ?>
                                    <td><?php echo $row['cashier_name']; ?></td>
                                    <td><?php echo number_format($row['transaction_count']); ?></td>
                                    <td><?php echo formatCurrency($row['subtotal']); ?></td>
                                    <td><?php echo formatCurrency($row['discount']); ?></td>
                                    <td class="font-semibold"><?php echo formatCurrency($row['total_sales']); ?></td>
                                    <td><?php echo formatCurrency($row['avg_transaction']); ?></td>
                                    <td><?php echo formatCurrency($row['cash_sales']); ?></td>
                                    <td><?php echo formatCurrency($row['digital_sales']); ?></td>
                                <?php elseif ($reportType === 'payment-method'): ?>
                                    <td><?php echo $row['payment_method']; ?></td>
                                    <td><?php echo number_format($row['transaction_count']); ?></td>
                                    <td><?php echo formatCurrency($row['total_amount']); ?></td>
                                    <td><?php echo formatCurrency($row['avg_amount']); ?></td>
                                    <td><?php echo formatCurrency($row['min_amount']); ?></td>
                                    <td><?php echo formatCurrency($row['max_amount']); ?></td>
                                <?php elseif ($reportType === 'hourly-sales'): ?>
                                    <td><?php echo $row['time_slot']; ?></td>
                                    <td><?php echo number_format($row['transaction_count']); ?></td>
                                    <td><?php echo formatCurrency($row['total_sales']); ?></td>
                                    <td><?php echo formatCurrency($row['avg_transaction']); ?></td>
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
        link.download = 'sales_report_<?php echo date('Y-m-d'); ?>.csv';
        link.click();
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
