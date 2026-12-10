<?php
// Determine base URL based on user role
$userRole = $_SESSION['role_name'] ?? '';
$baseURL = APP_URL . ($userRole === 'Administrator' ? '/admin' : '/cashier');

// Get current page
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>

<!-- Sidebar Overlay (Mobile) -->
<div id="sidebarOverlay" class="hidden fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden no-print" onclick="document.getElementById('sidebar').classList.add('-translate-x-full'); this.classList.add('hidden');"></div>

<!-- Sidebar -->
<aside id="sidebar" class="fixed left-0 top-0 h-full w-64 bg-gray-900 text-white transform -translate-x-full lg:translate-x-0 transition-transform duration-300 z-40 no-print overflow-y-auto">
    <!-- Logo & Brand -->
    <div class="h-16 flex items-center justify-center border-b border-gray-800 px-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center">
                <i data-lucide="fuel" class="w-6 h-6"></i>
            </div>
            <div>
                <h1 class="text-lg font-bold">AJ Power</h1>
                <p class="text-xs text-gray-400">Gas Station</p>
            </div>
        </div>
    </div>
    
    <!-- Navigation Menu -->
    <nav class="mt-6 px-3">
        <!-- Dashboard -->
        <a href="<?php echo $baseURL; ?>/dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'dashboard' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
            <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
            <span>Dashboard</span>
        </a>
        
        <?php if ($userRole === 'Administrator' || $userRole === 'Cashier'): ?>
        <!-- Point of Sale -->
        <a href="<?php echo $baseURL; ?>/pos.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'pos' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
            <i data-lucide="shopping-cart" class="w-5 h-5"></i>
            <span>Point of Sale</span>
        </a>
        <?php endif; ?>
        
        <!-- Sales Management -->
        <div class="mb-1">
            <div class="text-xs text-gray-400 px-4 py-2 mt-4 font-semibold uppercase tracking-wider">Sales</div>
            
            <?php if ($userRole === 'Administrator'): ?>
            <a href="<?php echo $baseURL; ?>/sales.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'sales' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="receipt" class="w-5 h-5"></i>
                <span>Sales Management</span>
            </a>
            <?php endif; ?>
            
            <a href="<?php echo $baseURL; ?>/sales-tracker.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'sales-tracker' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="trending-up" class="w-5 h-5"></i>
                <span>Sales Tracker</span>
            </a>
            
            <?php if ($userRole === 'Administrator'): ?>
            <a href="<?php echo $baseURL; ?>/sales-reports.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'sales-reports' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="file-text" class="w-5 h-5"></i>
                <span>Sales Reports</span>
            </a>
            <?php endif; ?>
        </div>
        
        <?php if ($userRole === 'Administrator'): ?>
        <!-- Inventory & Fuel -->
        <div class="mb-1">
            <div class="text-xs text-gray-400 px-4 py-2 mt-4 font-semibold uppercase tracking-wider">Inventory</div>
            
            <a href="<?php echo $baseURL; ?>/inventory.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'inventory' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="package" class="w-5 h-5"></i>
                <span>Inventory Management</span>
            </a>
            
            <a href="<?php echo $baseURL; ?>/inventory-reports.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'inventory-reports' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="file-text" class="w-5 h-5"></i>
                <span>Inventory Reports</span>
            </a>
            
            <!-- Fuel Management -->
            <div class="text-xs text-gray-400 px-4 py-2 mt-4 font-semibold uppercase tracking-wider">Fuel</div>
            
            <a href="<?php echo $baseURL; ?>/fuel-deliveries.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'fuel-deliveries' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="truck" class="w-5 h-5"></i>
                <span>Fuel Deliveries</span>
            </a>
            
            <a href="<?php echo $baseURL; ?>/fuel-inventory.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'fuel-inventory' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="fuel" class="w-5 h-5"></i>
                <span>Fuel Inventory</span>
            </a>
        </div>
        <?php endif; ?>
        
        <!-- Customer & Loyalty -->
        <div class="mb-1">
            <div class="text-xs text-gray-400 px-4 py-2 mt-4 font-semibold uppercase tracking-wider">Customer</div>
            
            <a href="<?php echo $baseURL; ?>/customers.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'customers' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="users" class="w-5 h-5"></i>
                <span>Customers</span>
            </a>
            
            <a href="<?php echo $baseURL; ?>/loyalty-cards.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'loyalty-cards' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="credit-card" class="w-5 h-5"></i>
                <span>Loyalty Cards</span>
            </a>
            
            <?php if ($userRole === 'Administrator'): ?>
            <a href="<?php echo $baseURL; ?>/vouchers.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'vouchers' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="ticket" class="w-5 h-5"></i>
                <span>Voucher Management</span>
            </a>
            <?php endif; ?>
            
            <a href="<?php echo $baseURL; ?>/redemptions.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'redemptions' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="gift" class="w-5 h-5"></i>
                <span>Point Redemption</span>
            </a>
        </div>
        
        <?php if ($userRole === 'Administrator'): ?>
        <!-- System -->
        <div class="mb-1">
            <div class="text-xs text-gray-400 px-4 py-2 mt-4 font-semibold uppercase tracking-wider">System</div>
            
            <a href="<?php echo $baseURL; ?>/users.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'users' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="user-cog" class="w-5 h-5"></i>
                <span>User Management</span>
            </a>
            
            <a href="<?php echo $baseURL; ?>/activity-logs.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'activity-logs' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="file-search" class="w-5 h-5"></i>
                <span>Activity Logs</span>
            </a>
            
            <a href="<?php echo $baseURL; ?>/settings.php" class="flex items-center gap-3 px-4 py-3 rounded-lg mb-1 <?php echo $currentPage === 'settings' ? 'bg-blue-600' : 'hover:bg-gray-800'; ?>">
                <i data-lucide="settings" class="w-5 h-5"></i>
                <span>Settings</span>
            </a>
            
            <!-- Footer -->
            <div class="p-4 border-t border-gray-800 mt-4">
                <div class="text-xs text-gray-400 text-center">
                    <p>Version <?php echo APP_VERSION; ?></p>
                    <p class="mt-1">© 2024 AJ Power</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </nav>
</aside>
