<?php
$pageTitle = "Activity Logs";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Ensure only admin can access
requireAdminRole();

// Get recent activity logs
try {
    $page = $_GET['page'] ?? 1;
    $perPage = 50;
    $offset = ($page - 1) * $perPage;
    
    $stmt = $pdo->prepare("
        SELECT al.*, u.full_name as user_name
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$perPage, $offset]);
    $logs = $stmt->fetchAll();
    
    // Get total count
    $stmt = $pdo->query("SELECT COUNT(*) FROM activity_logs");
    $totalLogs = $stmt->fetchColumn();
    $totalPages = ceil($totalLogs / $perPage);
    
} catch (PDOException $e) {
    error_log("Activity Logs Error: " . $e->getMessage());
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
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Activity Logs</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Monitor system activities and user actions</p>
        </div>
        
        <!-- Filters -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="form-label">From Date</label>
                    <input type="date" id="dateFrom" value="<?php echo date('Y-m-d', strtotime('-7 days')); ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label">To Date</label>
                    <input type="date" id="dateTo" value="<?php echo date('Y-m-d'); ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label">Module</label>
                    <select id="moduleFilter" class="form-input">
                        <option value="">All Modules</option>
                        <option value="authentication">Authentication</option>
                        <option value="pos">POS</option>
                        <option value="sales">Sales</option>
                        <option value="inventory">Inventory</option>
                        <option value="customers">Customers</option>
                        <option value="loyalty">Loyalty</option>
                        <option value="settings">Settings</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Activity Type</label>
                    <select id="activityFilter" class="form-input">
                        <option value="">All Activities</option>
                        <option value="login">Login</option>
                        <option value="logout">Logout</option>
                        <option value="sale_created">Sale Created</option>
                        <option value="sale_voided">Sale Voided</option>
                        <option value="product_created">Product Created</option>
                        <option value="product_updated">Product Updated</option>
                        <option value="customer_created">Customer Created</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button id="filterBtn" class="w-full btn-primary">
                        <i data-lucide="filter" class="w-4 h-4 inline mr-2"></i>
                        Apply Filter
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Activity Logs Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Activity Type</th>
                            <th>Module</th>
                            <th>Description</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-8 text-gray-500">No activity logs found</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="text-sm">
                                    <div><?php echo date('M d, Y', strtotime($log['created_at'])); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo date('h:i:s A', strtotime($log['created_at'])); ?></div>
                                </td>
                                <td>
                                    <div class="font-medium text-gray-900 dark:text-white"><?php echo $log['user_name'] ?? 'System'; ?></div>
                                    <div class="text-xs text-gray-500"><?php echo $log['username']; ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo str_replace('_', ' ', ucwords($log['activity_type'])); ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-secondary"><?php echo ucfirst($log['module']); ?></span>
                                </td>
                                <td class="text-sm text-gray-700 dark:text-gray-300">
                                    <?php echo $log['description']; ?>
                                </td>
                                <td class="text-xs text-gray-500"><?php echo $log['ip_address']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                <div class="flex justify-between items-center">
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $perPage, $totalLogs); ?> of <?php echo $totalLogs; ?> logs
                    </div>
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>" class="px-4 py-2 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-600">Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <a href="?page=<?php echo $i; ?>" class="px-4 py-2 <?php echo $i == $page ? 'bg-blue-600 text-white' : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300'; ?> rounded-lg hover:bg-blue-500 hover:text-white">
                            <?php echo $i; ?>
                        </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>" class="px-4 py-2 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-600">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h4 class="text-sm text-gray-600 dark:text-gray-400 mb-2">Total Activities (Today)</h4>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) FROM activity_logs WHERE DATE(created_at) = CURDATE()");
                    echo number_format($stmt->fetchColumn());
                    ?>
                </p>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h4 class="text-sm text-gray-600 dark:text-gray-400 mb-2">Unique Users (Today)</h4>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM activity_logs WHERE DATE(created_at) = CURDATE()");
                    echo number_format($stmt->fetchColumn());
                    ?>
                </p>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h4 class="text-sm text-gray-600 dark:text-gray-400 mb-2">Sales Transactions (Today)</h4>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) FROM activity_logs WHERE activity_type = 'sale_created' AND DATE(created_at) = CURDATE()");
                    echo number_format($stmt->fetchColumn());
                    ?>
                </p>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h4 class="text-sm text-gray-600 dark:text-gray-400 mb-2">Failed Logins (Today)</h4>
                <p class="text-2xl font-bold text-red-600">
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) FROM login_logs WHERE status = 'failed' AND DATE(login_time) = CURDATE()");
                    echo number_format($stmt->fetchColumn());
                    ?>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    // Filter functionality
    document.getElementById('filterBtn').addEventListener('click', function() {
        const dateFrom = document.getElementById('dateFrom').value;
        const dateTo = document.getElementById('dateTo').value;
        const module = document.getElementById('moduleFilter').value;
        const activity = document.getElementById('activityFilter').value;
        
        // Build query parameters
        const params = new URLSearchParams({ page: 1 });
        if (dateFrom) params.append('date_from', dateFrom);
        if (dateTo) params.append('date_to', dateTo);
        if (module) params.append('module', module);
        if (activity) params.append('activity_type', activity);
        
        // Redirect with filters
        window.location.href = '?' + params.toString();
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
