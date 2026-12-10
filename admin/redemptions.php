<?php
$pageTitle = "Point Redemption";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../config/database.php';

// Load pagination
$page = $_GET['page'] ?? 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Get available rewards
$rewards = [];
// Get recent redemptions
$redemptions = [];
$totalRedemptions = 0;
$totalPages = 0;
$availableVouchers = [];

try {
    // Get available rewards
    $stmt = $pdo->query("SELECT * FROM loyalty_rewards WHERE status = 'active' ORDER BY points_required ASC");
    $rewards = $stmt->fetchAll();
    
    // Get available vouchers for assignment
    $stmt = $pdo->query("SELECT * FROM vouchers WHERE status = 'active' AND valid_until >= CURDATE() ORDER BY voucher_name ASC");
    $availableVouchers = $stmt->fetchAll();
    
    // Get total redemptions count (combining both loyalty and voucher redemptions)
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) FROM (
            SELECT id FROM loyalty_redemptions
            UNION ALL
            SELECT id FROM voucher_redemptions
        ) as all_redemptions
    ");
    $countStmt->execute();
    $totalRedemptions = $countStmt->fetchColumn();
    
    // Get recent loyalty redemptions
    $stmt = $pdo->prepare("
        SELECT 'loyalty' as type, lr.id, lr.redemption_number, c.full_name as customer_name,
               CONCAT('Loyalty Reward - ', reward.reward_name) as description,
               lr.points_deducted as amount,
               lr.reward_value,
               lr.redemption_date, lr.redemption_time,
               u.full_name as processed_by_name, lr.created_at
        FROM loyalty_redemptions lr
        JOIN customers c ON lr.customer_id = c.id
        LEFT JOIN loyalty_rewards reward ON lr.reward_id = reward.id
        LEFT JOIN users u ON lr.processed_by = u.id
        ORDER BY lr.created_at DESC
        LIMIT ?, ?
    ");
    $offset1 = floor($offset / 2);
    $offset2 = $offset - $offset1;
    $perPage1 = ceil($perPage / 2);
    $perPage2 = floor($perPage / 2);
    
    $stmt->execute([$offset, $perPage]);
    $loyaltyRedemptions = $stmt->fetchAll();
    
    // Get recent voucher redemptions
    $stmt = $pdo->prepare("
        SELECT 'voucher' as type, vr.id, v.voucher_code as redemption_number, c.full_name as customer_name,
               CONCAT('Voucher - ', v.voucher_name) as description,
               vr.discount_applied as amount, vr.discount_applied as reward_value,
               vr.redemption_date, vr.redemption_time,
               u.full_name as processed_by_name, vr.created_at
        FROM voucher_redemptions vr
        JOIN vouchers v ON vr.voucher_id = v.id
        LEFT JOIN customers c ON vr.customer_id = c.id
        LEFT JOIN users u ON vr.processed_by = u.id
        ORDER BY vr.created_at DESC
        LIMIT ?, ?
    ");
    $stmt->execute([$offset, $perPage]);
    $voucherRedemptions = $stmt->fetchAll();
    
    // Merge and sort redemptions
    $redemptions = array_merge($loyaltyRedemptions, $voucherRedemptions);
    usort($redemptions, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    $redemptions = array_slice($redemptions, 0, $perPage);
    
    $totalPages = ceil($totalRedemptions / $perPage);
} catch (PDOException $e) {
    error_log("Redemptions Page Error: " . $e->getMessage());
    $rewards = [];
    $redemptions = [];
    $totalRedemptions = 0;
    $totalPages = 0;
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="lg:ml-64 min-h-screen bg-gray-100 dark:bg-gray-900">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>
    
    <!-- Page Content -->
    <div class="pt-20 px-6 pb-6">
        <!-- Page Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Point Redemption</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Process customer loyalty point redemptions</p>
        </div>
        
        <!-- Redemption Form -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left: Customer Search -->
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Customer Lookup</h3>
                    
                    <div class="mb-4">
                        <label class="form-label">Search by Card Number or Name</label>
                        <input 
                            type="text" 
                            id="customerSearch"
                            placeholder="Enter card number or customer name..."
                            class="form-input w-full"
                            autocomplete="off"
                        >
                        <!-- Search Results Dropdown -->
                        <div id="searchResults" class="hidden mt-1 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-xl max-h-64 overflow-y-auto">
                            <!-- Results will be populated here -->
                        </div>
                    </div>
                    
                    <div id="customerInfo" class="hidden">
                        <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg mb-4">
                            <h4 class="font-semibold text-blue-900 dark:text-blue-300 mb-2">Customer Details</h4>
                            <div class="space-y-2 text-sm">
                                <div>
                                    <span class="text-gray-600 dark:text-gray-400">Name:</span>
                                    <span class="font-semibold text-gray-900 dark:text-white ml-2" id="customerName"></span>
                                </div>
                                <div>
                                    <span class="text-gray-600 dark:text-gray-400">Card:</span>
                                    <span class="font-semibold text-gray-900 dark:text-white ml-2" id="customerCard"></span>
                                </div>
                                <div>
                                    <span class="text-gray-600 dark:text-gray-400">Available Points:</span>
                                    <span class="font-bold text-blue-600 ml-2 text-lg" id="customerPoints"></span>
                                </div>
                            </div>
                        </div>
                        
                        <button id="clearCustomer" class="w-full btn-secondary text-sm">
                            <i data-lucide="x" class="w-4 h-4 inline mr-2"></i>
                            Clear Customer
                        </button>
                    </div>
                    
                    <div id="noCustomer" class="text-center text-gray-500 py-8">
                        <i data-lucide="search" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                        <p>Search for a customer to begin</p>
                    </div>
                </div>
            </div>
            
            <!-- Right: Available Rewards & Vouchers -->
            <div class="lg:col-span-2">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Select Item to Redeem</h3>
                        <div class="flex gap-2">
                            <button id="tab-rewards" class="tab-btn active px-4 py-2 rounded-lg bg-blue-600 text-white text-sm">
                                Loyalty Rewards
                            </button>
                            <button id="tab-vouchers" class="tab-btn px-4 py-2 rounded-lg bg-gray-300 dark:bg-gray-700 text-gray-900 dark:text-white text-sm">
                                Vouchers
                            </button>
                        </div>
                    </div>
                    
                    <!-- Loyalty Rewards Tab -->
                    <div id="rewards-content" class="tab-content block">
                        <div id="rewardsList" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php if (empty($rewards)): ?>
                            <div class="col-span-2 text-center text-gray-500 py-8">
                                <p>No rewards available</p>
                            </div>
                            <?php else: ?>
                                <?php foreach ($rewards as $reward): ?>
                                <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:border-blue-500 cursor-pointer transition reward-card" 
                                     data-reward-id="<?php echo $reward['id']; ?>"
                                     data-reward-name="<?php echo htmlspecialchars($reward['reward_name']); ?>"
                                     data-points-required="<?php echo $reward['points_required']; ?>"
                                     data-reward-value="<?php echo $reward['reward_value']; ?>"
                                     data-reward-type="reward"
                                     onclick="selectItem(this)">
                                    <div class="flex items-start justify-between mb-2">
                                        <h4 class="font-semibold text-gray-900 dark:text-white"><?php echo $reward['reward_name']; ?></h4>
                                        <span class="badge badge-info"><?php echo formatNumber($reward['points_required'], 0); ?> pts</span>
                                    </div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">
                                        Value: <?php echo formatCurrency($reward['reward_value']); ?>
                                    </p>
                                    <?php if ($reward['minimum_purchase'] > 0): ?>
                                    <p class="text-xs text-gray-500">
                                        Min. Purchase: <?php echo formatCurrency($reward['minimum_purchase']); ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Vouchers Tab -->
                    <div id="vouchers-content" class="tab-content hidden">
                        <div id="vouchersList" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php if (empty($availableVouchers)): ?>
                            <div class="col-span-2 text-center text-gray-500 py-8">
                                <p>No active vouchers available</p>
                            </div>
                            <?php else: ?>
                                <?php foreach ($availableVouchers as $voucher): ?>
                                <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:border-green-500 cursor-pointer transition voucher-card" 
                                     data-voucher-id="<?php echo $voucher['id']; ?>"
                                     data-voucher-code="<?php echo htmlspecialchars($voucher['voucher_code']); ?>"
                                     data-voucher-name="<?php echo htmlspecialchars($voucher['voucher_name']); ?>"
                                     data-discount-value="<?php echo $voucher['discount_value']; ?>"
                                     data-voucher-type="<?php echo $voucher['voucher_type']; ?>"
                                     data-min-purchase="<?php echo $voucher['minimum_purchase']; ?>"
                                     data-item-type="voucher"
                                     onclick="selectItem(this)">
                                    <div class="flex items-start justify-between mb-2">
                                        <h4 class="font-semibold text-gray-900 dark:text-white"><?php echo $voucher['voucher_name']; ?></h4>
                                        <span class="badge badge-success"><?php echo $voucher['voucher_code']; ?></span>
                                    </div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">
                                        <?php if ($voucher['voucher_type'] === 'percentage'): ?>
                                            Discount: <?php echo $voucher['discount_value']; ?>%
                                        <?php else: ?>
                                            Discount: <?php echo formatCurrency($voucher['discount_value']); ?>
                                        <?php endif; ?>
                                    </p>
                                    <?php if ($voucher['minimum_purchase'] > 0): ?>
                                    <p class="text-xs text-gray-500">
                                        Min. Purchase: <?php echo formatCurrency($voucher['minimum_purchase']); ?>
                                    </p>
                                    <?php endif; ?>
                                    <p class="text-xs text-gray-500 mt-1">
                                        Valid until: <?php echo date('M d, Y', strtotime($voucher['valid_until'])); ?>
                                    </p>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div id="selectedItem" class="hidden mt-6 p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <h4 class="font-semibold text-green-900 dark:text-green-300 mb-2">Selected Item</h4>
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white" id="selectedItemName"></p>
                                <p class="text-sm text-gray-600 dark:text-gray-400" id="selectedItemDetails"></p>
                            </div>
                            <button onclick="clearSelection()" class="text-red-600 hover:text-red-700">
                                <i data-lucide="x-circle" class="w-6 h-6"></i>
                            </button>
                        </div>
                        
                        <button id="redeemBtn" class="w-full btn-success mt-4">
                            <i data-lucide="gift" class="w-5 h-5 inline mr-2"></i>
                            Process Redemption
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Redemptions -->
        <div class="mt-6 bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Recent Redemptions (Loyalty & Vouchers)</h3>
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Description</th>
                            <th>Amount/Points</th>
                            <th>Processed By</th>
                        </tr>
                    </thead>
                    <tbody id="redemptionsTableBody">
                        <?php if (empty($redemptions)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-8 text-gray-500">No redemptions found</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($redemptions as $r): ?>
                            <tr>
                                <td>
                                    <?php if ($r['type'] === 'loyalty'): ?>
                                        <span class="badge badge-info">Loyalty Points</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Voucher</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-sm"><?php echo $r['created_at'] ? date('M d, Y H:i', strtotime($r['created_at'])) : '-'; ?></td>
                                <td><?php echo htmlspecialchars($r['customer_name'] ?? 'Guest'); ?></td>
                                <td><?php echo htmlspecialchars($r['description']); ?></td>
                                <td class="font-semibold">
                                    <?php if ($r['type'] === 'loyalty'): ?>
                                        <?php echo formatNumber($r['amount'], 0); ?> pts
                                    <?php else: ?>
                                        <?php echo formatCurrency($r['amount']); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($r['processed_by_name'] ?? '-'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="px-0 py-4 border-t border-gray-200 dark:border-gray-700 mt-4">
                <div class="flex justify-between items-center">
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        Showing <?php echo $redemptions ? (($page - 1) * $perPage) + 1 : 0; ?> to <?php echo min($page * $perPage, $totalRedemptions); ?> of <?php echo $totalRedemptions; ?> redemptions
                    </div>
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>" class="px-3 py-1 rounded border border-gray-300 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700">← Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i === $page): ?>
                                <button class="px-3 py-1 rounded bg-blue-600 text-white"><?php echo $i; ?></button>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>" class="px-3 py-1 rounded border border-gray-300 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>" class="px-3 py-1 rounded border border-gray-300 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700">Next →</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let selectedCustomer = null;
    let selectedItemData = null;
    let selectedItemType = null;
    
    // Simple debounce function
    function debounceSearch(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func(...args), wait);
        };
    }
    
    // Format number helper (fallback if main.js not loaded)
    function fmt(n) {
        return parseFloat(n || 0).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }
    
    // Tab switching
    document.getElementById('tab-rewards').addEventListener('click', function() {
        switchTab('rewards');
    });
    
    document.getElementById('tab-vouchers').addEventListener('click', function() {
        switchTab('vouchers');
    });
    
    function switchTab(tab) {
        // Update buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('bg-blue-600', 'text-white');
            btn.classList.add('bg-gray-300', 'dark:bg-gray-700', 'text-gray-900', 'dark:text-white');
        });
        
        if (tab === 'rewards') {
            document.getElementById('tab-rewards').classList.remove('bg-gray-300', 'dark:bg-gray-700', 'text-gray-900', 'dark:text-white');
            document.getElementById('tab-rewards').classList.add('bg-blue-600', 'text-white');
        } else {
            document.getElementById('tab-vouchers').classList.remove('bg-gray-300', 'dark:bg-gray-700', 'text-gray-900', 'dark:text-white');
            document.getElementById('tab-vouchers').classList.add('bg-blue-600', 'text-white');
        }
        
        // Update content
        document.getElementById('rewards-content').classList.toggle('hidden');
        document.getElementById('vouchers-content').classList.toggle('hidden');
        
        // Clear selection when switching tabs
        clearSelection();
    }
    
    // Search function
    async function performSearch(query) {
        const results = document.getElementById('searchResults');
        
        console.log('=== SEARCH START ===');
        console.log('Query:', query);
        
        if (!query || query.length < 2) {
            console.log('Query too short');
            results.classList.add('hidden');
            return;
        }
        
        try {
            const url = `../api/customers.php?action=search&q=${encodeURIComponent(query)}`;
            console.log('Fetching:', url);
            
            const response = await fetch(url);
            const data = await response.json();
            
            console.log('Response:', data);
            console.log('Data array:', data.data);
            console.log('Data length:', data.data ? data.data.length : 0);
            
            if (data.success && data.data && data.data.length > 0) {
                console.log('✓ Got', data.data.length, 'results');
                
                let html = '';
                data.data.forEach((customer, idx) => {
                    console.log(`Result ${idx}:`, customer.full_name, customer.loyalty_card_number);
                    
                    html += `
                        <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-600 hover:bg-blue-100 dark:hover:bg-blue-900 cursor-pointer search-item transition" 
                             data-cid="${customer.id}"
                             data-cname="${customer.full_name}"
                             data-ccard="${customer.loyalty_card_number || 'No Card'}"
                             data-cpoints="${customer.available_points || 0}">
                            <div class="font-semibold text-gray-900 dark:text-white">${customer.full_name}</div>
                            <div class="text-xs text-gray-600 dark:text-gray-400">
                                ${customer.loyalty_card_number || 'No Card'} | ${fmt(customer.available_points || 0)} pts
                            </div>
                        </div>
                    `;
                });
                
                results.innerHTML = html;
                results.classList.remove('hidden');
                console.log('✓ Results displayed');
                
                // Add click handlers
                document.querySelectorAll('.search-item').forEach(item => {
                    item.addEventListener('click', function() {
                        selectCustomerItem(this);
                    });
                });
                
            } else {
                console.log('✗ No results');
                results.innerHTML = '<div class="px-4 py-3 text-gray-600">No customers found</div>';
                results.classList.remove('hidden');
            }
        } catch (err) {
            console.error('✗ Error:', err);
            results.innerHTML = '<div class="px-4 py-3 text-red-600">Error: ' + err.message + '</div>';
            results.classList.remove('hidden');
        }
    }
    
    const debouncedSearch = debounceSearch(performSearch, 300);
    
    // Listen to input
    document.getElementById('customerSearch').addEventListener('input', function() {
        console.log('Input:', this.value);
        debouncedSearch(this.value);
    });
    
    // Select customer from dropdown
    function selectCustomerItem(element) {
        const customer = {
            id: element.getAttribute('data-cid'),
            full_name: element.getAttribute('data-cname'),
            loyalty_card_number: element.getAttribute('data-ccard'),
            available_points: parseFloat(element.getAttribute('data-cpoints'))
        };
        
        console.log('Selected:', customer);
        
        // Fill in customer info
        document.getElementById('customerName').textContent = customer.full_name;
        document.getElementById('customerCard').textContent = customer.loyalty_card_number;
        document.getElementById('customerPoints').textContent = fmt(customer.available_points);
        
        // Update search box and hide results
        document.getElementById('customerSearch').value = customer.full_name;
        document.getElementById('searchResults').classList.add('hidden');
        
        // Show customer info panel
        document.getElementById('noCustomer').classList.add('hidden');
        document.getElementById('customerInfo').classList.remove('hidden');
        
        selectedCustomer = customer;
        lucide.createIcons();
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const input = document.getElementById('customerSearch');
        const results = document.getElementById('searchResults');
        
        if (!input.contains(e.target) && !results.contains(e.target)) {
            results.classList.add('hidden');
        }
    });
    
    // Clear customer
    document.getElementById('clearCustomer').addEventListener('click', function() {
        selectedCustomer = null;
        selectedItemData = null;
        selectedItemType = null;
        document.getElementById('customerSearch').value = '';
        document.getElementById('customerInfo').classList.add('hidden');
        document.getElementById('noCustomer').classList.remove('hidden');
        document.getElementById('selectedItem').classList.add('hidden');
        document.getElementById('searchResults').classList.add('hidden');
    });
    
    // Select item (loyalty reward or voucher)
    function selectItem(element) {
        if (!selectedCustomer) {
            showToast('Please select a customer first', 'error');
            return;
        }
        
        // Remove previous selection
        document.querySelectorAll('.reward-card, .voucher-card').forEach(card => {
            card.classList.remove('border-blue-500', 'border-green-500', 'bg-blue-50', 'bg-green-50', 'dark:bg-blue-900/20', 'dark:bg-green-900/20');
        });
        
        // Determine item type
        const itemType = element.dataset.itemType || 'reward';
        
        // Add selection styling
        if (itemType === 'voucher') {
            element.classList.add('border-green-500', 'bg-green-50', 'dark:bg-green-900/20');
        } else {
            element.classList.add('border-blue-500', 'bg-blue-50', 'dark:bg-blue-900/20');
        }
        
        if (itemType === 'reward') {
            selectedItemData = {
                id: element.dataset.rewardId,
                name: element.dataset.rewardName,
                pointsRequired: parseFloat(element.dataset.pointsRequired),
                value: parseFloat(element.dataset.rewardValue),
                type: 'reward'
            };
            
            // Check if customer has enough points
            if (selectedCustomer.available_points < selectedItemData.pointsRequired) {
                showToast('Customer does not have enough points for this reward', 'error');
                clearSelection();
                return;
            }
            
            document.getElementById('selectedItemName').textContent = selectedItemData.name;
            document.getElementById('selectedItemDetails').innerHTML = `
                <strong>${formatNumber(selectedItemData.pointsRequired, 0)} loyalty points</strong> will be deducted<br>
                <small>Reward value: ${formatCurrency(selectedItemData.value)}</small>
            `;
        } else if (itemType === 'voucher') {
            selectedItemData = {
                id: element.dataset.voucherId,
                code: element.dataset.voucherCode,
                name: element.dataset.voucherName,
                discountValue: parseFloat(element.dataset.discountValue),
                voucherType: element.dataset.voucherType,
                type: 'voucher',
                minPurchase: parseFloat(element.dataset.minPurchase)
            };
            
            document.getElementById('selectedItemName').textContent = `${selectedItemData.name} (${selectedItemData.code})`;
            const discountText = selectedItemData.voucherType === 'percentage' 
                ? `${selectedItemData.discountValue}% discount`
                : `${formatCurrency(selectedItemData.discountValue)} discount`;
            document.getElementById('selectedItemDetails').innerHTML = `
                <strong>${discountText}</strong><br>
                <small>Voucher Code: ${selectedItemData.code}</small>
            `;
        }
        
        document.getElementById('selectedItem').classList.remove('hidden');
        lucide.createIcons();
    }
    
    // Clear selection
    function clearSelection() {
        selectedItemData = null;
        selectedItemType = null;
        document.querySelectorAll('.reward-card, .voucher-card').forEach(card => {
            card.classList.remove('border-blue-500', 'border-green-500', 'bg-blue-50', 'bg-green-50', 'dark:bg-blue-900/20', 'dark:bg-green-900/20');
        });
        document.getElementById('selectedItem').classList.add('hidden');
    }
    
    // Process redemption
    document.getElementById('redeemBtn').addEventListener('click', async function() {
        if (!selectedCustomer || !selectedItemData) {
            showToast('Please select customer and item', 'error');
            return;
        }
        
        let confirmMessage = '';
        if (selectedItemData.type === 'reward') {
            confirmMessage = `Redeem "${selectedItemData.name}" for ${formatNumber(selectedItemData.pointsRequired, 0)} loyalty points?`;
        } else {
            confirmMessage = `Redeem voucher "${selectedItemData.name}"?`;
        }
        
        if (!confirm(confirmMessage)) {
            return;
        }
        
        try {
            showLoading();
            
            const response = await fetch('../api/redemptions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    customer_id: selectedCustomer.id,
                    item_type: selectedItemData.type,
                    item_id: selectedItemData.id,
                    item_data: selectedItemData
                })
            });
            
            const data = await response.json();
            hideLoading();
            
            if (data.success) {
                showToast(data.message || 'Redemption processed successfully!', 'success');
                
                // Update customer points if loyalty redemption
                if (selectedItemData.type === 'reward') {
                    selectedCustomer.available_points -= selectedItemData.pointsRequired;
                    document.getElementById('customerPoints').textContent = fmt(selectedCustomer.available_points);
                }
                
                clearSelection();
                
                // Load and display updated redemptions without page reload
                await loadRecentRedemptions();
            } else {
                showToast(data.message || 'Error processing redemption', 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Redemption error:', error);
            showToast('Error processing redemption: ' + error.message, 'error');
        }
    });
    
    // Load recent redemptions
    async function loadRecentRedemptions() {
        try {
            const tbody = document.getElementById('redemptionsTableBody');
            if (!tbody) return;
            
            const response = await fetch('../api/redemptions-history.php');
            const data = await response.json();
            
            if (data.success && data.data && data.data.length > 0) {
                let html = '';
                data.data.forEach(r => {
                    html += `
                        <tr>
                            <td>
                                ${r.type === 'loyalty' ? 
                                    '<span class="badge badge-info">Loyalty Points</span>' : 
                                    '<span class="badge badge-success">Voucher</span>'
                                }
                            </td>
                            <td class="text-sm">${r.created_at ? new Date(r.created_at).toLocaleString() : '-'}</td>
                            <td>${escapeHtml(r.customer_name || 'Guest')}</td>
                            <td>${escapeHtml(r.description || '')}</td>
                            <td class="font-semibold">
                                ${r.type === 'loyalty' ? 
                                    formatNumber(r.amount, 0) + ' pts' : 
                                    '₱' + formatNumber(r.amount, 2)
                                }
                            </td>
                            <td>${escapeHtml(r.processed_by_name || '-')}</td>
                        </tr>
                    `;
                });
                tbody.innerHTML = html;
            } else {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-8 text-gray-500">No redemptions found</td></tr>';
            }
        } catch (err) {
            console.error('Error loading redemptions:', err);
        }
    }
    
    // Helper to escape HTML
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
    
    // Initial load
    console.log('🚀 Page initialized');
    loadRecentRedemptions();
    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
