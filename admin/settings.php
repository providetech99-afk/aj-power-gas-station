<?php
$pageTitle = "System Settings";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Ensure only admin can access
requireAdminRole();

// Get current settings
try {
    $stmt = $pdo->query("SELECT * FROM settings ORDER BY setting_group, setting_key");
    $allSettings = $stmt->fetchAll();
    
    // Group settings
    $settings = [];
    foreach ($allSettings as $setting) {
        $group = $setting['setting_group'] ?: 'other';
        if (!isset($settings[$group])) {
            $settings[$group] = [];
        }
        $settings[$group][] = $setting;
    }
} catch (PDOException $e) {
    error_log("Settings Page Error: " . $e->getMessage());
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
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">System Settings</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Configure system preferences and business information</p>
        </div>
        
        <form id="settingsForm" class="space-y-6">
            <!-- General Settings -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <i data-lucide="settings" class="w-5 h-5"></i>
                    General Settings
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Business Name</label>
                        <input type="text" name="business_name" value="<?php echo getSetting($pdo, 'business_name', 'AJ Power Gas Station'); ?>" class="form-input">
                    </div>
                    
                    <div>
                        <label class="form-label">Business Contact Number</label>
                        <input type="text" name="business_contact" value="<?php echo getSetting($pdo, 'business_contact', ''); ?>" class="form-input">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="form-label">Business Address</label>
                        <textarea name="business_address" rows="2" class="form-input"><?php echo getSetting($pdo, 'business_address', ''); ?></textarea>
                    </div>
                    
                    <div>
                        <label class="form-label">Business Email</label>
                        <input type="email" name="business_email" value="<?php echo getSetting($pdo, 'business_email', ''); ?>" class="form-input">
                    </div>
                    
                    <div>
                        <label class="form-label">Currency</label>
                        <input type="text" name="currency" value="<?php echo getSetting($pdo, 'currency', 'PHP'); ?>" class="form-input" readonly>
                    </div>
                    
                    <div>
                        <label class="form-label">Timezone</label>
                        <select name="timezone" class="form-input">
                            <option value="Asia/Manila" <?php echo getSetting($pdo, 'timezone', 'Asia/Manila') === 'Asia/Manila' ? 'selected' : ''; ?>>Asia/Manila (Philippine Time)</option>
                            <option value="Asia/Singapore">Asia/Singapore</option>
                            <option value="Asia/Hong_Kong">Asia/Hong Kong</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- POS Settings -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <i data-lucide="shopping-cart" class="w-5 h-5"></i>
                    POS Settings
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Tax Rate (%)</label>
                        <input type="number" name="tax_rate" step="0.01" min="0" value="<?php echo getSetting($pdo, 'tax_rate', '0'); ?>" class="form-input">
                    </div>
                    
                    <div>
                        <label class="form-label">Enable Tax Calculation</label>
                        <select name="tax_enabled" class="form-input">
                            <option value="1" <?php echo getSetting($pdo, 'tax_enabled', '0') == '1' ? 'selected' : ''; ?>>Yes</option>
                            <option value="0" <?php echo getSetting($pdo, 'tax_enabled', '0') == '0' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="form-label">Receipt Width (mm)</label>
                        <select name="receipt_width" class="form-input">
                            <option value="58" <?php echo getSetting($pdo, 'receipt_width', '80') == '58' ? 'selected' : ''; ?>>58mm</option>
                            <option value="80" <?php echo getSetting($pdo, 'receipt_width', '80') == '80' ? 'selected' : ''; ?>>80mm</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="form-label">Auto Print Receipt</label>
                        <select name="auto_print_receipt" class="form-input">
                            <option value="1" <?php echo getSetting($pdo, 'auto_print_receipt', '1') == '1' ? 'selected' : ''; ?>>Yes</option>
                            <option value="0" <?php echo getSetting($pdo, 'auto_print_receipt', '1') == '0' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="form-label">Transaction Number Prefix</label>
                        <input type="text" name="transaction_prefix" value="<?php echo getSetting($pdo, 'transaction_prefix', 'TXN'); ?>" class="form-input">
                    </div>
                    
                    <div>
                        <label class="form-label">Receipt Number Prefix</label>
                        <input type="text" name="receipt_prefix" value="<?php echo getSetting($pdo, 'receipt_prefix', 'RCT'); ?>" class="form-input">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="form-label">Receipt Footer Text</label>
                        <textarea name="receipt_footer" rows="2" class="form-input"><?php echo getSetting($pdo, 'receipt_footer', 'Thank you for your business!'); ?></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Loyalty Settings -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <i data-lucide="star" class="w-5 h-5"></i>
                    Loyalty Program Settings
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Enable Loyalty Points</label>
                        <select name="loyalty_points_enabled" class="form-input">
                            <option value="1" <?php echo getSetting($pdo, 'loyalty_points_enabled', '1') == '1' ? 'selected' : ''; ?>>Yes</option>
                            <option value="0" <?php echo getSetting($pdo, 'loyalty_points_enabled', '1') == '0' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="form-label">Amount Spent per 1 Point (₱)</label>
                        <input type="number" name="loyalty_points_per_amount" min="1" value="<?php echo getSetting($pdo, 'loyalty_points_per_amount', '100'); ?>" class="form-input">
                        <p class="text-xs text-gray-500 mt-1">Customer earns 1 point for every ₱X spent</p>
                    </div>
                    
                    <div>
                        <label class="form-label">Loyalty Card Expiry (Days)</label>
                        <input type="number" name="loyalty_card_expiry_days" min="0" value="<?php echo getSetting($pdo, 'loyalty_card_expiry_days', '0'); ?>" class="form-input">
                        <p class="text-xs text-gray-500 mt-1">0 = No expiry</p>
                    </div>
                    
                    <div>
                        <label class="form-label">Minimum Points for Redemption</label>
                        <input type="number" name="min_redemption_points" min="1" value="<?php echo getSetting($pdo, 'min_redemption_points', '50'); ?>" class="form-input">
                    </div>
                    
                    <div>
                        <label class="form-label">Redemption Requires Approval</label>
                        <select name="redemption_requires_approval" class="form-input">
                            <option value="1" <?php echo getSetting($pdo, 'redemption_requires_approval', '0') == '1' ? 'selected' : ''; ?>>Yes</option>
                            <option value="0" <?php echo getSetting($pdo, 'redemption_requires_approval', '0') == '0' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Inventory Settings -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <i data-lucide="package" class="w-5 h-5"></i>
                    Inventory Settings
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Low Stock Threshold</label>
                        <input type="number" name="low_stock_threshold" min="0" value="<?php echo getSetting($pdo, 'low_stock_threshold', '10'); ?>" class="form-input">
                        <p class="text-xs text-gray-500 mt-1">Alert when stock reaches this level</p>
                    </div>
                    
                    <div>
                        <label class="form-label">Inventory Costing Method</label>
                        <select name="stock_costing_method" class="form-input">
                            <option value="fifo" <?php echo getSetting($pdo, 'stock_costing_method', 'weighted_average') == 'fifo' ? 'selected' : ''; ?>>FIFO (First In, First Out)</option>
                            <option value="lifo" <?php echo getSetting($pdo, 'stock_costing_method', 'weighted_average') == 'lifo' ? 'selected' : ''; ?>>LIFO (Last In, First Out)</option>
                            <option value="weighted_average" <?php echo getSetting($pdo, 'stock_costing_method', 'weighted_average') == 'weighted_average' ? 'selected' : ''; ?>>Weighted Average</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="form-label">Stock Adjustment Approval</label>
                        <select name="stock_adjustment_approval" class="form-input">
                            <option value="1" <?php echo getSetting($pdo, 'stock_adjustment_approval', '0') == '1' ? 'selected' : ''; ?>>Required</option>
                            <option value="0" <?php echo getSetting($pdo, 'stock_adjustment_approval', '0') == '0' ? 'selected' : ''; ?>>Not Required</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Save Button -->
            <div class="flex justify-end gap-4">
                <button type="button" onclick="window.location.reload()" class="btn-secondary">
                    <i data-lucide="x" class="w-4 h-4 inline mr-2"></i>
                    Cancel
                </button>
                <button type="submit" class="btn-primary">
                    <i data-lucide="save" class="w-4 h-4 inline mr-2"></i>
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('settingsForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const settings = {};
        
        for (const [key, value] of formData.entries()) {
            settings[key] = value;
        }
        
        try {
            showLoading();
            
            // Save each setting
            const promises = Object.entries(settings).map(([key, value]) => 
                fetch('../api/settings.php?action=update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ setting_key: key, setting_value: value })
                })
            );
            
            await Promise.all(promises);
            
            hideLoading();
            showToast('Settings saved successfully!', 'success');
            
            // Reload after 1 second to reflect changes
            setTimeout(() => {
                window.location.reload();
            }, 1000);
            
        } catch (error) {
            hideLoading();
            console.error('Save settings error:', error);
            showToast('Error saving settings', 'error');
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
