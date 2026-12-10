<?php
$pageTitle = "Sales Tracker";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Get date range from query params or use today
$dateFrom = $_GET['date_from'] ?? date('Y-m-d');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

try {
    // Get sales summary for the date range
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            COALESCE(SUM(total_amount), 0) as total_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN total_amount ELSE 0 END), 0) as cash_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'GCash' THEN total_amount ELSE 0 END), 0) as gcash_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'Maya' THEN total_amount ELSE 0 END), 0) as maya_sales,
            COALESCE(SUM(CASE WHEN payment_method LIKE '%Card%' THEN total_amount ELSE 0 END), 0) as card_sales,
            COALESCE(SUM(CASE WHEN has_fuel = 1 THEN total_amount ELSE 0 END), 0) as fuel_sales,
            COALESCE(SUM(CASE WHEN has_fuel = 0 THEN total_amount ELSE 0 END), 0) as store_sales,
            COALESCE(AVG(total_amount), 0) as avg_transaction
        FROM sales 
        WHERE DATE(transaction_date) BETWEEN ? AND ?
        AND status = 'completed'
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $summary = $stmt->fetch();
    
    // Get sales per cashier
    $stmt = $pdo->prepare("
        SELECT 
            u.full_name as cashier_name,
            COUNT(*) as transaction_count,
            COALESCE(SUM(s.total_amount), 0) as total_sales
        FROM sales s
        JOIN users u ON s.cashier_id = u.id
        WHERE DATE(s.transaction_date) BETWEEN ? AND ?
        AND s.status = 'completed'
        GROUP BY s.cashier_id, u.full_name
        ORDER BY total_sales DESC
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $salesPerCashier = $stmt->fetchAll();
    
    // Get daily sales for chart (if date range is <= 31 days)
    $daysDiff = (strtotime($dateTo) - strtotime($dateFrom)) / 86400;
    if ($daysDiff <= 31) {
        $stmt = $pdo->prepare("
            SELECT 
                DATE(transaction_date) as date,
                COUNT(*) as transaction_count,
                COALESCE(SUM(total_amount), 0) as total_sales
            FROM sales
            WHERE DATE(transaction_date) BETWEEN ? AND ?
            AND status = 'completed'
            GROUP BY DATE(transaction_date)
            ORDER BY date ASC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $dailySales = $stmt->fetchAll();
    }
    
} catch (PDOException $e) {
    error_log("Sales Tracker Error: " . $e->getMessage());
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
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Sales Tracker</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Real-time sales monitoring and analytics</p>
        </div>
        
        <!-- Date Range Filter -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="form-label">From Date</label>
                    <input type="date" name="date_from" value="<?php echo $dateFrom; ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label">To Date</label>
                    <input type="date" name="date_to" value="<?php echo $dateTo; ?>" class="form-input">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full btn-primary">
                        <i data-lucide="filter" class="w-4 h-4 inline mr-2"></i>
                        Apply Filter
                    </button>
                </div>
                <div class="flex items-end gap-2">
                    <button type="button" onclick="setToday()" class="flex-1 btn-secondary text-sm">Today</button>
                    <button type="button" onclick="setThisWeek()" class="flex-1 btn-secondary text-sm">This Week</button>
                    <button type="button" onclick="setThisMonth()" class="flex-1 btn-secondary text-sm">This Month</button>
                </div>
            </form>
        </div>
        
        <!-- Summary Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            <!-- Total Sales -->
            <div class="bg-gradient-to-br from-blue-600 to-blue-700 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm text-blue-100">Total Sales</p>
                    <i data-lucide="trending-up" class="w-6 h-6 text-blue-200"></i>
                </div>
                <h3 class="text-3xl font-bold mb-1"><?php echo formatCurrency($summary['total_sales']); ?></h3>
                <p class="text-sm text-blue-100"><?php echo number_format($summary['total_transactions']); ?> transactions</p>
            </div>
            
            <!-- Average Transaction -->
            <div class="bg-gradient-to-br from-green-600 to-green-700 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm text-green-100">Average Transaction</p>
                    <i data-lucide="bar-chart-2" class="w-6 h-6 text-green-200"></i>
                </div>
                <h3 class="text-3xl font-bold mb-1"><?php echo formatCurrency($summary['avg_transaction']); ?></h3>
                <p class="text-sm text-green-100">Per transaction</p>
            </div>
            
            <!-- Fuel Sales -->
            <div class="bg-gradient-to-br from-purple-600 to-purple-700 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm text-purple-100">Fuel Sales</p>
                    <i data-lucide="fuel" class="w-6 h-6 text-purple-200"></i>
                </div>
                <h3 class="text-3xl font-bold mb-1"><?php echo formatCurrency($summary['fuel_sales']); ?></h3>
                <p class="text-sm text-purple-100">
                    <?php 
                    $fuelPercentage = $summary['total_sales'] > 0 ? ($summary['fuel_sales'] / $summary['total_sales']) * 100 : 0;
                    echo number_format($fuelPercentage, 1); 
                    ?>% of total
                </p>
            </div>
            
            <!-- Store Sales -->
            <div class="bg-gradient-to-br from-orange-600 to-orange-700 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm text-orange-100">Store Sales</p>
                    <i data-lucide="shopping-bag" class="w-6 h-6 text-orange-200"></i>
                </div>
                <h3 class="text-3xl font-bold mb-1"><?php echo formatCurrency($summary['store_sales']); ?></h3>
                <p class="text-sm text-orange-100">
                    <?php 
                    $storePercentage = $summary['total_sales'] > 0 ? ($summary['store_sales'] / $summary['total_sales']) * 100 : 0;
                    echo number_format($storePercentage, 1); 
                    ?>% of total
                </p>
            </div>
        </div>
        
        <!-- Payment Methods Breakdown -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-4">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-1">Cash</p>
                <h4 class="text-xl font-bold text-gray-900 dark:text-white"><?php echo formatCurrency($summary['cash_sales']); ?></h4>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-4">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-1">GCash</p>
                <h4 class="text-xl font-bold text-gray-900 dark:text-white"><?php echo formatCurrency($summary['gcash_sales']); ?></h4>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-4">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-1">Maya</p>
                <h4 class="text-xl font-bold text-gray-900 dark:text-white"><?php echo formatCurrency($summary['maya_sales']); ?></h4>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-4">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-1">Cards</p>
                <h4 class="text-xl font-bold text-gray-900 dark:text-white"><?php echo formatCurrency($summary['card_sales']); ?></h4>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-4">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-1">Total</p>
                <h4 class="text-xl font-bold text-blue-600"><?php echo formatCurrency($summary['total_sales']); ?></h4>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <?php if (isset($dailySales) && $daysDiff <= 31): ?>
            <!-- Daily Sales Trend -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Daily Sales Trend</h3>
                <div class="chart-container">
                    <canvas id="dailySalesChart"></canvas>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Sales Per Cashier -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Sales Per Cashier</h3>
                <div class="chart-container">
                    <canvas id="cashierSalesChart"></canvas>
                </div>
            </div>
            
            <!-- Payment Methods Distribution -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Payment Methods</h3>
                <div class="chart-container">
                    <canvas id="paymentMethodsChart"></canvas>
                </div>
            </div>
            
            <!-- Fuel vs Store Sales -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Fuel vs Store Sales</h3>
                <div class="chart-container">
                    <canvas id="salesTypeChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Sales Per Cashier Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Cashier Performance</h3>
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Cashier</th>
                            <th>Transactions</th>
                            <th>Total Sales</th>
                            <th>Average Sale</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($salesPerCashier)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-8 text-gray-500">No sales data</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($salesPerCashier as $cashier): ?>
                            <tr>
                                <td class="font-medium text-gray-900 dark:text-white"><?php echo $cashier['cashier_name']; ?></td>
                                <td><?php echo number_format($cashier['transaction_count']); ?></td>
                                <td class="font-semibold"><?php echo formatCurrency($cashier['total_sales']); ?></td>
                                <td><?php echo formatCurrency($cashier['total_sales'] / $cashier['transaction_count']); ?></td>
                                <td>
                                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                        <?php 
                                        $percentage = $summary['total_sales'] > 0 ? ($cashier['total_sales'] / $summary['total_sales']) * 100 : 0;
                                        ?>
                                        <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1"><?php echo number_format($percentage, 1); ?>% of total</p>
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
    <?php if (isset($dailySales) && $daysDiff <= 31): ?>
    // Daily Sales Chart
    const dailySalesData = <?php echo json_encode($dailySales); ?>;
    const dailyLabels = dailySalesData.map(item => {
        const date = new Date(item.date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    const dailyTotals = dailySalesData.map(item => parseFloat(item.total_sales));
    
    new Chart(document.getElementById('dailySalesChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: dailyLabels,
            datasets: [{
                label: 'Daily Sales',
                data: dailyTotals,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: value => '₱' + value.toLocaleString() }
                }
            }
        }
    });
    <?php endif; ?>
    
    // Cashier Sales Chart
    const cashierData = <?php echo json_encode($salesPerCashier); ?>;
    new Chart(document.getElementById('cashierSalesChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: cashierData.map(c => c.cashier_name),
            datasets: [{
                label: 'Total Sales',
                data: cashierData.map(c => parseFloat(c.total_sales)),
                backgroundColor: '#10b981'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: value => '₱' + value.toLocaleString() }
                }
            }
        }
    });
    
    // Payment Methods Chart
    new Chart(document.getElementById('paymentMethodsChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Cash', 'GCash', 'Maya', 'Cards'],
            datasets: [{
                data: [
                    <?php echo $summary['cash_sales']; ?>,
                    <?php echo $summary['gcash_sales']; ?>,
                    <?php echo $summary['maya_sales']; ?>,
                    <?php echo $summary['card_sales']; ?>
                ],
                backgroundColor: ['#10b981', '#8b5cf6', '#f59e0b', '#3b82f6']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
    
    // Fuel vs Store Chart
    new Chart(document.getElementById('salesTypeChart').getContext('2d'), {
        type: 'pie',
        data: {
            labels: ['Fuel Sales', 'Store Sales'],
            datasets: [{
                data: [
                    <?php echo $summary['fuel_sales']; ?>,
                    <?php echo $summary['store_sales']; ?>
                ],
                backgroundColor: ['#8b5cf6', '#f59e0b']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
    
    // Date range helpers
    function setToday() {
        const today = new Date().toISOString().split('T')[0];
        document.querySelector('[name="date_from"]').value = today;
        document.querySelector('[name="date_to"]').value = today;
    }
    
    function setThisWeek() {
        const today = new Date();
        const firstDay = new Date(today.setDate(today.getDate() - today.getDay()));
        const lastDay = new Date(today.setDate(today.getDate() - today.getDay() + 6));
        document.querySelector('[name="date_from"]').value = firstDay.toISOString().split('T')[0];
        document.querySelector('[name="date_to"]').value = lastDay.toISOString().split('T')[0];
    }
    
    function setThisMonth() {
        const today = new Date();
        const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        document.querySelector('[name="date_from"]').value = firstDay.toISOString().split('T')[0];
        document.querySelector('[name="date_to"]').value = lastDay.toISOString().split('T')[0];
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
