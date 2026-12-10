<?php
$pageTitle = "Inventory Management";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Ensure only admin can access
requireAdminRole();

// Get categories and suppliers for dropdowns
try {
    $stmt = $pdo->query("SELECT * FROM product_categories WHERE status = 'active' ORDER BY category_name");
    $categories = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT * FROM suppliers WHERE status = 'active' ORDER BY supplier_name");
    $suppliers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Inventory Page Error: " . $e->getMessage());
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
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Inventory Management</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Manage products and stock levels</p>
            </div>
            <div class="flex gap-2">
                <button id="addProductBtn" class="btn-primary flex items-center gap-2">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    <span>Add Product</span>
                </button>
                <button id="stockInBtn" class="btn-success flex items-center gap-2">
                    <i data-lucide="arrow-down-to-line" class="w-5 h-5"></i>
                    <span>Stock In</span>
                </button>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Products</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="totalProducts">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="package" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Low Stock Items</p>
                        <h3 class="text-2xl font-bold text-orange-600 mt-1" id="lowStockItems">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="alert-triangle" class="w-6 h-6 text-orange-600 dark:text-orange-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Out of Stock</p>
                        <h3 class="text-2xl font-bold text-red-600 mt-1" id="outOfStock">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-red-100 dark:bg-red-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-6 h-6 text-red-600 dark:text-red-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Active Products</p>
                        <h3 class="text-2xl font-bold text-green-600 mt-1" id="activeProducts">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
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
                        placeholder="Search products..."
                        class="form-input"
                    >
                </div>
                <div>
                    <select id="categoryFilter" class="form-input">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo $category['category_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <select id="stockFilter" class="form-input">
                        <option value="">All Stock</option>
                        <option value="low">Low Stock</option>
                        <option value="out">Out of Stock</option>
                        <option value="normal">Normal Stock</option>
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
        
        <!-- Products Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Product Code</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Cost Price</th>
                            <th>Selling Price</th>
                            <th>Current Stock</th>
                            <th>Min Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="productsTableBody">
                        <tr>
                            <td colspan="9" class="text-center py-8">
                                <div class="spinner mx-auto"></div>
                                <p class="text-gray-500 mt-2">Loading products...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                <div class="flex justify-between items-center">
                    <div class="text-sm text-gray-600 dark:text-gray-400" id="paginationInfo">
                        Showing 0 of 0 products
                    </div>
                    <div class="flex gap-2" id="paginationButtons"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Product Modal -->
<div id="productModal" class="modal hidden">
    <div class="modal-content w-full max-w-3xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white" id="modalTitle">Add Product</h3>
            <button onclick="closeModal('productModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="productForm">
            <input type="hidden" id="productId" name="product_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">Product Name *</label>
                    <input type="text" id="productName" name="product_name" required class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Barcode</label>
                    <input type="text" id="barcode" name="barcode" class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Category</label>
                    <select id="categoryId" name="category_id" class="form-input">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo $category['category_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="form-label">Brand</label>
                    <input type="text" id="brand" name="brand" class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Unit of Measurement</label>
                    <select id="unitOfMeasurement" name="unit_of_measurement" class="form-input">
                        <option value="pcs">Pieces (pcs)</option>
                        <option value="box">Box</option>
                        <option value="bottle">Bottle</option>
                        <option value="can">Can</option>
                        <option value="pack">Pack</option>
                        <option value="kg">Kilogram (kg)</option>
                        <option value="liter">Liter (L)</option>
                    </select>
                </div>
                
                <div>
                    <label class="form-label">Supplier</label>
                    <select id="supplierId" name="supplier_id" class="form-input">
                        <option value="">Select Supplier</option>
                        <?php foreach ($suppliers as $supplier): ?>
                        <option value="<?php echo $supplier['id']; ?>"><?php echo $supplier['supplier_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="form-label">Cost Price *</label>
                    <input type="number" id="costPrice" name="cost_price" step="0.01" min="0" required class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Selling Price *</label>
                    <input type="number" id="sellingPrice" name="selling_price" step="0.01" min="0" required class="form-input">
                </div>
                
                <div id="currentStockGroup">
                    <label class="form-label">Current Stock</label>
                    <input type="number" id="currentStock" name="current_stock" step="0.01" min="0" value="0" class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Minimum Stock</label>
                    <input type="number" id="minimumStock" name="minimum_stock" step="0.01" min="0" value="0" class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Maximum Stock</label>
                    <input type="number" id="maximumStock" name="maximum_stock" step="0.01" min="0" class="form-input">
                </div>
                
                <div id="statusGroup" style="display: none;">
                    <label class="form-label">Status</label>
                    <select id="status" name="status" class="form-input">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="discontinued">Discontinued</option>
                    </select>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Description</label>
                <textarea id="description" name="description" rows="3" class="form-input"></textarea>
            </div>
            
            <div class="mb-4">
                <label class="flex items-center">
                    <input type="checkbox" id="earnsLoyaltyPoints" name="earns_loyalty_points" value="1" checked class="rounded border-gray-300">
                    <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Earns Loyalty Points</span>
                </label>
            </div>
            
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('productModal')" class="flex-1 btn-secondary">Cancel</button>
                <button type="submit" class="flex-1 btn-primary">Save Product</button>
            </div>
        </form>
    </div>
</div>

<!-- Stock Adjustment Modal -->
<div id="stockAdjustModal" class="modal hidden">
    <div class="modal-content w-full max-w-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Adjust Stock</h3>
            <button onclick="closeModal('stockAdjustModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="stockAdjustForm">
            <input type="hidden" id="adjustProductId">
            
            <div class="mb-4">
                <label class="form-label">Product</label>
                <input type="text" id="adjustProductName" readonly class="form-input bg-gray-100">
            </div>
            
            <div class="mb-4">
                <label class="form-label">Current Stock</label>
                <input type="text" id="adjustCurrentStock" readonly class="form-input bg-gray-100">
            </div>
            
            <div class="mb-4">
                <label class="form-label">New Quantity *</label>
                <input type="number" id="adjustNewQuantity" step="0.01" min="0" required class="form-input">
            </div>
            
            <div class="mb-4">
                <label class="form-label">Reason *</label>
                <textarea id="adjustReason" rows="3" required class="form-input"></textarea>
            </div>
            
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('stockAdjustModal')" class="flex-1 btn-secondary">Cancel</button>
                <button type="submit" class="flex-1 btn-primary">Adjust Stock</button>
            </div>
        </form>
    </div>
</div>

<script>
    let currentPage = 1;
    let currentSearch = '';
    let currentCategory = '';
    let currentStockFilter = '';
    
    // Load statistics
    async function loadStatistics() {
        try {
            const response = await fetch('../api/products.php?action=list&per_page=10000');
            const result = await response.json();
            
            if (result.success) {
                const products = result.data.products;
                document.getElementById('totalProducts').textContent = products.length;
                document.getElementById('lowStockItems').textContent = products.filter(p => p.current_stock <= p.minimum_stock && p.current_stock > 0).length;
                document.getElementById('outOfStock').textContent = products.filter(p => p.current_stock == 0).length;
                document.getElementById('activeProducts').textContent = products.filter(p => p.status === 'active').length;
            }
        } catch (error) {
            console.error('Load statistics error:', error);
        }
    }
    
    // Load products
    async function loadProducts(page = 1) {
        currentPage = page;
        
        try {
            showLoading();
            const response = await fetch(`../api/products.php?action=list&page=${page}&search=${currentSearch}&category_id=${currentCategory}&stock_status=${currentStockFilter}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                displayProducts(result.data.products);
                updatePagination(result.data);
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Load products error:', error);
            showToast('Error loading products', 'error');
        }
    }
    
    // Display products
    function displayProducts(products) {
        const tbody = document.getElementById('productsTableBody');
        
        if (products.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-8 text-gray-500">No products found</td></tr>';
            return;
        }
        
        tbody.innerHTML = products.map(product => {
            let stockBadge = '';
            if (product.current_stock == 0) {
                stockBadge = '<span class="badge badge-danger">Out of Stock</span>';
            } else if (product.current_stock <= product.minimum_stock) {
                stockBadge = '<span class="badge badge-warning">Low Stock</span>';
            }
            
            return `
                <tr>
                    <td class="font-medium text-gray-900 dark:text-white">${product.product_code}</td>
                    <td>${product.product_name}</td>
                    <td>${product.category_name || '-'}</td>
                    <td>${formatCurrency(product.cost_price)}</td>
                    <td class="font-semibold">${formatCurrency(product.selling_price)}</td>
                    <td>${formatNumber(product.current_stock, 2)} ${product.unit_of_measurement} ${stockBadge}</td>
                    <td>${formatNumber(product.minimum_stock, 2)}</td>
                    <td>
                        ${product.status === 'active' ? '<span class="badge badge-success">Active</span>' : ''}
                        ${product.status === 'inactive' ? '<span class="badge badge-secondary">Inactive</span>' : ''}
                        ${product.status === 'discontinued' ? '<span class="badge badge-danger">Discontinued</span>' : ''}
                    </td>
                    <td>
                        <div class="flex gap-2">
                            <button onclick="editProduct(${product.id})" class="text-green-600 hover:text-green-700" title="Edit">
                                <i data-lucide="edit" class="w-4 h-4"></i>
                            </button>
                            <button onclick="adjustStock(${product.id}, '${product.product_name}', ${product.current_stock})" class="text-blue-600 hover:text-blue-700" title="Adjust Stock">
                                <i data-lucide="settings" class="w-4 h-4"></i>
                            </button>
                            <button onclick="deleteProduct(${product.id})" class="text-red-600 hover:text-red-700" title="Delete">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
        
        lucide.createIcons();
    }
    
    // Update pagination
    function updatePagination(data) {
        document.getElementById('paginationInfo').textContent = 
            `Showing ${((data.page - 1) * data.per_page) + 1} to ${Math.min(data.page * data.per_page, data.total)} of ${data.total} products`;
        
        createPagination('paginationButtons', data.total_pages, data.page, loadProducts);
    }
    
    // Add product
    document.getElementById('addProductBtn').addEventListener('click', function() {
        document.getElementById('modalTitle').textContent = 'Add Product';
        document.getElementById('productForm').reset();
        document.getElementById('productId').value = '';
        document.getElementById('statusGroup').style.display = 'none';
        document.getElementById('currentStockGroup').style.display = 'block';
        openModal('productModal');
    });
    
    // Edit product
    async function editProduct(id) {
        try {
            showLoading();
            const response = await fetch(`../api/products.php?action=get&id=${id}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                const product = result.data;
                document.getElementById('modalTitle').textContent = 'Edit Product';
                document.getElementById('productId').value = product.id;
                document.getElementById('productName').value = product.product_name;
                document.getElementById('barcode').value = product.barcode || '';
                document.getElementById('categoryId').value = product.category_id || '';
                document.getElementById('brand').value = product.brand || '';
                document.getElementById('unitOfMeasurement').value = product.unit_of_measurement;
                document.getElementById('supplierId').value = product.supplier_id || '';
                document.getElementById('costPrice').value = product.cost_price;
                document.getElementById('sellingPrice').value = product.selling_price;
                document.getElementById('minimumStock').value = product.minimum_stock;
                document.getElementById('maximumStock').value = product.maximum_stock || '';
                document.getElementById('description').value = product.description || '';
                document.getElementById('earnsLoyaltyPoints').checked = product.earns_loyalty_points == 1;
                document.getElementById('status').value = product.status;
                document.getElementById('statusGroup').style.display = 'block';
                document.getElementById('currentStockGroup').style.display = 'none';
                openModal('productModal');
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Edit product error:', error);
            showToast('Error loading product', 'error');
        }
    }
    
    // Delete product
    async function deleteProduct(id) {
        if (!confirmAction('Are you sure you want to delete this product?')) return;
        
        try {
            showLoading();
            const response = await fetch('../api/products.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: id })
            });
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showToast('Product deleted successfully', 'success');
                loadProducts(currentPage);
                loadStatistics();
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Delete product error:', error);
            showToast('Error deleting product', 'error');
        }
    }
    
    // Adjust stock
    function adjustStock(id, name, currentStock) {
        document.getElementById('adjustProductId').value = id;
        document.getElementById('adjustProductName').value = name;
        document.getElementById('adjustCurrentStock').value = formatNumber(currentStock, 2);
        document.getElementById('adjustNewQuantity').value = currentStock;
        document.getElementById('adjustReason').value = '';
        openModal('stockAdjustModal');
    }
    
    // Form submissions
    document.getElementById('productForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        data.earns_loyalty_points = document.getElementById('earnsLoyaltyPoints').checked ? 1 : 0;
        
        const productId = document.getElementById('productId').value;
        const action = productId ? 'update' : 'create';
        
        try {
            showLoading();
            const response = await fetch(`../api/products.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showToast(result.message, 'success');
                closeModal('productModal');
                loadProducts(currentPage);
                loadStatistics();
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Form submission error:', error);
            showToast('Error saving product', 'error');
        }
    });
    
    document.getElementById('stockAdjustForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const data = {
            product_id: document.getElementById('adjustProductId').value,
            new_quantity: parseFloat(document.getElementById('adjustNewQuantity').value),
            reason: document.getElementById('adjustReason').value
        };
        
        try {
            showLoading();
            const response = await fetch('../api/products.php?action=adjust_stock', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showToast('Stock adjusted successfully', 'success');
                closeModal('stockAdjustModal');
                loadProducts(currentPage);
                loadStatistics();
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Stock adjust error:', error);
            showToast('Error adjusting stock', 'error');
        }
    });
    
    // Search
    document.getElementById('searchBtn').addEventListener('click', function() {
        currentSearch = document.getElementById('searchInput').value;
        currentCategory = document.getElementById('categoryFilter').value;
        currentStockFilter = document.getElementById('stockFilter').value;
        loadProducts(1);
    });
    
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') document.getElementById('searchBtn').click();
    });
    
    // Export
    document.getElementById('exportBtn').addEventListener('click', async function() {
        try {
            showLoading();
            const response = await fetch(`../api/products.php?action=list&per_page=10000&search=${currentSearch}&category_id=${currentCategory}&stock_status=${currentStockFilter}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                const data = result.data.products.map(p => ({
                    'Product Code': p.product_code,
                    'Product Name': p.product_name,
                    'Category': p.category_name,
                    'Cost Price': p.cost_price,
                    'Selling Price': p.selling_price,
                    'Current Stock': p.current_stock,
                    'Min Stock': p.minimum_stock,
                    'Status': p.status
                }));
                exportToCSV(data, 'inventory_' + new Date().toISOString().split('T')[0]);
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
                loadProducts();
                loadStatistics();
            }, 100);
        });
    } else {
        // DOM already loaded
        setTimeout(function() {
            loadProducts();
            loadStatistics();
        }, 100);
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
