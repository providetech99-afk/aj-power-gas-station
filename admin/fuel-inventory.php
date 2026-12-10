<?php
$pageTitle = "Fuel Inventory";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Ensure only admin can access
requireAdminRole();

// Get fuel types
try {
    $stmt = $pdo->query("SELECT * FROM fuel_types ORDER BY fuel_name");
    $fuelTypes = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Fuel Inventory Page Error: " . $e->getMessage());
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
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                    <i data-lucide="fuel" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Fuel Inventory</h1>
                    <p class="text-gray-600 dark:text-gray-400 mt-1">Monitor fuel stock levels and prices</p>
                </div>
            </div>
            <div class="flex gap-2">
                <button type="button" id="addFuelTypeBtn" class="btn-success flex items-center gap-2">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    <span>Add Fuel Type</span>
                </button>
                <button type="button" id="adjustStockBtn" class="btn-primary flex items-center gap-2">
                    <i data-lucide="edit" class="w-5 h-5"></i>
                    <span>Adjust Stock</span>
                </button>
                <button type="button" id="updatePriceBtn" class="btn-success flex items-center gap-2">
                    <i data-lucide="trending-up" class="w-5 h-5"></i>
                    <span>Update Price</span>
                </button>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Fuel Types</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="totalFuelTypes">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="fuel" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Inventory</p>
                        <h3 class="text-2xl font-bold text-green-600 mt-1" id="totalInventory">0 L</h3>
                    </div>
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="package" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Low Stock Alert</p>
                        <h3 class="text-2xl font-bold text-orange-600 mt-1" id="lowStockCount">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="alert-triangle" class="w-6 h-6 text-orange-600 dark:text-orange-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Inventory Value</p>
                        <h3 class="text-2xl font-bold text-purple-600 mt-1" id="totalInventoryValue">₱0.00</h3>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="wallet" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <select id="statusFilter" class="form-input">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="low">Low Stock</option>
                    </select>
                </div>
                <div>
                    <input 
                        type="text" 
                        id="searchInput" 
                        placeholder="Search fuel type..."
                        class="form-input"
                    >
                </div>
                <div>
                    <button id="filterBtn" class="w-full btn-primary">
                        <i data-lucide="search" class="w-4 h-4 inline mr-2"></i>
                        Filter
                    </button>
                </div>
                <div>
                    <button id="refreshBtn" class="w-full btn-secondary">
                        <i data-lucide="refresh-cw" class="w-4 h-4 inline mr-2"></i>
                        Refresh
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Fuel Types Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6" id="inventoryGrid">
            <div class="text-center py-12 col-span-full text-gray-500">
                <i data-lucide="loader" class="w-6 h-6 inline animate-spin"></i>
                <p class="mt-2">Loading inventory...</p>
            </div>
        </div>
        
        <!-- Fuel Movement History -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Fuel Movements</h3>
                <select id="fuelTypeMovement" class="form-input max-w-xs">
                    <option value="">All Fuel Types</option>
                    <?php foreach ($fuelTypes as $fuel): ?>
                    <option value="<?php echo $fuel['id']; ?>"><?php echo $fuel['fuel_name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>Fuel Type</th>
                            <th>Movement Type</th>
                            <th>Previous Stock</th>
                            <th>Movement Qty</th>
                            <th>New Stock</th>
                            <th>Reference</th>
                            <th>Processed By</th>
                        </tr>
                    </thead>
                    <tbody id="movementsTableBody">
                        <tr>
                            <td colspan="8" class="text-center py-8 text-gray-500">
                                <i data-lucide="inbox" class="w-6 h-6 inline"></i>
                                <p class="mt-2">No movements found</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Fuel Type Modal -->
<div id="fuelTypeModal" class="modal hidden">
    <div class="modal-content max-w-2xl">
        <div class="modal-header">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white" id="fuelTypeModalTitle">Add Fuel Type</h2>
            <button class="modal-close" onclick="closeModal('fuelTypeModal')">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <div class="modal-body">
            <form id="fuelTypeForm" class="space-y-4">
                <input type="hidden" id="fuelTypeId" value="">
                
                <div>
                    <label class="form-label">Fuel Type Name <span class="text-red-500">*</span></label>
                    <input 
                        type="text" 
                        id="fuelTypeName" 
                        class="form-input"
                        placeholder="e.g., Premium Diesel, Regular Gasoline"
                        required
                    >
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Minimum Stock (Liters) <span class="text-red-500">*</span></label>
                        <input 
                            type="number" 
                            id="minimumStock" 
                            class="form-input"
                            step="0.01"
                            min="0"
                            required
                            placeholder="0.00"
                        >
                    </div>
                    
                    <div>
                        <label class="form-label">Current Price (₱) <span class="text-red-500">*</span></label>
                        <input 
                            type="number" 
                            id="currentPrice" 
                            class="form-input"
                            step="0.01"
                            min="0"
                            required
                            placeholder="0.00"
                        >
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label" for="initialStock">Initial Stock (Liters)</label>
                        <input 
                            type="number" 
                            id="initialStock" 
                            class="form-input"
                            step="0.01"
                            min="0"
                            placeholder="0.00"
                        >
                    </div>
                    
                    <div>
                        <label class="form-label">Status <span class="text-red-500">*</span></label>
                        <select id="fuelTypeStatus" class="form-input" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeModal('fuelTypeModal')">Cancel</button>
            <button type="button" class="btn-primary" id="fuelTypeSubmitBtn" onclick="submitFuelType()">Save Fuel Type</button>
        </div>
    </div>
</div>

<!-- Adjust Stock Modal -->
<div id="adjustStockModal" class="modal hidden">
    <div class="modal-content max-w-2xl">
        <div class="modal-header">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Adjust Fuel Stock</h2>
            <button class="modal-close" onclick="closeModal('adjustStockModal')">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="adjustStockForm" class="space-y-4">
            <div>
                <label class="form-label">Fuel Type <span class="text-red-500">*</span></label>
                <select id="adjustFuelType" class="form-input" required>
                    <option value="">Select Fuel Type</option>
                    <?php foreach ($fuelTypes as $fuel): ?>
                    <option value="<?php echo $fuel['id']; ?>"><?php echo $fuel['fuel_name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Current Stock</label>
                    <input 
                        type="number" 
                        id="currentStockDisplay" 
                        class="form-input"
                        readonly
                        step="0.01"
                    >
                </div>
                
                <div>
                    <label class="form-label">Adjustment Type <span class="text-red-500">*</span></label>
                    <select id="adjustmentType" class="form-input" required>
                        <option value="add">Add Stock</option>
                        <option value="subtract">Remove Stock</option>
                    </select>
                </div>
            </div>
            
            <div>
                <label class="form-label">Adjustment Quantity (Liters) <span class="text-red-500">*</span></label>
                <input 
                    type="number" 
                    id="adjustmentQuantity" 
                    class="form-input"
                    step="0.01"
                    min="0"
                    required
                    placeholder="0.00"
                >
            </div>
            
            <div>
                <label class="form-label">Reason <span class="text-red-500">*</span></label>
                <select id="adjustmentReason" class="form-input" required>
                    <option value="">Select Reason</option>
                    <option value="spillage">Spillage</option>
                    <option value="evaporation">Evaporation</option>
                    <option value="meter_adjustment">Meter Adjustment</option>
                    <option value="inventory_count">Inventory Count</option>
                    <option value="transfer">Transfer</option>
                    <option value="theft">Theft</option>
                    <option value="other">Other</option>
                </select>
            </div>
            
            <div>
                <label class="form-label">Notes</label>
                <textarea 
                    id="adjustmentNotes" 
                    class="form-input h-20"
                    placeholder="Add additional notes..."
                ></textarea>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('adjustStockModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Adjustment</button>
            </div>
        </form>
    </div>
</div>

<!-- Update Price Modal -->
<div id="updatePriceModal" class="modal hidden">
    <div class="modal-content max-w-2xl">
        <div class="modal-header">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Update Fuel Price</h2>
            <button class="modal-close" onclick="closeModal('updatePriceModal')">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="updatePriceForm" class="space-y-4">
            <div>
                <label class="form-label">Fuel Type <span class="text-red-500">*</span></label>
                <select id="priceFuelType" class="form-input" required>
                    <option value="">Select Fuel Type</option>
                    <?php foreach ($fuelTypes as $fuel): ?>
                    <option value="<?php echo $fuel['id']; ?>"><?php echo $fuel['fuel_name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Current Price (₱)</label>
                    <input 
                        type="number" 
                        id="currentPriceDisplay" 
                        class="form-input"
                        readonly
                        step="0.01"
                    >
                </div>
                
                <div>
                    <label class="form-label">Effective Date <span class="text-red-500">*</span></label>
                    <input 
                        type="date" 
                        id="effectiveDate" 
                        class="form-input"
                        required
                    >
                </div>
            </div>
            
            <div>
                <label class="form-label">New Price (₱) <span class="text-red-500">*</span></label>
                <input 
                    type="number" 
                    id="newPrice" 
                    class="form-input"
                    step="0.01"
                    min="0"
                    required
                    placeholder="0.00"
                >
            </div>
            
            <div class="p-4 bg-blue-50 dark:bg-blue-900 rounded-lg">
                <p class="text-sm text-blue-800 dark:text-blue-200">
                    <span id="priceChangeDisplay">No change yet</span>
                </p>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('updatePriceModal')">Cancel</button>
                <button type="submit" class="btn-primary">Update Price</button>
            </div>
        </form>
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
    
    .modal-body {
        padding: 1.5rem;
    }
    
    .dark .modal-body {
        background-color: #1f2937;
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
    
    .inventory-card {
        background: white;
        border-radius: 0.5rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    
    .dark .inventory-card {
        background: #1f2937;
    }
    
    .fuel-type-name {
        font-size: 1.125rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    
    /* Modal Form Styling */
    .modal-content form {
        padding: 0 1.5rem 1.5rem 1.5rem;
    }
    
    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        font-size: 0.875rem;
        color: #111827;
    }
    
    .dark .form-label {
        color: #f3f4f6;
    }
    
    .form-input {
        width: 100%;
        padding: 0.5rem 0.75rem;
        border: 1px solid #d1d5db;
        border-radius: 0.375rem;
        font-size: 1rem;
        line-height: 1.5rem;
        box-sizing: border-box;
    }
    
    .form-input:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
    
    .form-input:readonly {
        background-color: #f3f4f6;
        cursor: not-allowed;
    }
    
    .dark .form-input {
        background-color: #111827;
        border-color: #374151;
        color: #f3f4f6;
    }
    
    .dark .form-input:readonly {
        background-color: #1f2937;
    }
    
    .dark .form-input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
    }
    
    .dark .form-input::placeholder {
        color: #9ca3af;
    }
    
    textarea.form-input {
        resize: vertical;
        min-height: 5rem;
    }
    
    .space-y-4 {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .grid {
        display: grid;
    }
    
    .grid-cols-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    
    .gap-4 {
        gap: 1rem;
    }
    
    /* Fuel Type Grid - 100% Width */
    #inventoryGrid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 1.5rem;
    }
    
    @media (max-width: 768px) {
        #inventoryGrid {
            grid-template-columns: 1fr;
        }
    }
    
    /* Ensure cards take full available width */
    .inventory-card {
        width: 100% !important;
    }
    
    /* Button grid in cards */
    .inventory-card .flex.gap-2 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.5rem;
    }
    
    .inventory-card button {
        width: 100%;
    }
    
    /* Toast Notification Styles */
    #toast-container {
        position: fixed;
        top: 100px;
        right: 20px;
        z-index: 9999;
        display: flex;
        flex-direction: column;
        gap: 10px;
        pointer-events: none;
    }
    
    .toast {
        background: white;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        min-width: 300px;
        max-width: 400px;
        pointer-events: auto;
        animation: slideIn 0.3s ease-out;
        border-left: 4px solid #3b82f6;
    }
    
    .toast-success {
        border-left-color: #10b981;
        background: linear-gradient(to right, #ecfdf5, #ffffff);
    }
    
    .toast-error {
        border-left-color: #ef4444;
        background: linear-gradient(to right, #fef2f2, #ffffff);
    }
    
    .toast-warning {
        border-left-color: #f59e0b;
        background: linear-gradient(to right, #fffbeb, #ffffff);
    }
    
    .toast-info {
        border-left-color: #3b82f6;
        background: linear-gradient(to right, #eff6ff, #ffffff);
    }
    
    .dark .toast {
        background: #1f2937;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
    }
    
    .dark .toast-success {
        background: linear-gradient(to right, #064e3b, #1f2937);
        border-left-color: #10b981;
    }
    
    .dark .toast-error {
        background: linear-gradient(to right, #7f1d1d, #1f2937);
        border-left-color: #ef4444;
    }
    
    .dark .toast-warning {
        background: linear-gradient(to right, #78350f, #1f2937);
        border-left-color: #f59e0b;
    }
    
    .dark .toast-info {
        background: linear-gradient(to right, #0c2d5e, #1f2937);
        border-left-color: #3b82f6;
    }
    
    .toast-content {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px;
    }
    
    .toast-icon {
        font-size: 20px;
        font-weight: bold;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
    }
    
    .toast-success .toast-icon {
        color: #10b981;
    }
    
    .toast-error .toast-icon {
        color: #ef4444;
    }
    
    .toast-warning .toast-icon {
        color: #f59e0b;
    }
    
    .toast-info .toast-icon {
        color: #3b82f6;
    }
    
    .dark .toast-success .toast-icon {
        color: #6ee7b7;
    }
    
    .dark .toast-error .toast-icon {
        color: #fca5a5;
    }
    
    .dark .toast-warning .toast-icon {
        color: #fcd34d;
    }
    
    .dark .toast-info .toast-icon {
        color: #93c5fd;
    }
    
    .toast-message {
        flex: 1;
        font-size: 14px;
        font-weight: 500;
        color: #1f2937;
        line-height: 1.5;
    }
    
    .dark .toast-message {
        color: #f3f4f6;
    }
    
    .toast-close {
        background: none;
        border: none;
        color: #9ca3af;
        font-size: 24px;
        cursor: pointer;
        padding: 0;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: color 0.2s;
    }
    
    .toast-close:hover {
        color: #1f2937;
    }
    
    .dark .toast-close:hover {
        color: #f3f4f6;
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
</style>

<script>
let allFuels = [];

// Initialize
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            loadInventory();
            loadMovements();
            setupEventListeners();
        }, 100);
    });
} else {
    // DOM already loaded
    setTimeout(function() {
        loadInventory();
        loadMovements();
        setupEventListeners();
    }, 100);
}

function setupEventListeners() {
    // Add fuel type button
    const addFuelTypeBtn = document.getElementById('addFuelTypeBtn');
    if (addFuelTypeBtn) {
        addFuelTypeBtn.addEventListener('click', function() {
            console.log('Add Fuel Type button clicked');
            document.getElementById('fuelTypeId').value = '';
            document.getElementById('fuelTypeForm').reset();
            document.getElementById('fuelTypeModalTitle').textContent = 'Add Fuel Type';
            document.getElementById('fuelTypeSubmitBtn').textContent = 'Save Fuel Type';
            document.getElementById('initialStock').style.display = 'block';
            document.querySelector('label[for="initialStock"]').style.display = 'block';
            openModal('fuelTypeModal');
        });
    } else {
        console.error('addFuelTypeBtn not found');
    }
    
    // Adjust stock button
    document.getElementById('adjustStockBtn').addEventListener('click', function() {
        document.getElementById('adjustStockForm').reset();
        openModal('adjustStockModal');
    });
    
    // Update price button
    document.getElementById('updatePriceBtn').addEventListener('click', function() {
        document.getElementById('updatePriceForm').reset();
        document.getElementById('effectiveDate').value = new Date().toISOString().split('T')[0];
        openModal('updatePriceModal');
    });
    
    // Fuel Type form submission - REMOVED (using onclick instead)
    // The form submission is now handled by the button's onclick="submitFuelType()"
    
    // Fuel type filter for adjustment
    document.getElementById('adjustFuelType').addEventListener('change', function() {
        const fuelId = this.value;
        const fuel = allFuels.find(f => f.id == fuelId);
        if (fuel) {
            document.getElementById('currentStockDisplay').value = parseFloat(fuel.current_stock).toFixed(2);
        }
    });
    
    // Fuel type filter for price update
    document.getElementById('priceFuelType').addEventListener('change', function() {
        const fuelId = this.value;
        const fuel = allFuels.find(f => f.id == fuelId);
        if (fuel) {
            document.getElementById('currentPriceDisplay').value = parseFloat(fuel.current_price).toFixed(2);
            document.getElementById('newPrice').value = parseFloat(fuel.current_price).toFixed(2);
            updatePriceChange();
        }
    });
    
    // Calculate price change
    document.getElementById('newPrice').addEventListener('change', updatePriceChange);
    
    // Adjust stock form submission
    document.getElementById('adjustStockForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        await submitStockAdjustment();
    });
    
    // Update price form submission
    document.getElementById('updatePriceForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        await submitPriceUpdate();
    });
    
    // Filter buttons
    document.getElementById('filterBtn').addEventListener('click', loadInventory);
    document.getElementById('refreshBtn').addEventListener('click', function() {
        document.getElementById('statusFilter').value = '';
        document.getElementById('searchInput').value = '';
        loadInventory();
    });
    
    // Fuel type movement filter
    document.getElementById('fuelTypeMovement').addEventListener('change', loadMovements);
}

async function loadInventory() {
    try {
        const params = new URLSearchParams();
        params.append('action', 'list_inventory');
        params.append('_t', Date.now()); // Cache buster
        
        const statusFilter = document.getElementById('statusFilter').value;
        const searchInput = document.getElementById('searchInput').value;
        
        if (statusFilter) params.append('status', statusFilter);
        if (searchInput) params.append('search', searchInput);
        
        const response = await fetch(`../api/fuel.php?${params}`);
        const result = await response.json();
        
        console.log('API Response:', result);
        
        if (result.success && result.data) {
            allFuels = result.data.fuels;
            renderInventory(allFuels);
            updateInventorySummary(result.data.summary);
        } else {
            console.error('API Error:', result);
            showNotification(result.message || 'Error loading inventory', 'error');
        }
    } catch (error) {
        console.error('Fetch Error:', error);
        showNotification('Error loading inventory: ' + error.message, 'error');
    }
}

function renderInventory(fuels) {
    const grid = document.getElementById('inventoryGrid');
    
    if (fuels.length === 0) {
        grid.innerHTML = `
            <div class="col-span-full text-center py-12 text-gray-500">
                <i data-lucide="inbox" class="w-6 h-6 inline"></i>
                <p class="mt-2">No fuel types found</p>
            </div>
        `;
        // Re-initialize icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        return;
    }
    
    grid.innerHTML = fuels.map(fuel => {
        const stockPercentage = fuel.minimum_stock > 0 
            ? (fuel.current_stock / fuel.minimum_stock) * 100 
            : 100;
        const isLowStock = fuel.current_stock <= fuel.minimum_stock;
        const statusColor = fuel.status === 'active' ? 'green' : 'gray';
        const stockColor = isLowStock ? 'red' : 'green';
        
        return `
            <div class="inventory-card border-l-4 border-${statusColor}-500">
                <div class="flex justify-between items-start mb-3">
                    <div class="flex-1">
                        <div class="fuel-type-name text-gray-900 dark:text-white">${fuel.fuel_name}</div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">${fuel.status === 'active' ? 'Active' : 'Inactive'}</p>
                    </div>
                    <span class="inline-block px-2 py-1 text-xs font-semibold rounded whitespace-nowrap ml-2 ${isLowStock ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'}">
                        ${isLowStock ? 'Low Stock' : 'Normal'}
                    </span>
                </div>
                
                <div class="space-y-2 mb-4">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Current Stock</span>
                        <span class="font-semibold text-gray-900 dark:text-white">${parseFloat(fuel.current_stock).toFixed(2)} L</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Minimum Level</span>
                        <span class="font-semibold text-gray-900 dark:text-white">${parseFloat(fuel.minimum_stock).toFixed(2)} L</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Current Price</span>
                        <span class="font-semibold text-gray-900 dark:text-white">₱${parseFloat(fuel.current_price).toFixed(2)}</span>
                    </div>
                </div>
                
                <div class="mb-4">
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-xs text-gray-500">Stock Level</span>
                        <span class="text-xs text-gray-500">${stockPercentage.toFixed(0)}%</span>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                        <div 
                            class="bg-${stockColor}-500 h-2 rounded-full" 
                            style="width: ${Math.min(stockPercentage, 100)}%"
                        ></div>
                    </div>
                </div>
                
                <div class="flex gap-2">
                    <button type="button" onclick="quickAdjustStock(${fuel.id})" class="flex-1 text-xs py-2 px-3 bg-blue-50 dark:bg-blue-900 text-blue-600 dark:text-blue-300 rounded hover:bg-blue-100 dark:hover:bg-blue-800 transition">
                        <i data-lucide="edit-2" class="w-3 h-3 inline mr-1"></i>
                        Adjust
                    </button>
                    <button type="button" onclick="editFuelType(${fuel.id})" class="flex-1 text-xs py-2 px-3 bg-amber-50 dark:bg-amber-900 text-amber-600 dark:text-amber-300 rounded hover:bg-amber-100 dark:hover:bg-amber-800 transition">
                        <i data-lucide="pencil" class="w-3 h-3 inline mr-1"></i>
                        Edit
                    </button>
                    <button type="button" onclick="deleteFuelType(${fuel.id})" class="flex-1 text-xs py-2 px-3 bg-red-50 dark:bg-red-900 text-red-600 dark:text-red-300 rounded hover:bg-red-100 dark:hover:bg-red-800 transition">
                        <i data-lucide="trash-2" class="w-3 h-3 inline mr-1"></i>
                        Delete
                    </button>
                </div>
            </div>
        `;
    }).join('');
    
    // Re-initialize icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function updateInventorySummary(summary) {
    document.getElementById('totalFuelTypes').textContent = summary.total_fuel_types || 0;
    document.getElementById('totalInventory').textContent = (parseFloat(summary.total_quantity) || 0).toFixed(2) + ' L';
    document.getElementById('lowStockCount').textContent = summary.low_stock_count || 0;
    document.getElementById('totalInventoryValue').textContent = '₱' + (parseFloat(summary.total_inventory_value) || 0).toFixed(2);
}

async function loadMovements() {
    try {
        const params = new URLSearchParams();
        params.append('action', 'list_movements');
        params.append('limit', 20);
        params.append('_t', Date.now()); // Cache buster
        
        const fuelTypeId = document.getElementById('fuelTypeMovement').value;
        if (fuelTypeId) params.append('fuel_type', fuelTypeId);
        
        const response = await fetch(`../api/fuel.php?${params}`);
        const result = await response.json();
        
        if (result.success && result.data) {
            renderMovements(result.data.movements);
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

function renderMovements(movements) {
    const tbody = document.getElementById('movementsTableBody');
    
    if (movements.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-8 text-gray-500">
                    <i data-lucide="inbox" class="w-6 h-6 inline"></i>
                    <p class="mt-2">No movements found</p>
                </td>
            </tr>
        `;
        // Re-initialize icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        return;
    }
    
    tbody.innerHTML = movements.map(movement => {
        const movementTypeColor = {
            'delivery': 'green',
            'sale': 'blue',
            'adjustment': 'orange',
            'loss': 'red'
        }[movement.movement_type] || 'gray';
        
        // Determine Movement Qty styling
        const movementQty = parseFloat(movement.movement_quantity);
        const isSale = movement.movement_type === 'sale';
        const isDeduction = movementQty < 0;
        
        // For sales or deductions, always show red with minus sign
        let movementQtyClass = '';
        let movementQtyText = '';
        
        if (isSale || isDeduction) {
            movementQtyClass = 'text-right font-semibold text-red-600 dark:text-red-400';
            movementQtyText = `- ${Math.abs(movementQty).toFixed(2)} L`;
        } else {
            movementQtyClass = 'text-right font-semibold text-green-600 dark:text-green-400';
            movementQtyText = `+ ${movementQty.toFixed(2)} L`;
        }
        
        return `
            <tr>
                <td>${new Date(movement.created_at).toLocaleString()}</td>
                <td>${movement.fuel_name}</td>
                <td>
                    <span class="inline-block px-2 py-1 text-xs font-semibold rounded bg-${movementTypeColor}-100 text-${movementTypeColor}-800 dark:bg-${movementTypeColor}-900 dark:text-${movementTypeColor}-200">
                        ${movement.movement_type}
                    </span>
                </td>
                <td class="text-right">${parseFloat(movement.previous_quantity).toFixed(2)} L</td>
                <td class="${movementQtyClass}">
                    ${movementQtyText}
                </td>
                <td class="text-right">${parseFloat(movement.new_quantity).toFixed(2)} L</td>
                <td>${movement.reference_number || '-'}</td>
                <td>${movement.user_name || '-'}</td>
            </tr>
        `;
    }).join('');
    
    // Re-initialize icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function updatePriceChange() {
    const currentPrice = parseFloat(document.getElementById('currentPriceDisplay').value) || 0;
    const newPrice = parseFloat(document.getElementById('newPrice').value) || 0;
    const difference = newPrice - currentPrice;
    const percentChange = currentPrice > 0 ? (difference / currentPrice * 100) : 0;
    
    const display = document.getElementById('priceChangeDisplay');
    if (difference === 0) {
        display.textContent = 'No change';
    } else {
        const symbol = difference > 0 ? '↑' : '↓';
        const color = difference > 0 ? 'red' : 'green';
        display.textContent = `${symbol} ₱${Math.abs(difference).toFixed(2)} (${percentChange > 0 ? '+' : ''}${percentChange.toFixed(1)}%)`;
        display.classList.add(color);
    }
}

async function submitStockAdjustment() {
    const formData = new FormData();
    formData.append('action', 'adjust_stock');
    formData.append('fuel_type_id', document.getElementById('adjustFuelType').value);
    formData.append('adjustment_type', document.getElementById('adjustmentType').value);
    formData.append('quantity', document.getElementById('adjustmentQuantity').value);
    formData.append('reason', document.getElementById('adjustmentReason').value);
    formData.append('notes', document.getElementById('adjustmentNotes').value);
    
    try {
        const response = await fetch('../api/fuel.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Stock adjusted successfully!', 'success');
            closeModal('adjustStockModal');
            loadInventory();
            loadMovements();
        } else {
            showNotification(result.message || 'Error adjusting stock', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error adjusting stock', 'error');
    }
}

async function submitPriceUpdate() {
    const formData = new FormData();
    formData.append('action', 'update_price');
    formData.append('fuel_type_id', document.getElementById('priceFuelType').value);
    formData.append('new_price', document.getElementById('newPrice').value);
    formData.append('effective_date', document.getElementById('effectiveDate').value);
    
    try {
        const response = await fetch('../api/fuel.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Price updated successfully!', 'success');
            closeModal('updatePriceModal');
            loadInventory();
        } else {
            showNotification(result.message || 'Error updating price', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error updating price', 'error');
    }
}

function openModal(modalId) {
    console.log('Opening modal:', modalId);
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('hidden');
        console.log('Modal opened successfully');
    } else {
        console.error('Modal not found:', modalId);
    }
}

function closeModal(modalId) {
    console.log('Closing modal:', modalId);
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('hidden');
        console.log('Modal closed successfully');
    } else {
        console.error('Modal not found:', modalId);
    }
}

function showNotification(message, type = 'info') {
    // Create notification container if it doesn't exist
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }
    
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    // Set icon and colors based on type
    let icon = '📋';
    if (type === 'success') icon = '✓';
    else if (type === 'error') icon = '✕';
    else if (type === 'warning') icon = '⚠';
    
    toast.innerHTML = `
        <div class="toast-content">
            <span class="toast-icon">${icon}</span>
            <span class="toast-message">${message}</span>
            <button class="toast-close" onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;
    
    // Add to container
    container.appendChild(toast);
    
    // Auto remove after 4 seconds
    setTimeout(() => {
        if (toast.parentElement) {
            toast.remove();
        }
    }, 4000);
    
    // Log to console for debugging
    console.log(`[${type.toUpperCase()}] ${message}`);
}

// CRUD Functions for Fuel Types
function editFuelType(fuelId) {
    console.log('editFuelType called with ID:', fuelId);
    const fuel = allFuels.find(f => f.id == fuelId);
    if (fuel) {
        console.log('Fuel found:', fuel);
        document.getElementById('fuelTypeId').value = fuel.id;
        document.getElementById('fuelTypeName').value = fuel.fuel_name;
        document.getElementById('minimumStock').value = parseFloat(fuel.minimum_stock).toFixed(2);
        document.getElementById('currentPrice').value = parseFloat(fuel.current_price).toFixed(2);
        document.getElementById('fuelTypeStatus').value = fuel.status;
        
        // Hide initial stock field for edit
        document.getElementById('initialStock').style.display = 'none';
        document.querySelector('label[for="initialStock"]').style.display = 'none';
        
        document.getElementById('fuelTypeModalTitle').textContent = 'Edit Fuel Type';
        document.getElementById('fuelTypeSubmitBtn').textContent = 'Update Fuel Type';
        openModal('fuelTypeModal');
    } else {
        console.error('Fuel not found with ID:', fuelId);
        console.log('Available fuels:', allFuels);
    }
}

function deleteFuelType(fuelId) {
    console.log('deleteFuelType called with ID:', fuelId);
    if (confirm('Deactivate this fuel type? It will no longer be available for new transactions but historical data will be preserved.')) {
        submitDeleteFuelType(fuelId);
    }
}

async function submitFuelType() {
    console.log('submitFuelType called');
    
    // Get form values
    const fuelTypeId = document.getElementById('fuelTypeId').value;
    const fuelName = document.getElementById('fuelTypeName').value;
    const minimumStock = document.getElementById('minimumStock').value;
    const currentPrice = document.getElementById('currentPrice').value;
    const status = document.getElementById('fuelTypeStatus').value;
    const initialStock = document.getElementById('initialStock').value;
    
    console.log('Form values:', {
        fuelTypeId: fuelTypeId,
        fuelName: fuelName,
        minimumStock: minimumStock,
        currentPrice: currentPrice,
        status: status,
        initialStock: initialStock
    });
    
    // Validate required fields
    if (!fuelName || !minimumStock || !currentPrice || !status) {
        showNotification('Please fill in all required fields', 'error');
        return;
    }
    
    // Validate numbers
    if (isNaN(minimumStock) || minimumStock < 0) {
        showNotification('Minimum Stock must be a positive number', 'error');
        return;
    }
    
    if (isNaN(currentPrice) || currentPrice < 0) {
        showNotification('Current Price must be a positive number', 'error');
        return;
    }
    
    const formData = new FormData();
    
    if (fuelTypeId) {
        formData.append('action', 'update_fuel_type');
        formData.append('fuel_type_id', fuelTypeId);
        console.log('Action: update_fuel_type');
    } else {
        formData.append('action', 'add_fuel_type');
        console.log('Action: add_fuel_type');
    }
    
    formData.append('fuel_name', fuelName);
    formData.append('minimum_stock', minimumStock);
    formData.append('current_price', currentPrice);
    formData.append('status', status);
    
    if (!fuelTypeId && initialStock) {
        formData.append('initial_stock', initialStock);
        console.log('Added initial_stock:', initialStock);
    }
    
    try {
        console.log('Sending request to ../api/fuel.php');
        const response = await fetch('../api/fuel.php', {
            method: 'POST',
            body: formData
        });
        
        console.log('Response status:', response.status);
        const result = await response.json();
        console.log('Response data:', result);
        
        if (result.success) {
            const message = fuelTypeId ? 'Fuel type updated successfully!' : 'Fuel type added successfully!';
            showNotification(message, 'success');
            console.log('Success! Closing modal and reloading inventory');
            closeModal('fuelTypeModal');
            await loadInventory();
            await loadMovements();
        } else {
            console.error('API returned error:', result.message);
            showNotification(result.message || 'Error saving fuel type', 'error');
        }
    } catch (error) {
        console.error('Fetch error:', error);
        showNotification('Error saving fuel type: ' + error.message, 'error');
    }
}

async function submitDeleteFuelType(fuelId) {
    const formData = new FormData();
    formData.append('action', 'delete_fuel_type');
    formData.append('fuel_type_id', fuelId);
    
    try {
        const response = await fetch('../api/fuel.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Fuel type deactivated successfully!', 'success');
            loadInventory();
            loadMovements();
        } else {
            showNotification(result.message || 'Error deactivating fuel type', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error deactivating fuel type', 'error');
    }
}

function quickAdjustStock(fuelId) {
    document.getElementById('adjustFuelType').value = fuelId;
    document.getElementById('adjustFuelType').dispatchEvent(new Event('change'));
    openModal('adjustStockModal');
}

</script>
