<?php
/**
 * QR Code Scanner Module - Cashier & Admin
 * Scans loyalty card QR codes and applies points to transactions
 */

$pageTitle = "QR Code Scanner - Apply Loyalty Points";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../config/database.php';

// Check permissions
if (!in_array($_SESSION['role'] ?? '', ['admin', 'cashier'])) {
    die('Access denied');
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
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">QR Code Scanner</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Scan loyalty cards and apply points to transactions</p>
        </div>
        
        <!-- Scanner Section -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- QR Scanner Input -->
            <div class="lg:col-span-2">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Scan Loyalty Card</h2>
                    
                    <!-- Scanner Instructions -->
                    <div class="mb-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                        <div class="flex items-start gap-3">
                            <i data-lucide="info" class="w-5 h-5 text-blue-600 dark:text-blue-400 mt-0.5 flex-shrink-0"></i>
                            <div>
                                <h3 class="font-semibold text-blue-900 dark:text-blue-300">📝 Quick Instructions</h3>
                                <p class="text-sm text-blue-800 dark:text-blue-400 mt-1">
                                    <strong>Method 1 (Easiest):</strong> Type or paste card number in the field below and press Enter<br>
                                    <strong>Method 2 (Camera):</strong> Click "Start Scanner" to use camera - Point at QR code
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Manual QR Input (Primary) -->
                    <div class="mb-4">
                        <label class="form-label">Card Number / QR Code *</label>
                        <div class="flex gap-2">
                            <input 
                                type="text" 
                                id="qrInput" 
                                placeholder="Paste QR code or enter card number (e.g., LC-2024-00001)"
                                class="form-input flex-1"
                                autocomplete="off"
                                autofocus
                            >
                            <button onclick="clearQRInput()" class="btn-secondary px-4" title="Clear">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Type card number and press ENTER to scan</p>
                    </div>
                </div>
            </div>
            
            <!-- Scanned Card Info -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Card Details</h2>
                
                <div id="cardInfo" class="hidden space-y-4">
                    <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Customer Name</p>
                        <p class="text-lg font-semibold text-gray-900 dark:text-white" id="scanCustomerName">-</p>
                    </div>
                    
                    <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Customer Code</p>
                        <p class="text-lg font-semibold text-gray-900 dark:text-white" id="scanCustomerCode">-</p>
                    </div>
                    
                    <div class="p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Available Points</p>
                        <p class="text-lg font-semibold text-purple-600 dark:text-purple-400" id="scanAvailablePoints">-</p>
                    </div>
                    
                    <div class="p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Card Number</p>
                        <p class="text-sm font-mono text-gray-900 dark:text-white" id="scanCardNumber">-</p>
                    </div>
                </div>
                
                <div id="noCardInfo" class="text-center py-8 text-gray-500 dark:text-gray-400">
                    <i data-lucide="credit-card" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                    <p>No card scanned yet</p>
                </div>
            </div>
        </div>
        
        <!-- Transaction Section -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6" id="transactionSection" style="display: none;">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Apply Points to Transaction</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">Transaction Amount (PHP) *</label>
                    <input 
                        type="number" 
                        id="transactionAmount" 
                        placeholder="Enter amount and press ENTER"
                        class="form-input"
                        min="0.01"
                        step="0.01"
                        autocomplete="off"
                    >
                    <p class="text-xs text-gray-500 mt-1">💡 Press ENTER to apply points instantly</p>
                </div>
                
                <div>
                    <label class="form-label">Transaction Type *</label>
                    <select id="transactionType" class="form-input">
                        <option value="both">Fuel & Products</option>
                        <option value="fuel">Fuel Only</option>
                        <option value="products">Products Only</option>
                    </select>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Reference/Invoice Number (Optional)</label>
                <input 
                    type="text" 
                    id="transactionRef" 
                    placeholder="Enter reference number"
                    class="form-input"
                    autocomplete="off"
                >
            </div>
            
            <div class="grid grid-cols-2 gap-2">
                <button onclick="applyPoints()" class="btn-primary flex items-center justify-center gap-2 py-2">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    <span>Apply Points</span>
                </button>
                <button onclick="resetScanner()" class="btn-secondary flex items-center justify-center gap-2 py-2">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Scan Another</span>
                </button>
            </div>
        </div>
        
        <!-- Points Applied Result -->
        <div id="resultSection" class="hidden mb-6 p-6 bg-green-50 dark:bg-green-900/20 rounded-lg border-l-4 border-green-500">
            <h3 class="text-lg font-semibold text-green-900 dark:text-green-300 mb-2">Points Applied Successfully!</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Points Earned</p>
                    <p class="text-2xl font-bold text-green-600" id="pointsEarned">0</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Transaction Amount</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white" id="amountApplied">₱0.00</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">New Balance</p>
                    <p class="text-2xl font-bold text-blue-600" id="newBalance">0</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Total Earned</p>
                    <p class="text-2xl font-bold text-purple-600" id="totalEarned">0</p>
                </div>
            </div>
        </div>
        
        <!-- Recent Transactions -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Recent Transactions</h2>
            </div>
            
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Points Earned</th>
                            <th>Reference</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="recentTransactionsTable">
                        <tr>
                            <td colspan="6" class="text-center py-8 text-gray-500">No transactions yet</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    let currentCardData = null;
    
    // Process QR data
    async function processQRData(qrData) {
        if (!qrData || qrData.trim() === '') {
            return;
        }
        
        try {
            showLoading();
            console.log('Processing QR data:', qrData);
            
            // The QR code contains the card number (e.g., "LC-2024-00001")
            // We need to look it up using the qrcode_simple.php API
            console.log('Sending scan request with card_number:', qrData.trim());
            const response = await fetch('../api/qrcode_simple.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'scan_card',
                    card_number: qrData.trim()
                })
            });
            
            console.log('API Response Status:', response.status);
            const result = await response.json();
            console.log('API Response Data:', result);
            hideLoading();
            
            if (result.success) {
                currentCardData = result.data;
                displayCardInfo(result.data);
                showToast('✅ Card scanned successfully! ' + result.data.customer_name, 'success');
                document.getElementById('qrInput').value = '';
            } else {
                // Show detailed error message
                const errorMsg = result.message || 'Failed to scan card';
                console.error('Scan Error:', errorMsg);
                showToast('❌ Error: ' + errorMsg, 'error');
                
                isScanning = false;
                // Restart scanner after 2 seconds
                setTimeout(() => {
                    if (!isScanning) {
                        console.log('Restarting scanner after error...');
                        startCamera();
                    }
                }, 2000);
            }
        } catch (error) {
            hideLoading();
            console.error('Processing error:', error);
            showToast('❌ Error processing QR code: ' + error.message, 'error');
            isScanning = false;
            // Restart scanner after 2 seconds
            setTimeout(() => {
                if (!isScanning) {
                    console.log('Restarting scanner after exception...');
                    startCamera();
                }
            }, 2000);
        }
    }
    
    // Display card info
    function displayCardInfo(data) {
        try {
            console.log('displayCardInfo called with data:', data);
            
            // Log available elements on page
            console.log('Available elements check:');
            console.log('  - noCardInfo:', !!document.getElementById('noCardInfo'));
            console.log('  - cardInfo:', !!document.getElementById('cardInfo'));
            console.log('  - scanCustomerName:', !!document.getElementById('scanCustomerName'));
            console.log('  - scanCustomerCode:', !!document.getElementById('scanCustomerCode'));
            console.log('  - scanAvailablePoints:', !!document.getElementById('scanAvailablePoints'));
            console.log('  - scanCardNumber:', !!document.getElementById('scanCardNumber'));
            console.log('  - transactionSection:', !!document.getElementById('transactionSection'));
            
            // Hide no-card message, show card info
            const noCardInfo = document.getElementById('noCardInfo');
            const cardInfo = document.getElementById('cardInfo');
            const transactionSection = document.getElementById('transactionSection');
            
            // Store card data for later use
            if (data) {
                currentCardData = data;
            }
            
            // Show elements if they exist
            if (noCardInfo) {
                noCardInfo.classList.add('hidden');
            }
            if (cardInfo) {
                cardInfo.classList.remove('hidden');
            }
            if (transactionSection) {
                transactionSection.style.display = 'block';
            }
            
            // Update card information - safe with optional chaining
            const customerNameEl = document.getElementById('scanCustomerName');
            if (customerNameEl && data.customer_name) {
                customerNameEl.textContent = data.customer_name;
            }
            
            const customerCodeEl = document.getElementById('scanCustomerCode');
            if (customerCodeEl && data.customer_code) {
                customerCodeEl.textContent = data.customer_code;
            }
            
            const availablePointsEl = document.getElementById('scanAvailablePoints');
            if (availablePointsEl && data.available_points !== undefined) {
                availablePointsEl.textContent = formatNumber(data.available_points || 0, 0) + ' pts';
            }
            
            const cardNumberEl = document.getElementById('scanCardNumber');
            if (cardNumberEl && data.card_number) {
                cardNumberEl.textContent = data.card_number;
            }
            
            console.log('Card info displayed successfully:', data);
            
        } catch (error) {
            console.error('Error in displayCardInfo:', error);
            console.error('Error stack:', error.stack);
            console.error('Data was:', data);
            showToast('❌ Error displaying card info: ' + error.message, 'error');
        }
    }
    
    // Apply points
    async function applyPoints() {
        if (!currentCardData) {
            showToast('Please scan a card first', 'error');
            return;
        }
        
        const amount = parseFloat(document.getElementById('transactionAmount').value);
        const type = document.getElementById('transactionType').value;
        const ref = document.getElementById('transactionRef').value;
        
        if (!amount || amount <= 0) {
            showToast('Please enter a valid amount', 'error');
            return;
        }
        
        try {
            showLoading();
            
            // Use the correct endpoint for applying points
            const response = await fetch('../api/qrcode_simple.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'apply_points',
                    customer_id: currentCardData.customer_id,
                    card_id: currentCardData.card_id,
                    amount: amount,
                    transaction_type: type,
                    transaction_id: ref || 'SCAN-' + Date.now()
                })
            });
            
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showPointsAppliedResult(result.data);
                addToRecentTransactions({
                    customer_name: currentCardData.customer_name,
                    amount: amount,
                    points_earned: result.data.points_earned,
                    reference: ref
                });
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Apply error:', error);
            showToast('Error applying points', 'error');
        }
    }
    
    // Show result
    function showPointsAppliedResult(data) {
        document.getElementById('pointsEarned').textContent = formatNumber(data.points_earned, 0);
        document.getElementById('amountApplied').textContent = '₱' + formatNumber(data.transaction_amount, 2);
        document.getElementById('newBalance').textContent = formatNumber(data.available_points, 0);
        document.getElementById('totalEarned').textContent = formatNumber(data.total_points_earned, 0);
        
        document.getElementById('resultSection').classList.remove('hidden');
        
        setTimeout(() => {
            document.getElementById('resultSection').classList.add('hidden');
        }, 5000);
    }
    
    // Add to recent transactions
    function addToRecentTransactions(data) {
        const tbody = document.getElementById('recentTransactionsTable');
        const time = new Date().toLocaleTimeString();
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td class="text-sm">${time}</td>
            <td class="font-semibold">${data.customer_name}</td>
            <td>₱${formatNumber(data.amount, 2)}</td>
            <td class="font-semibold text-green-600">${formatNumber(data.points_earned, 0)} pts</td>
            <td class="text-xs text-gray-500">${data.reference || 'N/A'}</td>
            <td><span class="badge badge-success">Completed</span></td>
        `;
        
        tbody.innerHTML = '';
        tbody.appendChild(row);
    }
    
    // Clear input
    function clearQRInput() {
        document.getElementById('qrInput').value = '';
        document.getElementById('qrInput').focus();
    }
    
    // Reset scanner
    function resetScanner() {
        currentCardData = null;
        document.getElementById('qrInput').value = '';
        document.getElementById('transactionAmount').value = '';
        document.getElementById('transactionRef').value = '';
        document.getElementById('cardInfo').classList.add('hidden');
        document.getElementById('noCardInfo').classList.remove('hidden');
        document.getElementById('transactionSection').style.display = 'none';
        document.getElementById('resultSection').classList.add('hidden');
    }
    
    // Handle manual QR input - trigger on Enter key
    document.getElementById('qrInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && this.value.trim()) {
            e.preventDefault();
            processQRData(this.value.trim());
        }
    });
    
    // Auto-apply points on ENTER key in transaction amount field
    document.getElementById('transactionAmount').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            applyPoints();
        }
    });
    
    // Initial load
    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
