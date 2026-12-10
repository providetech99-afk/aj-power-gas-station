<?php
$pageTitle = "Voucher Management";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../config/database.php';

// Load vouchers data
$page = $_GET['page'] ?? 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

try {
    // Get statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM vouchers");
    $stmt->execute();
    $totalVouchers = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM vouchers WHERE status = 'active'");
    $stmt->execute();
    $activeVouchers = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT SUM(times_redeemed) as total FROM vouchers");
    $stmt->execute();
    $result = $stmt->fetch();
    $totalRedeemed = $result['total'] ?? 0;
    
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM vouchers");
    $countStmt->execute();
    $totalCount = $countStmt->fetchColumn();
    
    // Get vouchers
    $stmt = $pdo->prepare("
        SELECT v.*, 
               COUNT(DISTINCT cv.id) as times_assigned, 
               COUNT(DISTINCT vr.id) as times_redeemed
        FROM vouchers v
        LEFT JOIN customer_vouchers cv ON v.id = cv.voucher_id
        LEFT JOIN voucher_redemptions vr ON v.id = vr.voucher_id
        GROUP BY v.id
        ORDER BY v.created_at DESC
        LIMIT ?, ?
    ");
    $stmt->execute([$offset, $perPage]);
    $vouchers = $stmt->fetchAll();
    
    $totalPages = ceil($totalCount / $perPage);
} catch (PDOException $e) {
    error_log("Error loading vouchers: " . $e->getMessage());
    $vouchers = [];
    $totalVouchers = 0;
    $activeVouchers = 0;
    $totalRedeemed = 0;
    $totalCount = 0;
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
        <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Voucher Management</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Create and manage discount vouchers</p>
            </div>
            <button id="createVoucherBtn" class="btn-primary flex items-center gap-2">
                <i data-lucide="ticket" class="w-5 h-5"></i>
                <span>Create Voucher</span>
            </button>
        </div>
        
        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Vouchers</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="totalVouchers"><?php echo $totalVouchers; ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="ticket" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Active Vouchers</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="activeVouchers"><?php echo $activeVouchers; ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Redeemed</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="totalRedeemed"><?php echo $totalRedeemed; ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="gift" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Inactive/Expired</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="inactiveVouchers"><?php echo $totalVouchers - $activeVouchers; ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-red-100 dark:bg-red-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-6 h-6 text-red-600 dark:text-red-400"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="mb-6">
            <div class="flex border-b border-gray-200 dark:border-gray-700 gap-8">
                <button onclick="switchTab('vouchers-tab')" class="tab-button active pb-4 font-semibold border-b-2 border-blue-600">
                    <i data-lucide="list" class="w-4 h-4 inline mr-2"></i>
                    Vouchers
                </button>
                <button onclick="switchTab('assigned-tab')" class="tab-button pb-4 font-semibold border-b-2 border-transparent hover:border-gray-300">
                    <i data-lucide="user-check" class="w-4 h-4 inline mr-2"></i>
                    Assigned
                </button>
                <button onclick="switchTab('redemptions-tab')" class="tab-button pb-4 font-semibold border-b-2 border-transparent hover:border-gray-300">
                    <i data-lucide="check-square" class="w-4 h-4 inline mr-2"></i>
                    Redemptions
                </button>
            </div>
        </div>
        
        <!-- Vouchers Tab -->
        <div id="vouchers-tab" class="tab-content">
            <!-- Filters -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <input 
                            type="text" 
                            id="searchInput" 
                            placeholder="Search by code or name..."
                            class="form-input"
                        >
                    </div>
                    <div>
                        <select id="statusFilter" class="form-input">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <button id="searchBtn" class="w-full btn-primary">
                            <i data-lucide="search" class="w-4 h-4 inline mr-2"></i>
                            Search
                        </button>
                    </div>
                    <div>
                        <button id="exportBtn" class="w-full btn-secondary">
                            <i data-lucide="download" class="w-4 h-4 inline mr-2"></i>
                            Export
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Vouchers Table -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="data-table w-full">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Discount Value</th>
                                <th>Valid Until</th>
                                <th>Assigned</th>
                                <th>Redeemed</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="vouchersTableBody">
                            <?php if (empty($vouchers)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-8 text-gray-500">No vouchers found</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($vouchers as $v): ?>
                                <tr>
                                    <td class="font-medium text-blue-600"><?php echo htmlspecialchars($v['voucher_code']); ?></td>
                                    <td><?php echo htmlspecialchars($v['voucher_name']); ?></td>
                                    <td><span class="badge badge-info"><?php echo str_replace('_', ' ', htmlspecialchars($v['voucher_type'])); ?></span></td>
                                    <td>
                                        <?php echo $v['voucher_type'] === 'percentage' ? htmlspecialchars($v['discount_value']) . '%' : '₱' . number_format($v['discount_value'], 2); ?>
                                    </td>
                                    <td><?php echo $v['valid_until'] ? date('M d, Y', strtotime($v['valid_until'])) : 'No expiry'; ?></td>
                                    <td><strong><?php echo $v['times_assigned'] ?? 0; ?></strong></td>
                                    <td><strong><?php echo $v['times_redeemed'] ?? 0; ?></strong></td>
                                    <td>
                                        <?php if ($v['status'] === 'active'): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="flex gap-2">
                                            <button onclick="editVoucher(<?php echo $v['id']; ?>, '<?php echo htmlspecialchars($v['voucher_code']); ?>', '<?php echo htmlspecialchars($v['voucher_name']); ?>', '<?php echo htmlspecialchars($v['voucher_type']); ?>', <?php echo $v['discount_value']; ?>, <?php echo $v['minimum_purchase']; ?>, <?php echo $v['maximum_discount']; ?>, '<?php echo $v['valid_from']; ?>', '<?php echo $v['valid_until']; ?>', <?php echo $v['usage_limit']; ?>)" class="text-yellow-600 hover:text-yellow-700" title="Edit">
                                                <i data-lucide="edit" class="w-4 h-4"></i>
                                            </button>
                                            <button onclick="deleteVoucher(<?php echo $v['id']; ?>)" class="text-red-600 hover:text-red-700" title="Delete">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex justify-between items-center">
                        <div class="text-sm text-gray-600 dark:text-gray-400" id="paginationInfo">
                            Showing <?php echo $vouchers ? (($page - 1) * $perPage) + 1 : 0; ?> to <?php echo min($page * $perPage, $totalCount); ?> of <?php echo $totalCount; ?> vouchers
                        </div>
                        <div class="flex gap-2" id="paginationButtons">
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
        
        <!-- Assigned Tab -->
        <div id="assigned-tab" class="tab-content hidden">
            <!-- Filters -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <select id="assignmentCustomerFilter" class="form-input">
                            <option value="">Select Customer...</option>
                        </select>
                    </div>
                    <div>
                        <button id="loadAssignmentsBtn" class="w-full btn-primary">
                            <i data-lucide="refresh-cw" class="w-4 h-4 inline mr-2"></i>
                            Load
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Assignments Table -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="data-table w-full">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Voucher Code</th>
                                <th>Voucher Name</th>
                                <th>Type</th>
                                <th>Assigned Date</th>
                                <th>Times Used</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="assignmentsTableBody">
                            <tr>
                                <td colspan="8" class="text-center py-8 text-gray-500">
                                    Select a customer and click Load to view assignments
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Redemptions Tab -->
        <div id="redemptions-tab" class="tab-content hidden">
            <!-- Filters -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <select id="redemptionVoucherFilter" class="form-input">
                            <option value="">All Vouchers</option>
                        </select>
                    </div>
                    <div>
                        <select id="redemptionCustomerFilter" class="form-input">
                            <option value="">All Customers</option>
                        </select>
                    </div>
                    <div>
                        <button id="loadRedemptionsBtn" class="w-full btn-primary">
                            <i data-lucide="search" class="w-4 h-4 inline mr-2"></i>
                            Search
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Redemptions Table -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="data-table w-full">
                        <thead>
                            <tr>
                                <th>Voucher Code</th>
                                <th>Customer</th>
                                <th>Sale ID</th>
                                <th>Discount Applied</th>
                                <th>Redeemed Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="redemptionsTableBody">
                            <tr>
                                <td colspan="6" class="text-center py-8">
                                    <div class="spinner mx-auto"></div>
                                    <p class="text-gray-500 mt-2">Loading redemptions...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex justify-between items-center">
                        <div class="text-sm text-gray-600 dark:text-gray-400" id="redemptionsPaginationInfo">
                            Showing 0 of 0 redemptions
                        </div>
                        <div class="flex gap-2" id="redemptionsPaginationButtons"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create/Edit Voucher Modal -->
<div id="voucherModal" class="modal hidden">
    <div class="modal-content w-full max-w-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                <span id="modalTitle">Create Voucher</span>
            </h3>
            <button onclick="closeModal('voucherModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="voucherForm">
            <input type="hidden" id="voucherId">
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">Voucher Code *</label>
                    <input type="text" id="voucherCode" required class="form-input" placeholder="e.g., SUMMER20">
                </div>
                <div>
                    <label class="form-label">Voucher Name *</label>
                    <input type="text" id="voucherName" required class="form-input" placeholder="e.g., Summer Sale 20% Off">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">Voucher Type *</label>
                    <select id="voucherType" required class="form-input">
                        <option value="">Select Type</option>
                        <option value="fixed_amount">Fixed Amount Discount</option>
                        <option value="percentage">Percentage Discount</option>
                        <option value="fuel_discount">Fuel-Specific Discount</option>
                        <option value="store_discount">Store Product Discount</option>
                        <option value="free_product">Free Product</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Discount Value *</label>
                    <input type="number" id="discountValue" required min="0" step="0.01" class="form-input" placeholder="Amount or percentage">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">Minimum Purchase</label>
                    <input type="number" id="minimumPurchase" min="0" step="0.01" class="form-input" placeholder="0">
                </div>
                <div>
                    <label class="form-label">Maximum Discount Cap</label>
                    <input type="number" id="maximumDiscount" min="0" step="0.01" class="form-input" placeholder="0 for unlimited">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">Valid From</label>
                    <input type="date" id="validFrom" class="form-input">
                </div>
                <div>
                    <label class="form-label">Valid Until</label>
                    <input type="date" id="validUntil" class="form-input">
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Usage Limit (0 for unlimited)</label>
                <input type="number" id="usageLimit" min="0" class="form-input" placeholder="0">
            </div>
            
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('voucherModal')" class="flex-1 btn-secondary">Cancel</button>
                <button type="submit" class="flex-1 btn-primary">Save Voucher</button>
            </div>
        </form>
    </div>
</div>

<!-- Assign Voucher Modal -->
<div id="assignVoucherModal" class="modal hidden">
    <div class="modal-content w-full max-w-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Assign Voucher</h3>
            <button onclick="closeModal('assignVoucherModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="assignVoucherForm">
            <input type="hidden" id="assignVoucherId">
            
            <div class="mb-4">
                <label class="form-label">Select Customer *</label>
                <select id="assignCustomerId" required class="form-input">
                    <option value="">Choose a customer</option>
                </select>
            </div>
            
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('assignVoucherModal')" class="flex-1 btn-secondary">Cancel</button>
                <button type="submit" class="flex-1 btn-primary">Assign</button>
            </div>
        </form>
    </div>
</div>

<!-- View Details Modal -->
<div id="detailsModal" class="modal hidden">
    <div class="modal-content w-full max-w-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Voucher Details</h3>
            <button onclick="closeModal('detailsModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <div id="detailsContent" class="text-sm text-gray-700 dark:text-gray-300 space-y-3"></div>
        
        <div class="mt-6 flex gap-2">
            <button onclick="closeModal('detailsModal')" class="flex-1 btn-secondary">Close</button>
            <button id="editDetailBtn" onclick="editFromDetails()" class="flex-1 btn-primary">Edit</button>
        </div>
    </div>
</div>

<script>
    let currentPage = 1;
    let currentSearch = '';
    let currentStatus = '';
    let currentRedemptionPage = 1;
    
    // Tab switching
    function switchTab(tabName) {
        // Hide all tabs
        document.querySelectorAll('.tab-content').forEach(tab => tab.classList.add('hidden'));
        
        // Remove active state from buttons
        document.querySelectorAll('.tab-button').forEach(btn => {
            btn.classList.remove('border-blue-600');
            btn.classList.add('border-transparent');
        });
        
        // Show selected tab
        document.getElementById(tabName).classList.remove('hidden');
        
        // Add active state to button
        event.target.closest('.tab-button').classList.add('border-blue-600');
        event.target.closest('.tab-button').classList.remove('border-transparent');
        
        // Load data for specific tabs
        if (tabName === 'assigned-tab') {
            loadAssignmentCustomers();
        } else if (tabName === 'redemptions-tab') {
            loadRedemptionFilters();
            loadRedemptions();
        }
    }
    
    // Load statistics
    async function loadStatistics() {
        try {
            const response = await fetch(`../api/vouchers.php?action=list&per_page=10000&_t=${Date.now()}`);
            const result = await response.json();
            
            if (result.success) {
                const vouchers = result.data.vouchers;
                const total = vouchers.length;
                const active = vouchers.filter(v => v.status === 'active').length;
                const redeemed = vouchers.reduce((sum, v) => sum + parseInt(v.times_redeemed || 0), 0);
                const inactive = total - active;
                
                document.getElementById('totalVouchers').textContent = total;
                document.getElementById('activeVouchers').textContent = active;
                document.getElementById('totalRedeemed').textContent = redeemed;
                document.getElementById('inactiveVouchers').textContent = inactive;
            }
        } catch (error) {
            console.error('Load statistics error:', error);
        }
    }
    
    // Load vouchers
    async function loadVouchers(page = 1) {
        currentPage = page;
        
        try {
            showLoading();
            const response = await fetch(`../api/vouchers.php?action=list&page=${page}&search=${currentSearch}&status=${currentStatus}&_t=${Date.now()}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                displayVouchers(result.data.vouchers);
                updateVoucherPagination(result.data);
            } else {
                console.error('API Error:', result);
                showToast(result.message || 'Error loading vouchers', 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Load vouchers error:', error);
            console.error('Error details:', error.message);
            showToast('Error loading vouchers: ' + error.message, 'error');
        }
    }
    
    // Display vouchers
    function displayVouchers(vouchers) {
        const tbody = document.getElementById('vouchersTableBody');
        
        if (vouchers.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-8 text-gray-500">No vouchers found</td></tr>';
            return;
        }
        
        tbody.innerHTML = vouchers.map(v => `
            <tr>
                <td class="font-medium text-blue-600">${v.voucher_code}</td>
                <td>${v.voucher_name}</td>
                <td><span class="badge badge-info">${v.voucher_type.replace(/_/g, ' ')}</span></td>
                <td>
                    ${v.voucher_type === 'percentage' ? v.discount_value + '%' : '₱' + formatNumber(v.discount_value, 2)}
                </td>
                <td>${v.valid_until ? formatDate(v.valid_until) : 'No expiry'}</td>
                <td><strong>${v.times_assigned || 0}</strong></td>
                <td><strong>${v.times_redeemed || 0}</strong></td>
                <td>
                    ${v.status === 'active' ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>'}
                </td>
                <td>
                    <div class="flex gap-2">
                        <button onclick="viewVoucherDetails(${v.id})" class="text-blue-600 hover:text-blue-700" title="View Details">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </button>
                        <button onclick="assignVoucherToCustomer(${v.id})" class="text-green-600 hover:text-green-700" title="Assign">
                            <i data-lucide="user-plus" class="w-4 h-4"></i>
                        </button>
                        <button onclick="editVoucher(${v.id}, '${v.voucher_code}', '${v.voucher_name}', '${v.voucher_type}', ${v.discount_value}, ${v.minimum_purchase}, ${v.maximum_discount}, '${v.valid_from}', '${v.valid_until}', ${v.usage_limit})" class="text-yellow-600 hover:text-yellow-700" title="Edit">
                            <i data-lucide="edit" class="w-4 h-4"></i>
                        </button>
                        <button onclick="deleteVoucher(${v.id})" class="text-red-600 hover:text-red-700" title="Delete">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
        
        lucide.createIcons();
    }
    
    // Update pagination
    function updateVoucherPagination(data) {
        document.getElementById('paginationInfo').textContent = 
            `Showing ${((data.page - 1) * data.per_page) + 1} to ${Math.min(data.page * data.per_page, data.total)} of ${data.total} vouchers`;
        
        createPagination('paginationButtons', data.total_pages, data.page, loadVouchers);
    }
    
    // Create/Edit voucher
    document.getElementById('createVoucherBtn').addEventListener('click', function() {
        document.getElementById('voucherId').value = '';
        document.getElementById('modalTitle').textContent = 'Create Voucher';
        document.getElementById('voucherForm').reset();
        openModal('voucherModal');
    });
    
    function editVoucher(voucherId, code, name, type, value, minPurchase, maxDiscount, validFrom, validUntil, usageLimit) {
        document.getElementById('voucherId').value = voucherId;
        document.getElementById('modalTitle').textContent = 'Edit Voucher';
        document.getElementById('voucherCode').value = code;
        document.getElementById('voucherName').value = name;
        document.getElementById('voucherType').value = type;
        document.getElementById('discountValue').value = value;
        document.getElementById('minimumPurchase').value = minPurchase;
        document.getElementById('maximumDiscount').value = maxDiscount;
        document.getElementById('validFrom').value = validFrom;
        document.getElementById('validUntil').value = validUntil;
        document.getElementById('usageLimit').value = usageLimit;
        openModal('voucherModal');
    }
    
    function editFromDetails() {
        const voucherId = document.getElementById('voucherId').value;
        // Fetch and populate the form with current values
        fetch(`../api/vouchers.php?action=get&voucher_id=${voucherId}`)
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    const v = result.data;
                    editVoucher(voucherId, v.voucher_code, v.voucher_name, v.voucher_type, v.discount_value, v.minimum_purchase, v.maximum_discount, v.valid_from, v.valid_until, v.usage_limit);
                    closeModal('detailsModal');
                }
            })
            .catch(e => console.error(e));
    }
    
    document.getElementById('voucherForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const voucherId = document.getElementById('voucherId').value;
        const isEdit = !!voucherId;
        
        const data = {
            voucher_code: document.getElementById('voucherCode').value,
            voucher_name: document.getElementById('voucherName').value,
            voucher_type: document.getElementById('voucherType').value,
            discount_value: parseFloat(document.getElementById('discountValue').value),
            minimum_purchase: parseFloat(document.getElementById('minimumPurchase').value) || 0,
            maximum_discount: parseFloat(document.getElementById('maximumDiscount').value) || 0,
            valid_from: document.getElementById('validFrom').value || null,
            valid_until: document.getElementById('validUntil').value || null,
            usage_limit: parseInt(document.getElementById('usageLimit').value) || 0
        };
        
        if (isEdit) {
            data.voucher_id = voucherId;
        }
        
        try {
            showLoading();
            const response = await fetch(`../api/vouchers.php?action=${isEdit ? 'update' : 'create'}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showToast(`Voucher ${isEdit ? 'updated' : 'created'} successfully!`, 'success');
                closeModal('voucherModal');
                loadVouchers(currentPage);
                loadStatistics();
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Error:', error);
            showToast('Error saving voucher', 'error');
        }
    });
    
    // Delete voucher
    function deleteVoucher(voucherId) {
        if (confirm('Are you sure you want to delete this voucher?')) {
            fetch(`../api/vouchers.php?action=delete`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ voucher_id: voucherId })
            })
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    showToast('Voucher deleted successfully', 'success');
                    loadVouchers(currentPage);
                    loadStatistics();
                } else {
                    showToast(result.message, 'error');
                }
            })
            .catch(e => {
                console.error(e);
                showToast('Error deleting voucher', 'error');
            });
        }
    }
    
    // View voucher details
    function viewVoucherDetails(voucherId) {
        fetch(`../api/vouchers.php?action=get&voucher_id=${voucherId}&_t=${Date.now()}`)
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    const v = result.data;
                    document.getElementById('voucherId').value = voucherId;
                    
                    let html = `
                        <div><strong>Code:</strong> ${v.voucher_code}</div>
                        <div><strong>Name:</strong> ${v.voucher_name}</div>
                        <div><strong>Type:</strong> ${v.voucher_type.replace(/_/g, ' ')}</div>
                        <div><strong>Discount:</strong> ${v.voucher_type === 'percentage' ? v.discount_value + '%' : '₱' + formatNumber(v.discount_value, 2)}</div>
                        <div><strong>Min Purchase:</strong> ₱${formatNumber(v.minimum_purchase, 2)}</div>
                        <div><strong>Max Discount Cap:</strong> ${v.maximum_discount > 0 ? '₱' + formatNumber(v.maximum_discount, 2) : 'None'}</div>
                        <div><strong>Valid From:</strong> ${v.valid_from || 'N/A'}</div>
                        <div><strong>Valid Until:</strong> ${v.valid_until || 'No expiry'}</div>
                        <div><strong>Usage Limit:</strong> ${v.usage_limit > 0 ? v.usage_limit : 'Unlimited'}</div>
                        <div><strong>Times Assigned:</strong> ${v.times_assigned}</div>
                        <div><strong>Times Redeemed:</strong> ${v.times_redeemed}</div>
                        <div><strong>Status:</strong> <span class="badge ${v.status === 'active' ? 'badge-success' : 'badge-secondary'}">${v.status}</span></div>
                    `;
                    
                    document.getElementById('detailsContent').innerHTML = html;
                    openModal('detailsModal');
                }
            })
            .catch(e => console.error(e));
    }
    
    // Assign voucher to customer
    function assignVoucherToCustomer(voucherId) {
        document.getElementById('assignVoucherId').value = voucherId;
        
        // Load customers
        fetch(`../api/customers.php?action=list&per_page=1000&status=active&_t=${Date.now()}`)
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    const select = document.getElementById('assignCustomerId');
                    select.innerHTML = '<option value="">Choose a customer</option>';
                    result.data.customers.forEach(c => {
                        select.innerHTML += `<option value="${c.id}">${c.full_name}</option>`;
                    });
                    openModal('assignVoucherModal');
                }
            })
            .catch(e => console.error(e));
    }
    
    document.getElementById('assignVoucherForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const voucherId = document.getElementById('assignVoucherId').value;
        const customerId = document.getElementById('assignCustomerId').value;
        
        if (!customerId) {
            showToast('Please select a customer', 'error');
            return;
        }
        
        try {
            showLoading();
            const response = await fetch('../api/vouchers.php?action=assign', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ customer_id: customerId, voucher_id: voucherId })
            });
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showToast('Voucher assigned successfully!', 'success');
                closeModal('assignVoucherModal');
                loadVouchers(currentPage);
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Error:', error);
            showToast('Error assigning voucher', 'error');
        }
    });
    
    // Load assignment customers
    async function loadAssignmentCustomers() {
        try {
            const response = await fetch(`../api/customers.php?action=list&per_page=1000&status=active&_t=${Date.now()}`);
            const result = await response.json();
            
            if (result.success) {
                const select = document.getElementById('assignmentCustomerFilter');
                select.innerHTML = '<option value="">All Customers</option>';
                result.data.customers.forEach(c => {
                    select.innerHTML += `<option value="${c.id}">${c.full_name}</option>`;
                });
            }
        } catch (error) {
            console.error('Load customers error:', error);
        }
    }
    
    // Load assigned vouchers
    document.getElementById('loadAssignmentsBtn').addEventListener('click', async function() {
        const customerId = document.getElementById('assignmentCustomerFilter').value;
        
        if (!customerId) {
            showToast('Please select a customer', 'error');
            return;
        }
        
        try {
            showLoading();
            const response = await fetch(`../api/vouchers.php?action=get_assigned&customer_id=${customerId}&_t=${Date.now()}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                displayAssignments(result.data.vouchers);
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Error:', error);
            showToast('Error loading assignments', 'error');
        }
    });
    
    // Display assignments
    function displayAssignments(vouchers) {
        const tbody = document.getElementById('assignmentsTableBody');
        const customerId = document.getElementById('assignmentCustomerFilter').value;
        
        if (vouchers.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-8 text-gray-500">No assignments found</td></tr>';
            lucide.createIcons();
            return;
        }
        
        // Get customer name from API
        fetch(`../api/customers.php?action=get&customer_id=${customerId}`)
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    const customerName = result.data.full_name;
                    tbody.innerHTML = vouchers.map(v => `
                        <tr>
                            <td>${customerName}</td>
                            <td class="font-medium text-blue-600">${v.voucher_code}</td>
                            <td>${v.voucher_name}</td>
                            <td><span class="badge badge-info">${v.voucher_type.replace(/_/g, ' ')}</span></td>
                            <td>${formatDate(v.assigned_date)}</td>
                            <td><strong>${v.times_used}</strong></td>
                            <td>
                                ${new Date(v.valid_until) > new Date() ? '<span class="badge badge-success">Valid</span>' : '<span class="badge badge-danger">Expired</span>'}
                            </td>
                            <td>
                                <button onclick="removeAssignment(${v.assignment_id})" class="text-red-600 hover:text-red-700" title="Remove">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </td>
                        </tr>
                    `).join('');
                    lucide.createIcons();
                }
            });
    }
    
    // Remove assignment
    function removeAssignment(assignmentId) {
        if (confirm('Remove this assignment?')) {
            // Note: You may need to add a remove_assignment action to the API
            showToast('Assignment removal feature coming soon', 'info');
        }
    }
    
    // Load redemption filters
    async function loadRedemptionFilters() {
        try {
            // Load vouchers filter
            const vouchersResponse = await fetch(`../api/vouchers.php?action=list&per_page=1000&_t=${Date.now()}`);
            const vouchersResult = await vouchersResponse.json();
            
            if (vouchersResult.success) {
                const voucherSelect = document.getElementById('redemptionVoucherFilter');
                voucherSelect.innerHTML = '<option value="">All Vouchers</option>';
                vouchersResult.data.vouchers.forEach(v => {
                    voucherSelect.innerHTML += `<option value="${v.id}">${v.voucher_code} - ${v.voucher_name}</option>`;
                });
            }
            
            // Load customers filter
            const customersResponse = await fetch(`../api/customers.php?action=list&per_page=1000&status=active&_t=${Date.now()}`);
            const customersResult = await customersResponse.json();
            
            if (customersResult.success) {
                const customerSelect = document.getElementById('redemptionCustomerFilter');
                customerSelect.innerHTML = '<option value="">All Customers</option>';
                customersResult.data.customers.forEach(c => {
                    customerSelect.innerHTML += `<option value="${c.id}">${c.full_name}</option>`;
                });
            }
        } catch (error) {
            console.error('Load redemption filters error:', error);
        }
    }
    
    // Load redemptions
    async function loadRedemptions(page = 1) {
        currentRedemptionPage = page;
        
        try {
            showLoading();
            const voucherId = document.getElementById('redemptionVoucherFilter').value;
            const customerId = document.getElementById('redemptionCustomerFilter').value;
            
            let url = `../api/vouchers.php?action=get_redemptions&page=${page}&_t=${Date.now()}`;
            if (voucherId) url += `&voucher_id=${voucherId}`;
            if (customerId) url += `&customer_id=${customerId}`;
            
            const response = await fetch(url);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                displayRedemptions(result.data.redemptions);
                updateRedemptionPagination(result.data);
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Error:', error);
            showToast('Error loading redemptions', 'error');
        }
    }
    
    // Display redemptions
    function displayRedemptions(redemptions) {
        const tbody = document.getElementById('redemptionsTableBody');
        
        if (redemptions.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-8 text-gray-500">No redemptions found</td></tr>';
            return;
        }
        
        tbody.innerHTML = redemptions.map(r => `
            <tr>
                <td class="font-medium text-blue-600">${r.voucher_code}</td>
                <td>${r.customer_name || 'N/A'}</td>
                <td>${r.sale_id || 'N/A'}</td>
                <td>₱${formatNumber(r.discount_amount, 2)}</td>
                <td>${formatDate(r.redemption_date)}</td>
                <td><span class="badge badge-success">Redeemed</span></td>
            </tr>
        `).join('');
        
        lucide.createIcons();
    }
    
    // Update redemption pagination
    function updateRedemptionPagination(data) {
        document.getElementById('redemptionsPaginationInfo').textContent = 
            `Showing ${((data.page - 1) * data.per_page) + 1} to ${Math.min(data.page * data.per_page, data.total)} of ${data.total} redemptions`;
        
        createPagination('redemptionsPaginationButtons', data.total_pages, data.page, loadRedemptions);
    }
    
    // Search
    document.getElementById('searchBtn').addEventListener('click', function() {
        currentSearch = document.getElementById('searchInput').value;
        currentStatus = document.getElementById('statusFilter').value;
        loadVouchers(1);
    });
    
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') document.getElementById('searchBtn').click();
    });
    
    document.getElementById('loadRedemptionsBtn').addEventListener('click', function() {
        loadRedemptions(1);
    });
    
    // Export
    document.getElementById('exportBtn').addEventListener('click', async function() {
        try {
            showLoading();
            const response = await fetch(`../api/vouchers.php?action=list&per_page=10000&search=${currentSearch}&status=${currentStatus}&_t=${Date.now()}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                const data = result.data.vouchers.map(v => ({
                    'Code': v.voucher_code,
                    'Name': v.voucher_name,
                    'Type': v.voucher_type,
                    'Discount': v.discount_value,
                    'Min Purchase': v.minimum_purchase,
                    'Valid From': v.valid_from || 'N/A',
                    'Valid Until': v.valid_until || 'No expiry',
                    'Assigned': v.times_assigned,
                    'Redeemed': v.times_redeemed,
                    'Status': v.status
                }));
                exportToCSV(data, 'vouchers_' + new Date().toISOString().split('T')[0]);
            }
        } catch (error) {
            hideLoading();
            console.error('Export error:', error);
            showToast('Error exporting data', 'error');
        }
    });
    
    // Initial load with DOM ready check
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                loadVouchers();
                loadStatistics();
                loadAssignmentCustomers();
                loadRedemptionFilters();
            }, 100);
        });
    } else {
        // DOM already loaded
        setTimeout(function() {
            loadVouchers();
            loadStatistics();
            loadAssignmentCustomers();
            loadRedemptionFilters();
        }, 100);
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
