<?php
$pageTitle = "Point of Sale";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Get active products and fuel types
try {
    $stmt = $pdo->query("
        SELECT * FROM products 
        WHERE status = 'active' 
        AND current_stock > 0
        ORDER BY product_name ASC
    ");
    $products = $stmt->fetchAll();
    
    $stmt = $pdo->query("
        SELECT * FROM fuel_types 
        WHERE status = 'active'
        ORDER BY fuel_name ASC
    ");
    $fuelTypes = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT * FROM product_categories WHERE status = 'active' ORDER BY category_name");
    $categories = $stmt->fetchAll();
    
    // Get active customers for dropdown
    $stmt = $pdo->query("
        SELECT id, full_name, customer_code, available_points 
        FROM customers 
        WHERE status = 'active'
        ORDER BY full_name ASC
    ");
    $customers = $stmt->fetchAll();
    
    // Get loyalty earning rule
    $stmt = $pdo->query("
        SELECT * FROM loyalty_rules 
        WHERE rule_type = 'earning' 
        AND status = 'active' 
        ORDER BY id ASC 
        LIMIT 1
    ");
    $loyaltyRule = $stmt->fetch();
    
    // Get system settings
    $taxRate = getSetting($pdo, 'tax_rate', 0);
    $taxEnabled = getSetting($pdo, 'tax_enabled', 0);
    
} catch (PDOException $e) {
    error_log("POS Error: " . $e->getMessage());
}
?>

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="lg:ml-64 min-h-screen bg-gray-100 dark:bg-gray-900">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>
    
    <!-- POS Content -->
    <div class="pt-20 px-6 pb-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left: Products & Search -->
            <div class="lg:col-span-2">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                    <div class="mb-4 flex flex-col sm:flex-row gap-3">
                        <!-- Search -->
                        <div class="flex-1">
                            <input 
                                type="text" 
                                id="productSearch"
                                placeholder="Search products or scan barcode..."
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                                autofocus
                            >
                        </div>
                        
                        <!-- Category Filter -->
                        <select 
                            id="categoryFilter"
                            class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                        >
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>"><?php echo $category['category_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                        
                        <!-- Fuel Toggle -->
                        <button 
                            id="toggleFuelBtn"
                            class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg flex items-center gap-2"
                        >
                            <i data-lucide="package" class="w-5 h-5"></i>
                            <span>Products</span>
                        </button>
                    </div>
                    
                    <!-- Fuel Grid (Displayed First) -->
                    <div id="fuelGrid" class="pos-grid" style="max-height: 600px; overflow-y: auto;">
                        <?php foreach ($fuelTypes as $fuel): ?>
                        <div class="product-card" 
                             data-id="<?php echo $fuel['id']; ?>"
                             data-type="fuel"
                             data-name="<?php echo htmlspecialchars($fuel['fuel_name']); ?>"
                             data-price="<?php echo $fuel['current_price']; ?>">
                            <div class="w-full h-24 bg-gradient-to-br from-green-400 to-blue-500 rounded mb-2 flex items-center justify-center">
                                <i data-lucide="fuel" class="w-12 h-12 text-white"></i>
                            </div>
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-1"><?php echo $fuel['fuel_name']; ?></h4>
                            <p class="text-lg font-bold text-blue-600"><?php echo formatCurrency($fuel['current_price']); ?>/L</p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Products Grid (Initially Hidden) -->
                    <div id="productsGrid" class="pos-grid hidden" style="max-height: 600px; overflow-y: auto;">
                        <?php foreach ($products as $product): ?>
                        <div class="product-card" 
                             data-id="<?php echo $product['id']; ?>"
                             data-type="product"
                             data-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                             data-price="<?php echo $product['selling_price']; ?>"
                             data-stock="<?php echo $product['current_stock']; ?>"
                             data-category="<?php echo $product['category_id']; ?>"
                             data-barcode="<?php echo $product['barcode']; ?>">
                            <?php if ($product['image_path']): ?>
                            <img src="<?php echo APP_URL . '/' . $product['image_path']; ?>" alt="<?php echo $product['product_name']; ?>" class="w-full h-24 object-cover rounded mb-2">
                            <?php else: ?>
                            <div class="w-full h-24 bg-gray-200 dark:bg-gray-700 rounded mb-2 flex items-center justify-center">
                                <i data-lucide="package" class="w-8 h-8 text-gray-400"></i>
                            </div>
                            <?php endif; ?>
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-1"><?php echo $product['product_name']; ?></h4>
                            <p class="text-lg font-bold text-blue-600"><?php echo formatCurrency($product['selling_price']); ?></p>
                            <p class="text-xs text-gray-500">Stock: <?php echo number_format($product['current_stock'], 2); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Right: Cart & Checkout -->
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 sticky top-24">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Current Sale</h3>
                    
                    <!-- Customer Info -->
                    <div class="mb-4">
                        <label class="form-label text-sm font-semibold mb-2 block">Select Customer</label>
                        <select id="customerDropdown" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white">
                            <option value="">-- Select Customer --</option>
                            <?php foreach ($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>" data-name="<?php echo htmlspecialchars($customer['full_name']); ?>" data-points="<?php echo $customer['available_points']; ?>">
                                <?php echo htmlspecialchars($customer['full_name']); ?> (<?php echo $customer['customer_code']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="customerInfo" class="hidden mt-2 p-3 bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-900/30 rounded-lg border border-green-200 dark:border-green-700 text-sm">
                            <p class="font-semibold text-green-900 dark:text-green-100" id="customerName"></p>
                            <p class="text-xs text-green-700 dark:text-green-300 mt-1" id="customerPoints"></p>
                        </div>
                        <button id="clearCustomerBtn" class="mt-2 w-full px-3 py-2 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 rounded-lg text-sm flex items-center justify-center gap-1">
                            <i data-lucide="x" class="w-4 h-4"></i>
                            <span>Clear Selection</span>
                        </button>
                    </div>
                    
                    <!-- Cart Items -->
                    <div id="cartItems" class="mb-4 space-y-2" style="max-height: 300px; overflow-y: auto;">
                        <p class="text-center text-gray-500 py-8">Cart is empty</p>
                    </div>
                    
                    <!-- Scanned Customer Panel (Hidden by default) -->
                    <div id="scannedCustomerPanel" class="mb-4 p-3 bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-900/30 rounded-lg border border-green-200 dark:border-green-700 text-sm hidden">
                        <p class="font-semibold text-green-900 dark:text-green-100" id="scannedCustomerName"></p>
                        <p class="text-xs text-green-700 dark:text-green-300 mt-1" id="scannedCustomerCode"></p>
                        <p class="text-xs text-green-700 dark:text-green-300" id="scannedCustomerPoints"></p>
                    </div>
                    
                    <!-- Points to Earn Display (Hidden by default) -->
                    <div id="pointsToEarnDisplay" class="mb-2 hidden">
                        <input type="hidden" id="pointsToEarn" value="0">
                    </div>
                    
                    <!-- Totals -->
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-4 space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 dark:text-gray-400">Subtotal:</span>
                            <span class="font-semibold text-gray-900 dark:text-white" id="subtotal">₱0.00</span>
                        </div>
                        
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 dark:text-gray-400">Discount:</span>
                            <span class="font-semibold text-gray-900 dark:text-white" id="discount">₱0.00</span>
                        </div>
                        
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 dark:text-gray-400">Points Redeemed:</span>
                            <span class="font-semibold text-gray-900 dark:text-white" id="pointsRedeemed">₱0.00</span>
                        </div>
                        
                        <?php if ($taxEnabled): ?>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 dark:text-gray-400">Tax (<?php echo $taxRate; ?>%):</span>
                            <span class="font-semibold text-gray-900 dark:text-white" id="tax">₱0.00</span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="flex justify-between text-lg font-bold border-t border-gray-200 dark:border-gray-700 pt-2">
                            <span class="text-gray-900 dark:text-white">Total:</span>
                            <span class="text-blue-600" id="total">₱0.00</span>
                        </div>
                        
                        <div class="text-xs text-gray-500 text-right" id="loyaltyPoints">
                            Loyalty Points to Earn: 0
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="mt-4 space-y-2">
                        <button 
                            id="checkoutBtn"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg flex items-center justify-center gap-2"
                        >
                            <i data-lucide="credit-card" class="w-5 h-5"></i>
                            <span>Checkout</span>
                        </button>
                        
                        <button 
                            id="clearCartBtn"
                            class="w-full bg-red-600 hover:bg-red-700 text-white font-semibold py-2 rounded-lg flex items-center justify-center gap-2"
                        >
                            <i data-lucide="trash-2" class="w-5 h-5"></i>
                            <span>Clear Cart</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Fuel Quantity Modal -->
<div id="fuelModal" class="modal hidden">
    <div class="modal-content w-full max-w-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Add Fuel</h3>
            <button onclick="closeModal('fuelModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <div class="mb-4">
            <label class="form-label">Fuel Type</label>
            <input type="text" id="fuelName" readonly class="form-input bg-gray-100">
        </div>
        
        <div class="mb-4">
            <label class="form-label">Price Per Liter (₱)</label>
            <input type="text" id="fuelPrice" readonly class="form-input bg-gray-100">
        </div>
        
        <div class="mb-4">
            <label class="form-label">Amount to Pump (₱)</label>
            <input type="number" id="fuelAmount" step="1" min="1" class="form-input" placeholder="Enter amount (e.g., 500)">
        </div>
        
        <div class="mb-4">
            <label class="form-label">Liters (Auto-calculated)</label>
            <input type="text" id="fuelLiters" readonly class="form-input bg-gray-100" placeholder="0.00">
        </div>
        
        <div class="mb-4">
            <label class="form-label">Pump Number (Optional)</label>
            <input type="text" id="pumpNumber" class="form-input" placeholder="e.g., Pump 1">
        </div>
        
        <div class="flex gap-2">
            <button onclick="closeModal('fuelModal')" class="flex-1 btn-secondary">Cancel</button>
            <button id="addFuelBtn" class="flex-1 btn-primary">Add to Cart</button>
        </div>
    </div>
</div>

<!-- Hidden camera elements (not used in UI but needed for JS initialization) -->
<div style="display: none;">
    <video id="cameraPreview"></video>
    <canvas id="scanCanvas"></canvas>
    <button id="startCameraBtn" style="display: none;"></button>
    <button id="stopCameraBtn" style="display: none;"></button>
    <div id="modalCameraStatus" style="display: none;"></div>
    <input type="text" id="manualQRInput" style="display: none;">
</div>

<!-- Checkout Modal -->
<div id="checkoutModal" class="modal hidden">
    <div class="modal-content w-full max-w-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Checkout</h3>
            <button onclick="closeModal('checkoutModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <!-- Customer Info Display -->
        <div id="checkoutCustomerInfo" class="mb-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg hidden">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm font-semibold text-blue-900 dark:text-blue-300" id="checkoutCustomerName"></p>
                    <p class="text-xs text-blue-700 dark:text-blue-400" id="checkoutCustomerPoints"></p>
                </div>
                <span class="text-xs px-3 py-1 bg-blue-200 dark:bg-blue-800 text-blue-900 dark:text-blue-100 rounded-full">Loyalty Member</span>
            </div>
        </div>
        
        <div class="mb-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
            <div class="flex justify-between items-center mb-2">
                <span class="text-gray-700 dark:text-gray-300">Total Amount:</span>
                <span class="text-2xl font-bold text-blue-600" id="checkoutTotal">₱0.00</span>
            </div>
        </div>
        
        <!-- Points to be Earned -->
        <div id="checkoutPointsEarned" class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-700 hidden">
            <div class="flex items-center gap-2">
                <i data-lucide="star" class="w-5 h-5 text-green-600"></i>
                <div>
                    <p class="text-sm font-semibold text-green-900 dark:text-green-100">Points to Earn</p>
                    <p class="text-xs text-green-700 dark:text-green-400" id="checkoutPointsText">0 points</p>
                </div>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="form-label">Payment Method</label>
                <select id="paymentMethod" class="form-input">
                    <option value="Cash">Cash</option>
                    <option value="GCash">GCash</option>
                    <option value="Maya">Maya</option>
                    <option value="Debit Card">Debit Card</option>
                    <option value="Credit Card">Credit Card</option>
                </select>
            </div>
            
            <div>
                <label class="form-label">Amount Received</label>
                <input type="number" id="amountReceived" step="0.01" min="0" class="form-input" placeholder="0.00">
            </div>
        </div>
        
        <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
            <div class="flex justify-between items-center">
                <span class="text-gray-700 dark:text-gray-300">Change:</span>
                <span class="text-2xl font-bold text-green-600" id="change">₱0.00</span>
            </div>
        </div>
        
        <!-- Scan result display for modal -->
        <div id="modalScannedResult" class="mb-4 p-3 bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-900/30 rounded-lg border border-green-200 dark:border-green-700 text-sm hidden">
            <p class="font-semibold text-green-900 dark:text-green-100" id="modalCustomerName"></p>
            <p class="text-xs text-green-700 dark:text-green-300" id="modalCustomerCode"></p>
            <p class="text-xs text-green-700 dark:text-green-300" id="modalCustomerPoints"></p>
        </div>
        
        <div class="flex gap-2">
            <button onclick="closeModal('checkoutModal')" class="flex-1 btn-secondary">Cancel</button>
            <button id="completePaymentBtn" class="flex-1 btn-success">Complete Payment</button>
            <button id="confirmScanBtn" class="hidden btn-primary">Confirm</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script src="https://cdn.jsdelivr.net/npm/instascan@1.0.0/js/instascan.min.js"></script>

<script>
    // QR Scanner Variables
    let video = document.getElementById('cameraPreview');
    let canvas = document.getElementById('scanCanvas');
    let cameraActive = false;
    let scanningInterval = null;
    let posScanner = null;
    let lastDetectedCode = null;
    let detectionAttempts = 0;
    
    // Cart data
    let cart = [];
    let selectedCustomer = null;
    let currentFuelItem = null;
    
    const loyaltyRule = <?php echo json_encode($loyaltyRule); ?>;
    const taxRate = <?php echo $taxRate; ?>;
    const taxEnabled = <?php echo $taxEnabled; ?>;
    
    // ============ QR SCANNER FUNCTIONS (STUBS) ============
    
    function startCamera() {
        console.log('startCamera called - not implemented');
        showToast('Camera functionality not fully implemented yet', 'info');
    }
    
    function stopCamera() {
        console.log('stopCamera called - not implemented');
        cameraActive = false;
    }
    
    function closeQRScanner() {
        console.log('closeQRScanner called');
        // Close QR scanner modal if it exists
    }
    
    // ============ QR SCANNER FUNCTIONS ============
    
    // Initialize camera
    function initCamera() {
        const startBtn = document.getElementById('startCameraBtn');
        const stopBtn = document.getElementById('stopCameraBtn');
        const modalStatus = document.getElementById('modalCameraStatus');
        
        if (startBtn) startBtn.addEventListener('click', startCamera);
        if (stopBtn) stopBtn.addEventListener('click', stopCamera);
        
        // Don't auto-start camera - only start when modal opens
        if (modalStatus) {
            modalStatus.textContent = 'Ready to Start';
            modalStatus.className = 'text-xs px-2 py-1 bg-gray-100 text-gray-800 rounded-full';
        }
    }
    
    // Manual QR input
    const scanCustomerBtn = document.getElementById('scanCustomerBtn');
    if (scanCustomerBtn) {
        scanCustomerBtn.addEventListener('click', function() {
            const cardNumber = prompt('Enter Card Number:');
            if (cardNumber) {
                scanCardNumber(cardNumber.trim());
            }
        });
    }
    
    // Customer dropdown selection
    const customerDropdown = document.getElementById('customerDropdown');
    if (customerDropdown) {
        customerDropdown.addEventListener('change', function() {
            const selectedValue = this.value;
            const selectedOption = this.options[this.selectedIndex];
            
            if (selectedValue) {
                // Get customer data from option attributes
                const customerName = selectedOption.dataset.name;
                const customerPoints = selectedOption.dataset.points;
                
                // Set selected customer
                selectedCustomer = {
                    id: parseInt(selectedValue),
                    customer_name: customerName,
                    available_points: parseInt(customerPoints)
                };
                
                // Update display
                const customerNameEl = document.getElementById('customerName');
                const customerPointsEl = document.getElementById('customerPoints');
                const customerInfoEl = document.getElementById('customerInfo');
                
                if (customerNameEl) customerNameEl.textContent = customerName;
                if (customerPointsEl) customerPointsEl.textContent = `Available Points: ${parseInt(customerPoints).toLocaleString('en-PH')}`;
                if (customerInfoEl) customerInfoEl.classList.remove('hidden');
                
                console.log('Customer selected:', selectedCustomer);
                updateCart();
                showToast('✅ Customer selected: ' + customerName, 'success');
            } else {
                selectedCustomer = null;
                const customerInfoEl = document.getElementById('customerInfo');
                if (customerInfoEl) customerInfoEl.classList.add('hidden');
                console.log('Customer cleared');
            }
        });
    }
    
    // Scan card by number
    async function scanCardNumber(cardNumber) {
        if (!cardNumber) {
            showToast('Please enter a card number', 'error');
            return;
        }
        
        try {
            showLoading();
            console.log('Scanning card:', cardNumber);
            
            // Use the correct API endpoint for scanning cards
            // The card number comes from the QR code
            const response = await fetch('../api/qrcode_simple.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'scan_card',
                    card_number: cardNumber.trim()
                })
            });
            
            console.log('API Response Status:', response.status);
            const result = await response.json();
            console.log('API Response Data:', result);
            hideLoading();
            
            if (result.success) {
                selectedCustomer = result.data;
                displayScannedCustomer(result.data);
                // Update right panel display
                const customerNameEl = document.getElementById('customerName');
                const customerPointsEl = document.getElementById('customerPoints');
                const customerInfoEl = document.getElementById('customerInfo');
                
                if (customerNameEl) customerNameEl.textContent = result.data.customer_name || '-';
                if (customerPointsEl) customerPointsEl.textContent = `Available Points: ${(result.data.available_points || 0).toLocaleString('en-PH')}`;
                if (customerInfoEl) customerInfoEl.classList.remove('hidden');
                
                showToast('✅ Customer card scanned successfully: ' + result.data.customer_name, 'success');
            } else {
                // Show detailed error message
                const errorMsg = result.message || 'Card not found';
                console.error('Scan Error:', errorMsg);
                showToast('❌ Error: ' + errorMsg, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Scan error:', error);
            showToast('❌ Error scanning card: ' + error.message, 'error');
        }
    }
    
    function displayScannedCustomer(customer) {
        try {
            console.log('Displaying scanned customer:', customer);
            
            // Update right panel customer info
            const panel = document.getElementById('scannedCustomerPanel');
            if (panel) {
                const scannedNameEl = document.getElementById('scannedCustomerName');
                const scannedCodeEl = document.getElementById('scannedCustomerCode');
                const scannedPointsEl = document.getElementById('scannedCustomerPoints');
                
                if (scannedNameEl) scannedNameEl.textContent = customer.customer_name || '-';
                if (scannedCodeEl) scannedCodeEl.textContent = `Code: ${customer.customer_code || '-'}`;
                if (scannedPointsEl) scannedPointsEl.textContent = (customer.available_points || 0).toLocaleString('en-PH');
                
                panel.classList.remove('hidden');
                console.log('Scanned customer panel updated');
            }
            
            // Update modal result display
            const modalNameEl = document.getElementById('modalCustomerName');
            const modalCodeEl = document.getElementById('modalCustomerCode');
            const modalPointsEl = document.getElementById('modalCustomerPoints');
            
            if (modalNameEl) modalNameEl.textContent = customer.customer_name || '-';
            if (modalCodeEl) modalCodeEl.textContent = customer.customer_code || '-';
            if (modalPointsEl) modalPointsEl.textContent = (customer.available_points || 0).toLocaleString('en-PH');
            
            const modalResult = document.getElementById('modalScannedResult');
            const confirmBtn = document.getElementById('confirmScanBtn');
            
            if (modalResult) modalResult.classList.remove('hidden');
            if (confirmBtn) confirmBtn.classList.remove('hidden');
            
            console.log('Modal display updated');
            
            updateCart(); // Recalculate points display
        } catch (error) {
            console.error('Error in displayScannedCustomer:', error);
            showToast('❌ Error displaying customer: ' + error.message, 'error');
        }
    }
    
    // Clear scanned customer
    const clearCustomerBtn = document.getElementById('clearCustomerBtn');
    if (clearCustomerBtn) {
        clearCustomerBtn.addEventListener('click', function() {
            selectedCustomer = null;
            const customerInfoEl = document.getElementById('customerInfo');
            if (customerInfoEl) customerInfoEl.classList.add('hidden');
            const customerSearchEl = document.getElementById('customerSearch');
            if (customerSearchEl) customerSearchEl.value = '';
            updateCart();
        });
    }
    
    // Confirm scan from modal
    const confirmScanBtn = document.getElementById('confirmScanBtn');
    if (confirmScanBtn) {
        confirmScanBtn.addEventListener('click', function() {
            closeQRScanner();
        });
    }
    
    // ============ EXISTING POS FUNCTIONS ============
    
    // Toggle between fuel and products
    const toggleFuelBtn = document.getElementById('toggleFuelBtn');
    if (toggleFuelBtn) {
        toggleFuelBtn.addEventListener('click', function() {
            const productsGrid = document.getElementById('productsGrid');
            const fuelGrid = document.getElementById('fuelGrid');
            
            if (!productsGrid || !fuelGrid) return;
            
            if (fuelGrid.classList.contains('hidden')) {
                fuelGrid.classList.remove('hidden');
                productsGrid.classList.add('hidden');
                this.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                this.classList.add('bg-green-600', 'hover:bg-green-700');
                this.innerHTML = '<i data-lucide="package" class="w-5 h-5"></i><span>Products</span>';
            } else {
                productsGrid.classList.remove('hidden');
                fuelGrid.classList.add('hidden');
                this.classList.remove('bg-green-600', 'hover:bg-green-700');
                this.classList.add('bg-blue-600', 'hover:bg-blue-700');
                this.innerHTML = '<i data-lucide="fuel" class="w-5 h-5"></i><span>Fuel</span>';
            }
            lucide.createIcons();
        });
    }
    
    // Product search
    const productSearchEl = document.getElementById('productSearch');
    if (productSearchEl) {
        productSearchEl.addEventListener('input', function() {
            const search = this.value.toLowerCase();
            const products = document.querySelectorAll('#productsGrid .product-card');
            
            products.forEach(product => {
                const name = product.dataset.name.toLowerCase();
                const barcode = product.dataset.barcode?.toLowerCase() || '';
                
                if (name.includes(search) || barcode.includes(search)) {
                    product.style.display = 'block';
                } else {
                    product.style.display = 'none';
                }
            });
        });
    }
    
    // Category filter
    const categoryFilterEl = document.getElementById('categoryFilter');
    if (categoryFilterEl) {
        categoryFilterEl.addEventListener('change', function() {
            const categoryId = this.value;
            const products = document.querySelectorAll('#productsGrid .product-card');
            
            products.forEach(product => {
                if (!categoryId || product.dataset.category === categoryId) {
                    product.style.display = 'block';
                } else {
                    product.style.display = 'none';
                }
            });
        });
    }
    
    // Add product to cart
    document.querySelectorAll('.product-card').forEach(card => {
        card.addEventListener('click', function() {
            const type = this.dataset.type;
            
            if (type === 'fuel') {
                // Open fuel modal
                currentFuelItem = {
                    id: this.dataset.id,
                    name: this.dataset.name,
                    price: parseFloat(this.dataset.price)
                };
                
                const fuelNameEl = document.getElementById('fuelName');
                const fuelPriceEl = document.getElementById('fuelPrice');
                const fuelAmountEl = document.getElementById('fuelAmount');
                const fuelLitersEl = document.getElementById('fuelLiters');
                const pumpNumberEl = document.getElementById('pumpNumber');
                
                if (fuelNameEl) fuelNameEl.value = currentFuelItem.name;
                if (fuelPriceEl) fuelPriceEl.value = formatCurrency(currentFuelItem.price) + '/L';
                if (fuelAmountEl) fuelAmountEl.value = '';
                if (fuelLitersEl) fuelLitersEl.value = '';
                if (pumpNumberEl) pumpNumberEl.value = '';
                
                openModal('fuelModal');
            } else {
                // Add product directly
                addToCart({
                    id: this.dataset.id,
                    type: 'product',
                    name: this.dataset.name,
                    price: parseFloat(this.dataset.price),
                    stock: parseFloat(this.dataset.stock),
                    quantity: 1
                });
            }
        });
    });
    
    // Fuel amount input - calculate liters
    const fuelAmountEl = document.getElementById('fuelAmount');
    if (fuelAmountEl) {
        fuelAmountEl.addEventListener('input', function() {
            calculateFuelLiters();
        });
    }
    
    // Calculate fuel liters from amount
    function calculateFuelLiters() {
        const fuelAmountEl = document.getElementById('fuelAmount');
        const fuelLitersEl = document.getElementById('fuelLiters');
        
        const amount = parseFloat(fuelAmountEl?.value) || 0;
        const pricePerLiter = currentFuelItem?.price || 0;
        const liters = pricePerLiter > 0 ? amount / pricePerLiter : 0;
        
        if (fuelLitersEl) fuelLitersEl.value = liters.toFixed(2);
    }
    
    // Add fuel to cart
    const addFuelBtn = document.getElementById('addFuelBtn');
    if (addFuelBtn) {
        addFuelBtn.addEventListener('click', function() {
            const fuelAmountEl = document.getElementById('fuelAmount');
            const fuelLitersEl = document.getElementById('fuelLiters');
            const pumpNumberEl = document.getElementById('pumpNumber');
            const amount = parseFloat(fuelAmountEl?.value) || 0;
            const liters = parseFloat(fuelLitersEl?.value) || 0;
            const pumpNumber = pumpNumberEl?.value || '';
            
            if (!amount || amount <= 0) {
                showToast('Please enter valid amount to pump', 'error');
                return;
            }
            
            if (!liters || liters <= 0) {
                showToast('Invalid calculation - check amount and price', 'error');
                return;
            }
            
            addToCart({
                id: currentFuelItem.id,
                type: 'fuel',
                name: currentFuelItem.name,
                price: currentFuelItem.price,
                quantity: liters,
                pumpNumber: pumpNumber,
                totalAmount: amount
            });
            
            closeModal('fuelModal');
        });
    }
    
    // Add to cart function
    function addToCart(item) {
        const existingItem = cart.find(i => i.id === item.id && i.type === item.type);
        
        if (existingItem) {
            if (item.type === 'product' && existingItem.quantity + item.quantity > item.stock) {
                showToast('Insufficient stock', 'error');
                return;
            }
            existingItem.quantity += item.quantity;
        } else {
            cart.push(item);
        }
        
        updateCart();
        showToast('Item added to cart', 'success');
    }
    
    // Update cart display
    function updateCart() {
        const cartContainer = document.getElementById('cartItems');
        
        if (cart.length === 0) {
            cartContainer.innerHTML = '<p class="text-center text-gray-500 py-8">Cart is empty</p>';
            updateTotals();
            return;
        }
        
        cartContainer.innerHTML = cart.map((item, index) => {
            // For fuel items, show amount only (no calculation breakdown)
            if (item.type === 'fuel') {
                return `
                    <div class="cart-item">
                        <div class="flex-1">
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">${item.name}</h4>
                            <p class="text-xs text-gray-500">${item.quantity.toFixed(2)} L @ ${formatCurrency(item.price)}/L</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button class="text-red-600 hover:text-red-700" onclick="removeFromCart(${index})">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                        <div class="text-right ml-2">
                            <p class="text-sm font-bold text-gray-900 dark:text-white">${formatCurrency(item.totalAmount || item.price * item.quantity)}</p>
                        </div>
                    </div>
                `;
            } else {
                // For products, show quantity with controls
                return `
                    <div class="cart-item">
                        <div class="flex-1">
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">${item.name}</h4>
                            <p class="text-xs text-gray-500">${formatCurrency(item.price)}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="qty-control">
                                <button class="qty-btn" onclick="updateQuantity(${index}, -1)">
                                    <i data-lucide="minus" class="w-4 h-4"></i>
                                </button>
                                <span class="text-sm font-semibold w-12 text-center">${item.quantity.toFixed(2)}</span>
                                <button class="qty-btn" onclick="updateQuantity(${index}, 1)">
                                    <i data-lucide="plus" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <button class="text-red-600 hover:text-red-700" onclick="removeFromCart(${index})">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                        <div class="text-right ml-2">
                            <p class="text-sm font-bold text-gray-900 dark:text-white">${formatCurrency(item.price * item.quantity)}</p>
                        </div>
                    </div>
                `;
            }
        }).join('');
        
        lucide.createIcons();
        updateTotals();
    }
    
    // Update quantity
    function updateQuantity(index, delta) {
        const item = cart[index];
        const newQty = item.quantity + delta;
        
        if (newQty <= 0) {
            removeFromCart(index);
            return;
        }
        
        if (item.type === 'product' && newQty > item.stock) {
            showToast('Insufficient stock', 'error');
            return;
        }
        
        item.quantity = newQty;
        updateCart();
    }
    
    // Remove from cart
    function removeFromCart(index) {
        cart.splice(index, 1);
        updateCart();
        showToast('Item removed from cart', 'info');
    }
    
    // Clear cart
    const clearCartBtn = document.getElementById('clearCartBtn');
    if (clearCartBtn) {
        clearCartBtn.addEventListener('click', function() {
            if (confirmAction('Are you sure you want to clear the cart?')) {
                cart = [];
                updateCart();
                showToast('Cart cleared', 'info');
            }
        });
    }
    
    // Update totals
    function updateTotals() {
        const subtotal = cart.reduce((sum, item) => {
            // For fuel items, use totalAmount directly (what customer entered)
            if (item.type === 'fuel') {
                return sum + (item.totalAmount || item.price * item.quantity);
            }
            // For products, calculate normally
            return sum + (item.price * item.quantity);
        }, 0);
        
        const discount = 0; // Can be implemented
        const pointsRedeemed = 0; // Can be implemented
        const taxAmount = taxEnabled ? (subtotal - discount - pointsRedeemed) * (taxRate / 100) : 0;
        const total = subtotal - discount - pointsRedeemed + taxAmount;
        
        const subtotalEl = document.getElementById('subtotal');
        const discountEl = document.getElementById('discount');
        const pointsRedeemedEl = document.getElementById('pointsRedeemed');
        const taxEl = document.getElementById('tax');
        const totalEl = document.getElementById('total');
        const loyaltyPointsEl = document.getElementById('loyaltyPoints');
        const pointsToEarnEl = document.getElementById('pointsToEarn');
        
        if (subtotalEl) subtotalEl.textContent = formatCurrency(subtotal);
        if (discountEl) discountEl.textContent = formatCurrency(discount);
        if (pointsRedeemedEl) pointsRedeemedEl.textContent = formatCurrency(pointsRedeemed);
        if (taxEnabled && taxEl) taxEl.textContent = formatCurrency(taxAmount);
        if (totalEl) totalEl.textContent = formatCurrency(total);
        
        // Calculate loyalty points
        if (selectedCustomer && loyaltyRule) {
            const eligibleAmount = subtotal;
            const pointsToEarn = Math.floor(eligibleAmount / loyaltyRule.amount_spent) * loyaltyRule.points_value;
            if (loyaltyPointsEl) loyaltyPointsEl.textContent = `Loyalty Points to Earn: ${pointsToEarn}`;
            if (pointsToEarnEl) pointsToEarnEl.textContent = pointsToEarn;
            if (pointsToEarnEl) pointsToEarnEl.value = pointsToEarn;
        } else {
            if (loyaltyPointsEl) loyaltyPointsEl.textContent = 'Loyalty Points to Earn: 0';
            if (pointsToEarnEl) pointsToEarnEl.textContent = '0';
            if (pointsToEarnEl) pointsToEarnEl.value = '0';
        }
        
        // Enable/disable checkout
        const checkoutBtn = document.getElementById('checkoutBtn');
        if (checkoutBtn) checkoutBtn.disabled = cart.length === 0;
    }
    
    // Checkout
    const checkoutBtn = document.getElementById('checkoutBtn');
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', function() {
            if (cart.length === 0) {
                showToast('Cart is empty', 'error');
                return;
            }
            
            const subtotal = cart.reduce((sum, item) => {
                // For fuel items, use totalAmount directly
                if (item.type === 'fuel') {
                    return sum + (item.totalAmount || item.price * item.quantity);
                }
                // For products, calculate normally
                return sum + (item.price * item.quantity);
            }, 0);
            const taxAmount = taxEnabled ? subtotal * (taxRate / 100) : 0;
            const total = subtotal + taxAmount;
            
            const checkoutTotalEl = document.getElementById('checkoutTotal');
            const amountReceivedEl = document.getElementById('amountReceived');
            const changeEl = document.getElementById('change');
            
            if (checkoutTotalEl) checkoutTotalEl.textContent = formatCurrency(total);
            if (amountReceivedEl) amountReceivedEl.value = '';
            if (changeEl) changeEl.textContent = '₱0.00';
            
            // Show customer info if scanned
            if (selectedCustomer) {
                const checkoutCustomerInfoEl = document.getElementById('checkoutCustomerInfo');
                const checkoutCustomerNameEl = document.getElementById('checkoutCustomerName');
                const checkoutCustomerPointsEl = document.getElementById('checkoutCustomerPoints');
                const checkoutPointsEarnedEl = document.getElementById('checkoutPointsEarned');
                const checkoutPointsTextEl = document.getElementById('checkoutPointsText');
                
                if (checkoutCustomerInfoEl) checkoutCustomerInfoEl.classList.remove('hidden');
                if (checkoutCustomerNameEl) checkoutCustomerNameEl.textContent = selectedCustomer.customer_name;
                if (checkoutCustomerPointsEl) checkoutCustomerPointsEl.textContent = `Available Points: ${selectedCustomer.available_points.toLocaleString('en-PH')}`;
                
                // Show points to earn
                if (loyaltyRule) {
                    const pointsToEarn = Math.floor(subtotal / loyaltyRule.amount_spent) * loyaltyRule.points_value;
                    if (pointsToEarn > 0) {
                        if (checkoutPointsEarnedEl) checkoutPointsEarnedEl.classList.remove('hidden');
                        if (checkoutPointsTextEl) checkoutPointsTextEl.textContent = `${pointsToEarn} points will be added to loyalty account`;
                    } else {
                        if (checkoutPointsEarnedEl) checkoutPointsEarnedEl.classList.add('hidden');
                    }
                }
            } else {
                const checkoutCustomerInfoEl = document.getElementById('checkoutCustomerInfo');
                const checkoutPointsEarnedEl = document.getElementById('checkoutPointsEarned');
                
                if (checkoutCustomerInfoEl) checkoutCustomerInfoEl.classList.add('hidden');
                if (checkoutPointsEarnedEl) checkoutPointsEarnedEl.classList.add('hidden');
            }
            
            openModal('checkoutModal');
        });
    }
    
    // Amount received input
    const amountReceivedInput = document.getElementById('amountReceived');
    if (amountReceivedInput) {
        amountReceivedInput.addEventListener('input', function() {
            const checkoutTotalEl = document.getElementById('checkoutTotal');
            const changeEl = document.getElementById('change');
            
            if (!checkoutTotalEl || !changeEl) return;
            
            const totalText = checkoutTotalEl.textContent;
            const total = parseFloat(totalText.replace('₱', '').replace(/,/g, ''));
            const received = parseFloat(this.value) || 0;
            const change = received - total;
            
            changeEl.textContent = formatCurrency(Math.max(0, change));
        });
    }
    
    // Complete payment
    const completePaymentBtn = document.getElementById('completePaymentBtn');
    if (completePaymentBtn) {
        completePaymentBtn.addEventListener('click', async function() {
            const paymentMethodEl = document.getElementById('paymentMethod');
            const amountReceivedEl = document.getElementById('amountReceived');
            const paymentMethod = paymentMethodEl?.value || 'Cash';
            const amountReceived = parseFloat(amountReceivedEl?.value) || 0;
            
            const subtotal = cart.reduce((sum, item) => {
                // For fuel items, use totalAmount directly
                if (item.type === 'fuel') {
                    return sum + (item.totalAmount || item.price * item.quantity);
                }
                // For products, calculate normally
                return sum + (item.price * item.quantity);
            }, 0);
            const taxAmount = taxEnabled ? subtotal * (taxRate / 100) : 0;
            const total = subtotal + taxAmount;
            
            if (amountReceived < total) {
                showToast('Insufficient payment amount', 'error');
                return;
            }
            
            // Prepare sale data
            const saleData = {
                customer_id: selectedCustomer?.id || null,
                items: cart,
                subtotal: subtotal,
                tax_amount: taxAmount,
                total_amount: total,
                payment_method: paymentMethod,
                amount_received: amountReceived,
                change_amount: amountReceived - total
            };
            
            try {
                showLoading();
                
                // DEBUG LOGGING
                console.log('=== POS CHECKOUT DEBUG ===');
                console.log('Selected Customer:', selectedCustomer);
                console.log('Customer ID:', selectedCustomer?.id || null);
                console.log('Cart Items:', cart);
                console.log('Subtotal:', subtotal);
                console.log('Tax:', taxAmount);
                console.log('Total:', total);
                console.log('Full Sale Data:', saleData);
                
                const response = await fetch('../api/sales.php?action=create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(saleData)
                });
                
                console.log('API Response Status:', response.status);
                const result = await response.json();
                console.log('API Response:', result);
                hideLoading();
                
                if (result.success) {
                    console.log('✅ SALE SUCCESSFUL - Points should have been added');
                    showToast('Sale completed successfully!', 'success');
                    closeModal('checkoutModal');
                    
                    // Reset
                    cart = [];
                    selectedCustomer = null;
                    updateCart();
                    
                    const scannedPanelEl = document.getElementById('scannedCustomerPanel');
                    const manualQRInputEl = document.getElementById('manualQRInput');
                    if (scannedPanelEl) scannedPanelEl.classList.add('hidden');
                    if (manualQRInputEl) manualQRInputEl.value = '';
                    
                    // Open receipt in new window
                    if (result.data?.sale_id) {
                        window.open(`../api/receipt.php?id=${result.data.sale_id}`, '_blank');
                    }
                } else {
                    console.log('❌ SALE FAILED:', result.message);
                    showToast(result.message || 'Error processing sale', 'error');
                }
            } catch (error) {
                hideLoading();
                console.error('❌ Checkout error:', error);
                console.error('Error details:', error.message, error.stack);
                showToast('Error processing payment: ' + error.message, 'error');
            }
        });
    }
    
    // Initial load
    lucide.createIcons();
    initCamera();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
