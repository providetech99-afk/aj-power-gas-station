<?php
$pageTitle = "Fuel Deliveries";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Ensure only admin can access
requireAdminRole();

// Get fuel types and suppliers for dropdowns
try {
    $stmt = $pdo->query("SELECT * FROM fuel_types WHERE status = 'active' ORDER BY fuel_name");
    $fuelTypes = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT * FROM suppliers WHERE status = 'active' ORDER BY supplier_name");
    $suppliers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Fuel Deliveries Page Error: " . $e->getMessage());
}
?>

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="lg:ml-64 min-h-screen bg-gray-100 dark:bg-gray-900">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>
    
    <!-- Page Content -->
    <div class="pt-20 px-6 pb-6">
        <!-- Page Header -->
        <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                    <i data-lucide="truck" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Fuel Deliveries</h1>
                    <p class="text-gray-600 dark:text-gray-400 mt-1">Record and manage fuel deliveries from suppliers</p>
                </div>
            </div>
            <button id="addDeliveryBtn" class="btn-primary flex items-center gap-2">
                <i data-lucide="plus" class="w-5 h-5"></i>
                <span>Record Delivery</span>
            </button>
        </div>
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Deliveries</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="totalDeliveries">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="truck" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Fuel Received</p>
                        <h3 class="text-2xl font-bold text-green-600 mt-1" id="totalFuelReceived">0 L</h3>
                    </div>
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="fuel" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Cost (This Month)</p>
                        <h3 class="text-2xl font-bold text-orange-600 mt-1" id="totalCostMonth">₱0.00</h3>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="wallet" class="w-6 h-6 text-orange-600 dark:text-orange-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">This Month Deliveries</p>
                        <h3 class="text-2xl font-bold text-purple-600 mt-1" id="thisMonthDeliveries">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="calendar" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Avg Cost Per Liter</p>
                        <h3 class="text-2xl font-bold text-indigo-600 mt-1" id="avgCostPerLiter">₱0.00</h3>
                    </div>
                    <div class="w-12 h-12 bg-indigo-100 dark:bg-indigo-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="trending-up" class="w-6 h-6 text-indigo-600 dark:text-indigo-400"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <input 
                        type="text" 
                        id="searchInput" 
                        placeholder="Search delivery number..."
                        class="form-input"
                    >
                </div>
                <div>
                    <select id="fuelTypeFilter" class="form-input">
                        <option value="">All Fuel Types</option>
                        <?php foreach ($fuelTypes as $fuel): ?>
                        <option value="<?php echo $fuel['id']; ?>"><?php echo $fuel['fuel_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <input 
                        type="date" 
                        id="dateFromFilter" 
                        class="form-input"
                    >
                </div>
                <div>
                    <input 
                        type="date" 
                        id="dateToFilter" 
                        class="form-input"
                    >
                </div>
                <div>
                    <button id="filterBtn" class="w-full btn-primary">
                        <i data-lucide="search" class="w-4 h-4 inline mr-2"></i>
                        Filter
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Deliveries Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Delivery #</th>
                            <th>Fuel Type</th>
                            <th>Supplier</th>
                            <th>Quantity (L)</th>
                            <th>Cost/Unit</th>
                            <th>Total Cost</th>
                            <th>Delivery Date</th>
                            <th>Truck Plate</th>
                            <th>Driver</th>
                            <th>Received By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="deliveriesTableBody">
                        <tr>
                            <td colspan="11" class="text-center py-8 text-gray-500">
                                <i data-lucide="loader" class="w-6 h-6 inline animate-spin"></i>
                                Loading deliveries...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <div class="mt-6 flex items-center justify-between">
            <div class="text-sm text-gray-600 dark:text-gray-400">
                Showing <span id="pageInfo">0</span> results
            </div>
            <div class="flex gap-2" id="paginationControls">
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Delivery Modal -->
<div id="deliveryModal" class="modal hidden">
    <div class="modal-content max-w-2xl">
        <div class="modal-header">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white" id="modalTitle">Record Fuel Delivery</h2>
            <button class="modal-close" onclick="closeModal('deliveryModal')">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="deliveryForm" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Delivery Number</label>
                    <input 
                        type="text" 
                        id="deliveryNumber" 
                        class="form-input"
                        placeholder="Auto-generated"
                        readonly
                    >
                </div>
                
                <div>
                    <label class="form-label">Fuel Type <span class="text-red-500">*</span></label>
                    <select id="fuelTypeId" class="form-input" required>
                        <option value="">Select Fuel Type</option>
                        <?php foreach ($fuelTypes as $fuel): ?>
                        <option value="<?php echo $fuel['id']; ?>"><?php echo $fuel['fuel_name']; ?> (₱<?php echo number_format($fuel['current_price'], 2); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="form-label">Supplier <span class="text-red-500">*</span></label>
                    <select id="supplierId" class="form-input" required>
                        <option value="">Select Supplier</option>
                        <?php foreach ($suppliers as $supplier): ?>
                        <option value="<?php echo $supplier['id']; ?>"><?php echo $supplier['supplier_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="form-label">Delivery Date <span class="text-red-500">*</span></label>
                    <input 
                        type="date" 
                        id="deliveryDate" 
                        class="form-input"
                        required
                    >
                </div>
                
                <div>
                    <label class="form-label">Quantity (Liters) <span class="text-red-500">*</span></label>
                    <input 
                        type="number" 
                        id="quantityDelivered" 
                        class="form-input"
                        step="0.01"
                        min="0"
                        required
                        placeholder="0.00"
                    >
                </div>
                
                <div>
                    <label class="form-label">Cost Per Unit (₱) <span class="text-red-500">*</span></label>
                    <input 
                        type="number" 
                        id="costPerUnit" 
                        class="form-input"
                        step="0.01"
                        min="0"
                        required
                        placeholder="0.00"
                    >
                </div>
                
                <div>
                    <label class="form-label">Total Cost (₱)</label>
                    <input 
                        type="number" 
                        id="totalCost" 
                        class="form-input"
                        step="0.01"
                        min="0"
                        readonly
                        placeholder="0.00"
                    >
                </div>
                
                <div>
                    <label class="form-label">Delivery Time</label>
                    <input 
                        type="time" 
                        id="deliveryTime" 
                        class="form-input"
                    >
                </div>
                
                <div>
                    <label class="form-label">Truck Plate</label>
                    <input 
                        type="text" 
                        id="truckPlate" 
                        class="form-input"
                        placeholder="e.g., ABC-1234"
                    >
                </div>
                
                <div>
                    <label class="form-label">Driver Name</label>
                    <input 
                        type="text" 
                        id="driverName" 
                        class="form-input"
                        placeholder="Enter driver name"
                    >
                </div>
            </div>
            
            <div>
                <label class="form-label">Notes</label>
                <textarea 
                    id="deliveryNotes" 
                    class="form-input h-24"
                    placeholder="Add any additional notes..."
                ></textarea>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('deliveryModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Delivery</button>
            </div>
        </form>
    </div>
</div>

<!-- View Details Modal -->
<div id="detailsModal" class="modal hidden">
    <div class="modal-content max-w-2xl">
        <div class="modal-header">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Delivery Details</h2>
            <button class="modal-close" onclick="closeModal('detailsModal')">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <div class="space-y-4" id="detailsContent">
            <!-- Content loaded via JavaScript -->
        </div>
        
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeModal('detailsModal')">Close</button>
        </div>
    </div>
</div>

<style>
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        overflow-y: auto;
    }
    
    .modal.hidden {
        display: none;
    }
    
    .modal:not(.hidden) {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .modal-content {
        background: white;
        border-radius: 0.5rem;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        width: 90%;
        max-width: 42rem;
        max-height: 90vh;
        overflow-y: auto;
    }
    
    .dark .modal-content {
        background: #1f2937;
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem;
        border-bottom: 1px solid #e5e7eb;
    }
    
    .dark .modal-header {
        border-bottom-color: #374151;
    }
    
    .modal-close {
        background: none;
        border: none;
        cursor: pointer;
        color: #6b7280;
    }
    
    .dark .modal-close {
        color: #9ca3af;
    }
    
    .modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
        padding: 1.5rem;
        border-top: 1px solid #e5e7eb;
    }
    
    .dark .modal-footer {
        border-top-color: #374151;
    }
</style>

<script>
let currentPage = 1;
const pageSize = 15;
let currentFilters = {};

// Initialize
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            loadDeliveries();
            setupEventListeners();
        }, 100);
    });
} else {
    // DOM already loaded
    setTimeout(function() {
        loadDeliveries();
        setupEventListeners();
    }, 100);
}

function setupEventListeners() {
    // Add delivery button
    document.getElementById('addDeliveryBtn').addEventListener('click', function() {
        document.getElementById('deliveryNumber').value = '';
        document.getElementById('deliveryForm').reset();
        document.getElementById('modalTitle').textContent = 'Record Fuel Delivery';
        openModal('deliveryModal');
    });
    
    // Filter button
    document.getElementById('filterBtn').addEventListener('click', function() {
        currentPage = 1;
        currentFilters = {
            search: document.getElementById('searchInput').value,
            fuelType: document.getElementById('fuelTypeFilter').value,
            dateFrom: document.getElementById('dateFromFilter').value,
            dateTo: document.getElementById('dateToFilter').value
        };
        loadDeliveries();
    });
    
    // Auto-calculate total cost
    document.getElementById('quantityDelivered').addEventListener('change', calculateTotal);
    document.getElementById('costPerUnit').addEventListener('change', calculateTotal);
    
    // Set today's date as default
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('deliveryDate').value = today;
    
    // Form submission
    document.getElementById('deliveryForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData();
        formData.append('action', 'create');
        formData.append('fuel_type_id', document.getElementById('fuelTypeId').value);
        formData.append('supplier_id', document.getElementById('supplierId').value || null);
        formData.append('quantity_delivered', document.getElementById('quantityDelivered').value);
        formData.append('cost_per_unit', document.getElementById('costPerUnit').value);
        formData.append('total_cost', document.getElementById('totalCost').value);
        formData.append('delivery_date', document.getElementById('deliveryDate').value);
        formData.append('delivery_time', document.getElementById('deliveryTime').value || null);
        formData.append('truck_plate', document.getElementById('truckPlate').value);
        formData.append('driver_name', document.getElementById('driverName').value);
        formData.append('notes', document.getElementById('deliveryNotes').value);
        
        try {
            const response = await fetch('../api/fuel.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                showNotification('Delivery recorded successfully!', 'success');
                closeModal('deliveryModal');
                loadDeliveries();
            } else {
                showNotification(result.message || 'Error recording delivery', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showNotification('Error recording delivery', 'error');
        }
    });
}

function calculateTotal() {
    const quantity = parseFloat(document.getElementById('quantityDelivered').value) || 0;
    const costPerUnit = parseFloat(document.getElementById('costPerUnit').value) || 0;
    const total = quantity * costPerUnit;
    document.getElementById('totalCost').value = total.toFixed(2);
}

async function loadDeliveries() {
    try {
        const params = new URLSearchParams();
        params.append('action', 'list_deliveries');
        params.append('page', currentPage);
        params.append('limit', pageSize);
        params.append('_t', Date.now()); // Cache buster
        
        if (currentFilters.search) params.append('search', currentFilters.search);
        if (currentFilters.fuelType) params.append('fuel_type', currentFilters.fuelType);
        if (currentFilters.dateFrom) params.append('date_from', currentFilters.dateFrom);
        if (currentFilters.dateTo) params.append('date_to', currentFilters.dateTo);
        
        const response = await fetch(`../api/fuel.php?${params}`);
        const result = await response.json();
        
        console.log('API Response:', result);
        
        if (result.success && result.data) {
            renderDeliveries(result.data.deliveries);
            updateStatistics(result.data.statistics);
            updatePagination(result.data.pagination);
        } else {
            console.error('API Error:', result);
            showNotification(result.message || 'Error loading deliveries', 'error');
        }
    } catch (error) {
        console.error('Fetch Error:', error);
        showNotification('Error loading deliveries: ' + error.message, 'error');
    }
}

function renderDeliveries(deliveries) {
    const tbody = document.getElementById('deliveriesTableBody');
    
    if (deliveries.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="11" class="text-center py-8 text-gray-500">
                    <i data-lucide="inbox" class="w-6 h-6 inline"></i>
                    <p class="mt-2">No deliveries found</p>
                </td>
            </tr>
        `;
        // Re-initialize icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        return;
    }
    
    tbody.innerHTML = deliveries.map(delivery => `
        <tr>
            <td class="font-semibold">${delivery.delivery_number}</td>
            <td>${delivery.fuel_name}</td>
            <td>${delivery.supplier_name || 'N/A'}</td>
            <td class="text-right">${parseFloat(delivery.quantity_delivered).toFixed(2)}</td>
            <td class="text-right">₱${parseFloat(delivery.cost_per_unit).toFixed(2)}</td>
            <td class="text-right font-semibold">₱${parseFloat(delivery.total_cost).toFixed(2)}</td>
            <td>${new Date(delivery.delivery_date).toLocaleDateString()}</td>
            <td>${delivery.truck_plate || '-'}</td>
            <td>${delivery.driver_name || '-'}</td>
            <td>${delivery.receiver_name || '-'}</td>
            <td>
                <div class="flex gap-2">
                    <button onclick="viewDetails(${delivery.id})" class="text-blue-600 hover:text-blue-800" title="View Details">
                        <i data-lucide="eye" class="w-4 h-4"></i>
                    </button>
                    <button onclick="deleteDelivery(${delivery.id})" class="text-red-600 hover:text-red-800" title="Delete">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
    
    // Re-initialize icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function updateStatistics(stats) {
    document.getElementById('totalDeliveries').textContent = stats.total_deliveries || 0;
    document.getElementById('totalFuelReceived').textContent = (parseFloat(stats.total_quantity) || 0).toFixed(2) + ' L';
    document.getElementById('totalCostMonth').textContent = '₱' + (parseFloat(stats.total_cost_month) || 0).toFixed(2);
    document.getElementById('thisMonthDeliveries').textContent = stats.month_deliveries || 0;
    document.getElementById('avgCostPerLiter').textContent = '₱' + (parseFloat(stats.avg_cost_per_liter) || 0).toFixed(2);
}

function updatePagination(pagination) {
    const controls = document.getElementById('paginationControls');
    const pageInfo = document.getElementById('pageInfo');
    
    pageInfo.textContent = pagination.total || 0;
    
    let html = '';
    
    if (pagination.current_page > 1) {
        html += `<button onclick="goToPage(${pagination.current_page - 1})" class="btn-secondary">Previous</button>`;
    }
    
    for (let i = 1; i <= pagination.total_pages; i++) {
        if (i === pagination.current_page) {
            html += `<button class="btn-primary">${i}</button>`;
        } else {
            html += `<button onclick="goToPage(${i})" class="btn-secondary">${i}</button>`;
        }
    }
    
    if (pagination.current_page < pagination.total_pages) {
        html += `<button onclick="goToPage(${pagination.current_page + 1})" class="btn-secondary">Next</button>`;
    }
    
    controls.innerHTML = html;
}

function goToPage(page) {
    currentPage = page;
    loadDeliveries();
}

async function viewDetails(id) {
    try {
        const response = await fetch(`../api/fuel.php?action=get_delivery&id=${id}`);
        const result = await response.json();
        
        if (result.success && result.data) {
            const delivery = result.data;
            const detailsContent = document.getElementById('detailsContent');
            
            detailsContent.innerHTML = `
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Delivery Number</p>
                        <p class="text-lg font-semibold">${delivery.delivery_number}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Fuel Type</p>
                        <p class="text-lg font-semibold">${delivery.fuel_name}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Supplier</p>
                        <p class="text-lg font-semibold">${delivery.supplier_name || 'N/A'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Delivery Date</p>
                        <p class="text-lg font-semibold">${new Date(delivery.delivery_date).toLocaleDateString()}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Quantity</p>
                        <p class="text-lg font-semibold">${parseFloat(delivery.quantity_delivered).toFixed(2)} L</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Cost Per Unit</p>
                        <p class="text-lg font-semibold">₱${parseFloat(delivery.cost_per_unit).toFixed(2)}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Cost</p>
                        <p class="text-lg font-semibold">₱${parseFloat(delivery.total_cost).toFixed(2)}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Truck Plate</p>
                        <p class="text-lg font-semibold">${delivery.truck_plate || '-'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Driver Name</p>
                        <p class="text-lg font-semibold">${delivery.driver_name || '-'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Received By</p>
                        <p class="text-lg font-semibold">${delivery.receiver_name || '-'}</p>
                    </div>
                </div>
                ${delivery.notes ? `
                    <div class="mt-4 p-4 bg-gray-100 dark:bg-gray-700 rounded">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Notes</p>
                        <p class="text-sm mt-1">${delivery.notes}</p>
                    </div>
                ` : ''}
            `;
            
            openModal('detailsModal');
        } else {
            showNotification(result.message || 'Error loading details', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error loading details', 'error');
    }
}

async function deleteDelivery(id) {
    if (confirm('Are you sure you want to delete this delivery?')) {
        try {
            const formData = new FormData();
            formData.append('action', 'delete_delivery');
            formData.append('id', id);
            
            const response = await fetch('../api/fuel.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                showNotification('Delivery deleted successfully!', 'success');
                loadDeliveries();
            } else {
                showNotification(result.message || 'Error deleting delivery', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showNotification('Error deleting delivery', 'error');
        }
    }
}

function openModal(modalId) {
    document.getElementById(modalId).classList.remove('hidden');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}

function showNotification(message, type = 'info') {
    // Using existing toast notification system if available
    console.log(message);
    alert(message);
}
</script>
