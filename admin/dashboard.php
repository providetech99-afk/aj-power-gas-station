<?php
$pageTitle = "Dashboard";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Ensure only admin can access
requireAdminRole();

// Get dashboard statistics
try {
    // Today's sales
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            COALESCE(SUM(total_amount), 0) as total_sales,
            COALESCE(SUM(CASE WHEN has_fuel = 1 THEN total_amount ELSE 0 END), 0) as fuel_sales,
            COALESCE(SUM(CASE WHEN has_fuel = 0 THEN total_amount ELSE 0 END), 0) as store_sales
        FROM sales 
        WHERE DATE(transaction_date) = CURDATE() 
        AND status = 'completed'
    ");
    $stmt->execute();
    $todayStats = $stmt->fetch();
    
    // Product statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_products,
            COUNT(CASE WHEN current_stock <= minimum_stock THEN 1 END) as low_stock_products,
            COUNT(CASE WHEN current_stock = 0 THEN 1 END) as out_of_stock
        FROM products 
        WHERE status = 'active'
    ");
    $productStats = $stmt->fetch();
    
    // Customer statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_customers,
            COALESCE(SUM(available_points), 0) as total_active_points
        FROM customers 
        WHERE status = 'active'
    ");
    $customerStats = $stmt->fetch();
    
    // Loyalty cards
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM loyalty_cards WHERE status = 'active'");
    $activeLoyaltyCards = $stmt->fetchColumn();
    
    // Active vouchers
    $stmt = $pdo->query("
        SELECT COUNT(*) as count 
        FROM vouchers 
        WHERE status = 'active' 
        AND CURDATE() BETWEEN valid_from AND valid_until
    ");
    $activeVouchers = $stmt->fetchColumn();
    
    // Points earned today
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(points), 0) as points
        FROM loyalty_points_ledger
        WHERE DATE(created_at) = CURDATE()
        AND transaction_type = 'earned'
    ");
    $stmt->execute();
    $pointsEarnedToday = $stmt->fetchColumn();
    
    // Points redeemed today
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(points_deducted), 0) as points
        FROM loyalty_redemptions
        WHERE DATE(redemption_date) = CURDATE()
        AND status = 'completed'
    ");
    $stmt->execute();
    $pointsRedeemedToday = $stmt->fetchColumn();
    
    // Recent transactions
    $stmt = $pdo->prepare("
        SELECT s.*, c.full_name as customer_name, u.full_name as cashier_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        JOIN users u ON s.cashier_id = u.id
        WHERE DATE(s.transaction_date) = CURDATE()
        ORDER BY s.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recentTransactions = $stmt->fetchAll();
    
    // Low stock products
    $stmt = $pdo->query("
        SELECT product_name, current_stock, minimum_stock, unit_of_measurement
        FROM products
        WHERE current_stock <= minimum_stock
        AND status = 'active'
        ORDER BY current_stock ASC
        LIMIT 10
    ");
    $lowStockProducts = $stmt->fetchAll();
    
    // Weekly sales data for chart
    $stmt = $pdo->query("
        SELECT 
            DATE(transaction_date) as date,
            COALESCE(SUM(total_amount), 0) as total
        FROM sales
        WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        AND status = 'completed'
        GROUP BY DATE(transaction_date)
        ORDER BY date ASC
    ");
    $weeklySales = $stmt->fetchAll();
    
    // Best selling products this month
    $stmt = $pdo->query("
        SELECT 
            si.item_name,
            SUM(si.quantity) as total_quantity,
            SUM(si.total_amount) as total_sales
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.id
        WHERE MONTH(s.transaction_date) = MONTH(CURDATE())
        AND YEAR(s.transaction_date) = YEAR(CURDATE())
        AND s.status = 'completed'
        AND si.item_type = 'product'
        GROUP BY si.item_name
        ORDER BY total_quantity DESC
        LIMIT 5
    ");
    $bestSellingProducts = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Dashboard Error: " . $e->getMessage());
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
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Dashboard</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Welcome back, <?php echo $_SESSION['full_name']; ?>!</p>
        </div>
        
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            <!-- Today's Sales -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Today's Sales</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo formatCurrency($todayStats['total_sales'] ?? 0); ?>
                        </h3>
                        <p class="text-xs text-green-600 mt-1">
                            <?php echo number_format($todayStats['total_transactions'] ?? 0); ?> transactions
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="trending-up" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                    </div>
                </div>
            </div>
            
            <!-- Fuel Sales -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Fuel Sales</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo formatCurrency($todayStats['fuel_sales'] ?? 0); ?>
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Today</p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="fuel" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                    </div>
                </div>
            </div>
            
            <!-- Store Sales -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Store Sales</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo formatCurrency($todayStats['store_sales'] ?? 0); ?>
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Today</p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="shopping-bag" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                    </div>
                </div>
            </div>
            
            <!-- Total Products -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Products</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo number_format($productStats['total_products'] ?? 0); ?>
                        </h3>
                        <p class="text-xs text-red-600 mt-1">
                            <?php echo number_format($productStats['low_stock_products'] ?? 0); ?> low stock
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="package" class="w-6 h-6 text-yellow-600 dark:text-yellow-400"></i>
                    </div>
                </div>
            </div>
            
            <!-- Total Customers -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Customers</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo number_format($customerStats['total_customers'] ?? 0); ?>
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Active customers</p>
                    </div>
                    <div class="w-12 h-12 bg-indigo-100 dark:bg-indigo-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="users" class="w-6 h-6 text-indigo-600 dark:text-indigo-400"></i>
                    </div>
                </div>
            </div>
            
            <!-- Active Loyalty Cards -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Loyalty Cards</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo number_format($activeLoyaltyCards ?? 0); ?>
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Active cards</p>
                    </div>
                    <div class="w-12 h-12 bg-pink-100 dark:bg-pink-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="credit-card" class="w-6 h-6 text-pink-600 dark:text-pink-400"></i>
                    </div>
                </div>
            </div>
            
            <!-- Points Earned -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Points Earned</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo number_format($pointsEarnedToday ?? 0, 2); ?>
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Today</p>
                    </div>
                    <div class="w-12 h-12 bg-teal-100 dark:bg-teal-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="star" class="w-6 h-6 text-teal-600 dark:text-teal-400"></i>
                    </div>
                </div>
            </div>
            
            <!-- Active Vouchers -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Active Vouchers</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo number_format($activeVouchers ?? 0); ?>
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Valid vouchers</p>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="ticket" class="w-6 h-6 text-orange-600 dark:text-orange-400"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Weekly Sales Chart -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Weekly Sales Trend</h3>
                <div class="chart-container">
                    <canvas id="weeklySalesChart"></canvas>
                </div>
            </div>
            
            <!-- Best Selling Products Chart -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Top Selling Products (This Month)</h3>
                <div class="chart-container">
                    <canvas id="bestSellingChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Tables Row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Recent Transactions -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Recent Transactions</h3>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th class="text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Transaction</th>
                                <th class="text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Customer</th>
                                <th class="text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentTransactions)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-8 text-gray-500">No transactions today</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($recentTransactions as $txn): ?>
                                <tr class="border-b border-gray-100 dark:border-gray-700">
                                    <td class="py-3 text-sm">
                                        <div class="font-medium text-gray-900 dark:text-white"><?php echo $txn['transaction_number']; ?></div>
                                        <div class="text-xs text-gray-500"><?php echo date('h:i A', strtotime($txn['transaction_time'])); ?></div>
                                    </td>
                                    <td class="py-3 text-sm text-gray-700 dark:text-gray-300">
                                        <?php echo $txn['customer_name'] ?? 'Walk-in'; ?>
                                    </td>
                                    <td class="py-3 text-sm text-right font-semibold text-gray-900 dark:text-white">
                                        <?php echo formatCurrency($txn['total_amount']); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Low Stock Alerts -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Low Stock Alerts</h3>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th class="text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Product</th>
                                <th class="text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Stock</th>
                                <th class="text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Min</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lowStockProducts)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-8 text-gray-500">All products are well stocked</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($lowStockProducts as $product): ?>
                                <tr class="border-b border-gray-100 dark:border-gray-700">
                                    <td class="py-3 text-sm text-gray-900 dark:text-white"><?php echo $product['product_name']; ?></td>
                                    <td class="py-3 text-sm text-right">
                                        <span class="<?php echo $product['current_stock'] == 0 ? 'text-red-600' : 'text-orange-600'; ?> font-semibold">
                                            <?php echo number_format($product['current_stock'], 2); ?> <?php echo $product['unit_of_measurement']; ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-sm text-right text-gray-600 dark:text-gray-400">
                                        <?php echo number_format($product['minimum_stock'], 2); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Weekly Sales Chart
    const weeklySalesData = <?php echo json_encode($weeklySales); ?>;
    const weeklySalesLabels = weeklySalesData.map(item => {
        const date = new Date(item.date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    const weeklySalesTotals = weeklySalesData.map(item => parseFloat(item.total));
    
    const weeklySalesCtx = document.getElementById('weeklySalesChart').getContext('2d');
    new Chart(weeklySalesCtx, {
        type: 'line',
        data: {
            labels: weeklySalesLabels,
            datasets: [{
                label: 'Sales Amount',
                data: weeklySalesTotals,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₱' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
    
    // Best Selling Products Chart
    const bestSellingData = <?php echo json_encode($bestSellingProducts); ?>;
    const productLabels = bestSellingData.map(item => item.item_name);
    const productQuantities = bestSellingData.map(item => parseFloat(item.total_quantity));
    
    const bestSellingCtx = document.getElementById('bestSellingChart').getContext('2d');
    new Chart(bestSellingCtx, {
        type: 'bar',
        data: {
            labels: productLabels,
            datasets: [{
                label: 'Quantity Sold',
                data: productQuantities,
                backgroundColor: [
                    '#3b82f6',
                    '#10b981',
                    '#f59e0b',
                    '#ef4444',
                    '#8b5cf6'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
