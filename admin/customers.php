<?php
$pageTitle = "Customer Management";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../config/database.php';

// Load customers data
$page = $_GET['page'] ?? 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

try {
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers");
    $countStmt->execute();
    $totalCustomers = $countStmt->fetchColumn();
    
    // Get customers
    $stmt = $pdo->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM loyalty_cards WHERE customer_id = c.id AND status = 'active') as has_loyalty_card
        FROM customers c
        ORDER BY c.created_at DESC
        LIMIT ?, ?
    ");
    $stmt->execute([$offset, $perPage]);
    $customers = $stmt->fetchAll();
    
    $totalPages = ceil($totalCustomers / $perPage);
} catch (PDOException $e) {
    error_log("Error loading customers: " . $e->getMessage());
    $customers = [];
    $totalCustomers = 0;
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
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Customer Management</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Manage customer database and loyalty information</p>
            </div>
            <button id="addCustomerBtn" class="btn-primary flex items-center gap-2">
                <i data-lucide="user-plus" class="w-5 h-5"></i>
                <span>Add Customer</span>
            </button>
        </div>
        
        <!-- Filters -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <input 
                        type="text" 
                        id="searchInput" 
                        placeholder="Search customers..."
                        class="form-input"
                    >
                </div>
                <div>
                    <select id="statusFilter" class="form-input">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="blocked">Blocked</option>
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
        
        <!-- Customers Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Customer Code</th>
                            <th>Name</th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Loyalty Card</th>
                            <th>Available Points</th>
                            <th>Total Purchases</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="customersTableBody">
                        <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-8 text-gray-500">No customers found</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($customer['customer_code']); ?></td>
                                <td><?php echo htmlspecialchars($customer['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($customer['contact_number'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($customer['email'] ?? '-'); ?></td>
                                <td><?php echo $customer['has_loyalty_card'] ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-secondary">No</span>'; ?></td>
                                <td class="font-semibold"><?php echo number_format($customer['available_points'], 2); ?></td>
                                <td><?php echo $customer['total_purchases'] != 0 ? '₱' . number_format($customer['total_purchases'], 2) : '₱0.00'; ?></td>
                                <td>
                                    <?php if ($customer['status'] === 'active'): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php elseif ($customer['status'] === 'inactive'): ?>
                                        <span class="badge badge-secondary">Inactive</span>
                                    <?php elseif ($customer['status'] === 'blocked'): ?>
                                        <span class="badge badge-danger">Blocked</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <button onclick="viewCustomer(<?php echo $customer['id']; ?>)" class="text-blue-600 hover:text-blue-700" title="View">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </button>
                                        <button onclick="editCustomer(<?php echo $customer['id']; ?>)" class="text-green-600 hover:text-green-700" title="Edit">
                                            <i data-lucide="edit" class="w-4 h-4"></i>
                                        </button>
                                        <button onclick="deleteCustomer(<?php echo $customer['id']; ?>)" class="text-red-600 hover:text-red-700" title="Delete">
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
                        Showing <?php echo $customers ? (($page - 1) * $perPage) + 1 : 0; ?> to <?php echo min($page * $perPage, $totalCustomers); ?> of <?php echo $totalCustomers; ?> customers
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
</div>

<!-- Add/Edit Customer Modal -->
<div id="customerModal" class="modal hidden">
    <div class="modal-content w-full max-w-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white" id="modalTitle">Add Customer</h3>
            <button onclick="closeModal('customerModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="customerForm">
            <input type="hidden" id="customerId" name="customer_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">Full Name *</label>
                    <input type="text" id="fullName" name="full_name" required class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Contact Number *</label>
                    <input type="text" id="contactNumber" name="contact_number" required class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Date of Birth</label>
                    <input type="date" id="dateOfBirth" name="date_of_birth" class="form-input">
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Address</label>
                <textarea id="address" name="address" rows="3" class="form-input"></textarea>
            </div>
            
            <div class="mb-4" id="statusGroup" style="display: none;">
                <label class="form-label">Status</label>
                <select id="status" name="status" class="form-input">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="blocked">Blocked</option>
                </select>
            </div>
            
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('customerModal')" class="flex-1 btn-secondary">Cancel</button>
                <button type="submit" class="flex-1 btn-primary">Save Customer</button>
            </div>
        </form>
    </div>
</div>

<!-- View Customer Modal -->
<div id="viewCustomerModal" class="modal hidden">
    <div class="modal-content w-full max-w-4xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Customer Details</h3>
            <button onclick="closeModal('viewCustomerModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <div id="customerDetails">
            <!-- Customer details will be loaded here -->
        </div>
    </div>
</div>

<script>
    let currentPage = 1;
    let currentSearch = '';
    let currentStatus = '';
    
    // Load customers
    async function loadCustomers(page = 1) {
        currentPage = page;
        
        try {
            showLoading();
            const response = await fetch(`../api/customers.php?action=list&page=${page}&search=${currentSearch}&status=${currentStatus}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                displayCustomers(result.data.customers);
                updatePagination(result.data);
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Load customers error:', error);
            showToast('Error loading customers', 'error');
        }
    }
    
    // Display customers
    function displayCustomers(customers) {
        const tbody = document.getElementById('customersTableBody');
        
        if (customers.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-8 text-gray-500">No customers found</td></tr>';
            return;
        }
        
        tbody.innerHTML = customers.map(customer => `
            <tr>
                <td class="font-medium text-gray-900 dark:text-white">${customer.customer_code}</td>
                <td>${customer.full_name}</td>
                <td>${customer.contact_number || '-'}</td>
                <td>${customer.email || '-'}</td>
                <td>${customer.has_loyalty_card ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-secondary">No</span>'}</td>
                <td class="font-semibold">${formatNumber(customer.available_points, 2)}</td>
                <td>${formatCurrency(customer.total_purchases)}</td>
                <td>
                    ${customer.status === 'active' ? '<span class="badge badge-success">Active</span>' : ''}
                    ${customer.status === 'inactive' ? '<span class="badge badge-secondary">Inactive</span>' : ''}
                    ${customer.status === 'blocked' ? '<span class="badge badge-danger">Blocked</span>' : ''}
                </td>
                <td>
                    <div class="flex gap-2">
                        <button onclick="viewCustomer(${customer.id})" class="text-blue-600 hover:text-blue-700" title="View">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </button>
                        <button onclick="editCustomer(${customer.id})" class="text-green-600 hover:text-green-700" title="Edit">
                            <i data-lucide="edit" class="w-4 h-4"></i>
                        </button>
                        <button onclick="deleteCustomer(${customer.id})" class="text-red-600 hover:text-red-700" title="Delete">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
        
        lucide.createIcons();
    }
    
    // Update pagination
    function updatePagination(data) {
        document.getElementById('paginationInfo').textContent = 
            `Showing ${((data.page - 1) * data.per_page) + 1} to ${Math.min(data.page * data.per_page, data.total)} of ${data.total} customers`;
        
        createPagination('paginationButtons', data.total_pages, data.page, loadCustomers);
    }
    
    // Add customer
    document.getElementById('addCustomerBtn').addEventListener('click', function() {
        document.getElementById('modalTitle').textContent = 'Add Customer';
        document.getElementById('customerForm').reset();
        document.getElementById('customerId').value = '';
        document.getElementById('statusGroup').style.display = 'none';
        openModal('customerModal');
    });
    
    // Edit customer
    async function editCustomer(id) {
        try {
            showLoading();
            const response = await fetch(`../api/customers.php?action=get&id=${id}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                const customer = result.data;
                document.getElementById('modalTitle').textContent = 'Edit Customer';
                document.getElementById('customerId').value = customer.id;
                document.getElementById('fullName').value = customer.full_name;
                document.getElementById('contactNumber').value = customer.contact_number || '';
                document.getElementById('email').value = customer.email || '';
                document.getElementById('dateOfBirth').value = customer.date_of_birth || '';
                document.getElementById('address').value = customer.address || '';
                document.getElementById('status').value = customer.status;
                document.getElementById('statusGroup').style.display = 'block';
                openModal('customerModal');
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Edit customer error:', error);
            showToast('Error loading customer', 'error');
        }
    }
    
    // View customer
    async function viewCustomer(id) {
        try {
            showLoading();
            const response = await fetch(`../api/customers.php?action=get&id=${id}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                const customer = result.data;
                document.getElementById('customerDetails').innerHTML = `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <h4 class="font-semibold text-gray-900 dark:text-white mb-4">Personal Information</h4>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Customer Code</p>
                                    <p class="font-semibold">${customer.customer_code}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Full Name</p>
                                    <p class="font-semibold">${customer.full_name}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Contact Number</p>
                                    <p class="font-semibold">${customer.contact_number || '-'}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Email</p>
                                    <p class="font-semibold">${customer.email || '-'}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Address</p>
                                    <p class="font-semibold">${customer.address || '-'}</p>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <h4 class="font-semibold text-gray-900 dark:text-white mb-4">Loyalty Information</h4>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Loyalty Card</p>
                                    <p class="font-semibold">${customer.loyalty_card_number || 'No card'}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Available Points</p>
                                    <p class="text-2xl font-bold text-blue-600">${formatNumber(customer.available_points, 2)}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Total Points Earned</p>
                                    <p class="font-semibold">${formatNumber(customer.total_points_earned, 2)}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Total Points Redeemed</p>
                                    <p class="font-semibold">${formatNumber(customer.total_points_redeemed, 2)}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-6">
                        <h4 class="font-semibold text-gray-900 dark:text-white mb-4">Purchase Statistics</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4">
                                <p class="text-sm text-gray-600 dark:text-gray-400">Total Purchases</p>
                                <p class="text-xl font-bold text-blue-600">${formatCurrency(customer.total_purchases)}</p>
                            </div>
                            <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-4">
                                <p class="text-sm text-gray-600 dark:text-gray-400">Total Transactions</p>
                                <p class="text-xl font-bold text-green-600">${customer.total_transactions}</p>
                            </div>
                            <div class="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4">
                                <p class="text-sm text-gray-600 dark:text-gray-400">Member Since</p>
                                <p class="text-xl font-bold text-purple-600">${formatDate(customer.created_at)}</p>
                            </div>
                        </div>
                    </div>
                `;
                openModal('viewCustomerModal');
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('View customer error:', error);
            showToast('Error loading customer details', 'error');
        }
    }
    
    // Delete customer
    async function deleteCustomer(id) {
        if (!confirmAction('Are you sure you want to delete this customer? This action cannot be undone.')) {
            return;
        }
        
        try {
            showLoading();
            const response = await fetch('../api/customers.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ customer_id: id })
            });
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showToast('Customer deleted successfully', 'success');
                loadCustomers(currentPage);
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Delete customer error:', error);
            showToast('Error deleting customer', 'error');
        }
    }
    
    // Form submission
    document.getElementById('customerForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        const customerId = document.getElementById('customerId').value;
        const action = customerId ? 'update' : 'create';
        
        try {
            showLoading();
            const response = await fetch(`../api/customers.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showToast(result.message, 'success');
                closeModal('customerModal');
                loadCustomers(currentPage);
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Form submission error:', error);
            showToast('Error saving customer', 'error');
        }
    });
    
    // Search
    document.getElementById('searchBtn').addEventListener('click', function() {
        currentSearch = document.getElementById('searchInput').value;
        currentStatus = document.getElementById('statusFilter').value;
        loadCustomers(1);
    });
    
    // Enter key on search
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            document.getElementById('searchBtn').click();
        }
    });
    
    // Export
    document.getElementById('exportBtn').addEventListener('click', async function() {
        try {
            showLoading();
            const response = await fetch(`../api/customers.php?action=list&per_page=10000&search=${currentSearch}&status=${currentStatus}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                const data = result.data.customers.map(c => ({
                    'Customer Code': c.customer_code,
                    'Name': c.full_name,
                    'Contact': c.contact_number,
                    'Email': c.email,
                    'Available Points': c.available_points,
                    'Total Purchases': c.total_purchases,
                    'Status': c.status
                }));
                exportToCSV(data, 'customers_' + new Date().toISOString().split('T')[0]);
            }
        } catch (error) {
            hideLoading();
            console.error('Export error:', error);
            showToast('Error exporting data', 'error');
        }
    });
    
    // Initial load
    loadCustomers();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
