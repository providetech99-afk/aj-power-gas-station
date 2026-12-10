<?php
$pageTitle = "Cashier Dashboard";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Get today's sales for this cashier
try {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            COALESCE(SUM(total_amount), 0) as total_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN total_amount ELSE 0 END), 0) as cash_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'GCash' THEN total_amount ELSE 0 END), 0) as gcash_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'Maya' THEN total_amount ELSE 0 END), 0) as maya_sales
        FROM sales 
        WHERE DATE(transaction_date) = CURDATE() 
        AND cashier_id = ?
        AND status = 'completed'
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $todayStats = $stmt->fetch();
    
    // Recent transactions
    $stmt = $pdo->prepare("
        SELECT s.*, c.full_name as customer_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE DATE(s.transaction_date) = CURDATE()
        AND s.cashier_id = ?
        ORDER BY s.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recentTransactions = $stmt->fetchAll();
    
    // Hourly sales for chart
    $stmt = $pdo->prepare("
        SELECT 
            HOUR(transaction_time) as hour,
            COUNT(*) as transaction_count,
            COALESCE(SUM(total_amount), 0) as total_sales
        FROM sales
        WHERE DATE(transaction_date) = CURDATE()
        AND cashier_id = ?
        AND status = 'completed'
        GROUP BY HOUR(transaction_time)
        ORDER BY hour
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $hourlySales = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Cashier Dashboard Error: " . $e->getMessage());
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
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Cashier Dashboard</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Welcome back, <?php echo $_SESSION['full_name']; ?>!</p>
        </div>
        
        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <a href="pos.php" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-lg p-6 flex items-center gap-4 shadow-lg transform transition hover:scale-105">
                <div class="w-16 h-16 bg-white bg-opacity-20 rounded-lg flex items-center justify-center">
                    <i data-lucide="shopping-cart" class="w-8 h-8"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold">Point of Sale</h3>
                    <p class="text-sm text-blue-100">Process transactions</p>
                </div>
            </a>
            
            <a href="customers.php" class="bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white rounded-lg p-6 flex items-center gap-4 shadow-lg transform transition hover:scale-105">
                <div class="w-16 h-16 bg-white bg-opacity-20 rounded-lg flex items-center justify-center">
                    <i data-lucide="users" class="w-8 h-8"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold">Customers</h3>
                    <p class="text-sm text-green-100">Manage customers</p>
                </div>
            </a>
            
            <a href="redemptions.php" class="bg-gradient-to-r from-purple-600 to-purple-700 hover:from-purple-700 hover:to-purple-800 text-white rounded-lg p-6 flex items-center gap-4 shadow-lg transform transition hover:scale-105">
                <div class="w-16 h-16 bg-white bg-opacity-20 rounded-lg flex items-center justify-center">
                    <i data-lucide="gift" class="w-8 h-8"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold">Redeem Points</h3>
                    <p class="text-sm text-purple-100">Process redemptions</p>
                </div>
            </a>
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
            
            <!-- Cash Sales -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Cash Sales</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo formatCurrency($todayStats['cash_sales'] ?? 0); ?>
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Today</p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="wallet" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                    </div>
                </div>
            </div>
            
            <!-- GCash Sales -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">GCash Sales</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo formatCurrency($todayStats['gcash_sales'] ?? 0); ?>
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Today</p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="smartphone" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                    </div>
                </div>
            </div>
            
            <!-- Maya Sales -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Maya Sales</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                            <?php echo formatCurrency($todayStats['maya_sales'] ?? 0); ?>
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Today</p>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="credit-card" class="w-6 h-6 text-orange-600 dark:text-orange-400"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts and Recent Transactions -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Hourly Sales Chart -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Hourly Sales Today</h3>
                <div class="chart-container">
                    <canvas id="hourlySalesChart"></canvas>
                </div>
            </div>
            
            <!-- Payment Methods -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Payment Methods Today</h3>
                <div class="chart-container">
                    <canvas id="paymentMethodsChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Recent Transactions -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Recent Transactions</h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Time</th>
                            <th class="text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Transaction</th>
                            <th class="text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Customer</th>
                            <th class="text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Payment</th>
                            <th class="text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Amount</th>
                            <th class="text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase pb-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentTransactions)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-8 text-gray-500">No transactions today</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($recentTransactions as $txn): ?>
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="py-3 text-sm text-gray-700 dark:text-gray-300">
                                    <?php echo date('h:i A', strtotime($txn['transaction_time'])); ?>
                                </td>
                                <td class="py-3 text-sm font-medium text-gray-900 dark:text-white">
                                    <?php echo $txn['transaction_number']; ?>
                                </td>
                                <td class="py-3 text-sm text-gray-700 dark:text-gray-300">
                                    <?php echo $txn['customer_name'] ?? 'Walk-in'; ?>
                                </td>
                                <td class="py-3 text-sm">
                                    <span class="badge badge-info"><?php echo $txn['payment_method']; ?></span>
                                </td>
                                <td class="py-3 text-sm text-right font-semibold text-gray-900 dark:text-white">
                                    <?php echo formatCurrency($txn['total_amount']); ?>
                                </td>
                                <td class="py-3 text-center">
                                    <button onclick="window.open('../api/receipt.php?id=<?php echo $txn['id']; ?>', '_blank')" class="text-blue-600 hover:text-blue-700" title="View Receipt">
                                        <i data-lucide="printer" class="w-4 h-4"></i>
                                    </button>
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

<script>
    // Hourly Sales Chart
    const hourlyData = <?php echo json_encode($hourlySales); ?>;
    const hourLabels = Array.from({length: 24}, (_, i) => i + ':00');
    const hourlySalesData = hourLabels.map((hour, index) => {
        const data = hourlyData.find(h => h.hour == index);
        return data ? parseFloat(data.total_sales) : 0;
    });
    
    const hourlySalesCtx = document.getElementById('hourlySalesChart').getContext('2d');
    new Chart(hourlySalesCtx, {
        type: 'bar',
        data: {
            labels: hourLabels,
            datasets: [{
                label: 'Sales Amount',
                data: hourlySalesData,
                backgroundColor: 'rgba(59, 130, 246, 0.5)',
                borderColor: '#3b82f6',
                borderWidth: 1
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
    
    // Payment Methods Chart
    const paymentMethodsCtx = document.getElementById('paymentMethodsChart').getContext('2d');
    new Chart(paymentMethodsCtx, {
        type: 'doughnut',
        data: {
            labels: ['Cash', 'GCash', 'Maya'],
            datasets: [{
                data: [
                    <?php echo $todayStats['cash_sales'] ?? 0; ?>,
                    <?php echo $todayStats['gcash_sales'] ?? 0; ?>,
                    <?php echo $todayStats['maya_sales'] ?? 0; ?>
                ],
                backgroundColor: [
                    '#10b981',
                    '#8b5cf6',
                    '#f59e0b'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
