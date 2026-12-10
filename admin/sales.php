<?php
$pageTitle = "Sales Management";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Ensure only admin can access
requireAdminRole();

// Get cashiers for filter
try {
    $stmt = $pdo->query("SELECT id, full_name FROM users WHERE role_id IN (SELECT id FROM roles WHERE role_name IN ('Administrator', 'Cashier')) AND status = 'active' ORDER BY full_name");
    $cashiers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Sales Page Error: " . $e->getMessage());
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
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Sales Management</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">View and manage all sales transactions</p>
        </div>
        
        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Sales</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="totalSales">₱0.00</h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="trending-up" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Transactions</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="totalTransactions">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="receipt" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Average Sale</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="avgSale">₱0.00</h3>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="bar-chart-2" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Voided</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="voidedCount">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-red-100 dark:bg-red-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-6 h-6 text-red-600 dark:text-red-400"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="form-label">From Date</label>
                    <input type="date" id="dateFrom" value="<?php echo date('Y-m-d'); ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label">To Date</label>
                    <input type="date" id="dateTo" value="<?php echo date('Y-m-d'); ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label">Cashier</label>
                    <select id="cashierFilter" class="form-input">
                        <option value="">All Cashiers</option>
                        <?php foreach ($cashiers as $cashier): ?>
                        <option value="<?php echo $cashier['id']; ?>"><?php echo $cashier['full_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Status</label>
                    <select id="statusFilter" class="form-input">
                        <option value="">All Status</option>
                        <option value="completed">Completed</option>
                        <option value="voided">Voided</option>
                        <option value="returned">Returned</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button id="searchBtn" class="w-full btn-primary">
                        <i data-lucide="search" class="w-4 h-4 inline mr-2"></i>
                        Search
                    </button>
                </div>
                <div class="flex items-end">
                    <button id="exportBtn" class="w-full btn-secondary">
                        <i data-lucide="download" class="w-4 h-4 inline mr-2"></i>
                        Export
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Sales Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>Transaction No.</th>
                            <th>Customer</th>
                            <th>Cashier</th>
                            <th>Payment Method</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="salesTableBody">
                        <tr>
                            <td colspan="8" class="text-center py-8">
                                <div class="spinner mx-auto"></div>
                                <p class="text-gray-500 mt-2">Loading sales...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                <div class="flex justify-between items-center">
                    <div class="text-sm text-gray-600 dark:text-gray-400" id="paginationInfo">
                        Showing 0 of 0 sales
                    </div>
                    <div class="flex gap-2" id="paginationButtons"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Void Sale Modal -->
<div id="voidModal" class="modal hidden">
    <div class="modal-content w-full max-w-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Void Transaction</h3>
            <button onclick="closeModal('voidModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="voidForm">
            <input type="hidden" id="voidSaleId">
            
            <div class="mb-4 p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                <p class="text-sm text-yellow-800 dark:text-yellow-400">
                    <strong>Warning:</strong> Voiding this transaction will reverse all inventory and loyalty point changes.
                </p>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Transaction Number</label>
                <input type="text" id="voidTransactionNumber" readonly class="form-input bg-gray-100">
            </div>
            
            <div class="mb-4">
                <label class="form-label">Reason for Voiding *</label>
                <textarea id="voidReason" required rows="3" class="form-input" placeholder="Enter reason for voiding this transaction..."></textarea>
            </div>
            
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('voidModal')" class="flex-1 btn-secondary">Cancel</button>
                <button type="submit" class="flex-1 btn-danger">Void Transaction</button>
            </div>
        </form>
    </div>
</div>

<script>
    let currentPage = 1;
    let currentFilters = {};
    
    // Load sales
    async function loadSales(page = 1) {
        currentPage = page;
        
        const dateFrom = document.getElementById('dateFrom').value;
        const dateTo = document.getElementById('dateTo').value;
        const cashierId = document.getElementById('cashierFilter').value;
        const status = document.getElementById('statusFilter').value;
        
        currentFilters = { date_from: dateFrom, date_to: dateTo, cashier_id: cashierId, status: status };
        
        try {
            showLoading();
            const params = new URLSearchParams({ 
                action: 'list', 
                page: page,
                ...currentFilters
            });
            
            const response = await fetch(`../api/sales.php?${params}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                displaySales(result.data.sales);
                updatePagination(result.data);
                updateStatistics(result.data.sales);
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Load sales error:', error);
            showToast('Error loading sales', 'error');
        }
    }
    
    // Display sales
    function displaySales(sales) {
        const tbody = document.getElementById('salesTableBody');
        
        if (sales.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-8 text-gray-500">No sales found</td></tr>';
            return;
        }
        
        tbody.innerHTML = sales.map(sale => `
            <tr>
                <td>
                    <div class="text-sm">${formatDate(sale.transaction_date)}</div>
                    <div class="text-xs text-gray-500">${sale.transaction_time}</div>
                </td>
                <td class="font-medium text-gray-900 dark:text-white">${sale.transaction_number}</td>
                <td>${sale.customer_name || 'Walk-in'}</td>
                <td>${sale.cashier_name}</td>
                <td><span class="badge badge-info">${sale.payment_method}</span></td>
                <td class="font-semibold">${formatCurrency(sale.total_amount)}</td>
                <td>
                    ${sale.status === 'completed' ? '<span class="badge badge-success">Completed</span>' : ''}
                    ${sale.status === 'voided' ? '<span class="badge badge-danger">Voided</span>' : ''}
                    ${sale.status === 'returned' ? '<span class="badge badge-warning">Returned</span>' : ''}
                </td>
                <td>
                    <div class="flex gap-2">
                        <button onclick="window.open('../api/receipt.php?id=${sale.id}', '_blank')" class="text-blue-600 hover:text-blue-700" title="View Receipt">
                            <i data-lucide="printer" class="w-4 h-4"></i>
                        </button>
                        ${sale.status === 'completed' ? `
                        <button onclick="voidSale(${sale.id}, '${sale.transaction_number}')" class="text-red-600 hover:text-red-700" title="Void">
                            <i data-lucide="x-circle" class="w-4 h-4"></i>
                        </button>
                        ` : ''}
                    </div>
                </td>
            </tr>
        `).join('');
        
        lucide.createIcons();
    }
    
    // Update statistics
    function updateStatistics(sales) {
        const completed = sales.filter(s => s.status === 'completed');
        const totalSales = completed.reduce((sum, s) => sum + parseFloat(s.total_amount), 0);
        const avgSale = completed.length > 0 ? totalSales / completed.length : 0;
        const voidedCount = sales.filter(s => s.status === 'voided').length;
        
        document.getElementById('totalSales').textContent = formatCurrency(totalSales);
        document.getElementById('totalTransactions').textContent = completed.length;
        document.getElementById('avgSale').textContent = formatCurrency(avgSale);
        document.getElementById('voidedCount').textContent = voidedCount;
    }
    
    // Update pagination
    function updatePagination(data) {
        document.getElementById('paginationInfo').textContent = 
            `Showing ${((data.page - 1) * data.per_page) + 1} to ${Math.min(data.page * data.per_page, data.total)} of ${data.total} sales`;
        
        createPagination('paginationButtons', data.total_pages, data.page, loadSales);
    }
    
    // Void sale
    function voidSale(saleId, transactionNumber) {
        document.getElementById('voidSaleId').value = saleId;
        document.getElementById('voidTransactionNumber').value = transactionNumber;
        document.getElementById('voidReason').value = '';
        openModal('voidModal');
    }
    
    // Void form submission
    document.getElementById('voidForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const saleId = document.getElementById('voidSaleId').value;
        const reason = document.getElementById('voidReason').value;
        
        if (!confirmAction('Are you sure you want to void this transaction? This action cannot be undone.')) {
            return;
        }
        
        try {
            showLoading();
            const response = await fetch('../api/sales.php?action=void', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ sale_id: saleId, reason: reason })
            });
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showToast('Transaction voided successfully', 'success');
                closeModal('voidModal');
                loadSales(currentPage);
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Void sale error:', error);
            showToast('Error voiding transaction', 'error');
        }
    });
    
    // Search
    document.getElementById('searchBtn').addEventListener('click', function() {
        loadSales(1);
    });
    
    // Export
    document.getElementById('exportBtn').addEventListener('click', async function() {
        try {
            showLoading();
            const params = new URLSearchParams({ 
                action: 'list', 
                per_page: 10000,
                ...currentFilters
            });
            
            const response = await fetch(`../api/sales.php?${params}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                const data = result.data.sales.map(s => ({
                    'Date': s.transaction_date,
                    'Time': s.transaction_time,
                    'Transaction No': s.transaction_number,
                    'Customer': s.customer_name || 'Walk-in',
                    'Cashier': s.cashier_name,
                    'Payment Method': s.payment_method,
                    'Amount': s.total_amount,
                    'Status': s.status
                }));
                exportToCSV(data, 'sales_' + new Date().toISOString().split('T')[0]);
            }
        } catch (error) {
            hideLoading();
            console.error('Export error:', error);
            showToast('Error exporting data', 'error');
        }
    });
    
    // Initial load - Wait for DOM and utilities to be ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                loadSales();
            }, 100);
        });
    } else {
        // DOM already loaded
        setTimeout(function() {
            loadSales();
        }, 100);
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
