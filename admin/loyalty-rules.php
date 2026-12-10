<?php
$pageTitle = "Loyalty Rules";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/header.php';

// Ensure only admin can access
requireAdminRole();

// Handle form submission
if ($_POST) {
    $action = $_POST['action'] ?? null;
    
    try {
        if ($action === 'create') {
            $stmt = $pdo->prepare("
                INSERT INTO loyalty_rules (rule_name, rule_type, applies_to, amount_spent, points_value, multiplier, minimum_purchase, valid_from, valid_until, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['rule_name'],
                $_POST['rule_type'],
                $_POST['applies_to'] ?? 'all',
                $_POST['amount_spent'],
                $_POST['points_value'],
                $_POST['multiplier'] ?? 1.00,
                $_POST['minimum_purchase'] ?? 0,
                $_POST['valid_from'] ?? null,
                $_POST['valid_until'] ?? null,
                $_POST['status'] ?? 'active'
            ]);
            
            logActivity($pdo, $_SESSION['user_id'], $_SESSION['username'], 'loyalty_rule_created', 'loyalty', 'Created loyalty rule: ' . $_POST['rule_name']);
            
            $_SESSION['success'] = 'Loyalty rule created successfully!';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
            
        } elseif ($action === 'update') {
            $stmt = $pdo->prepare("
                UPDATE loyalty_rules 
                SET rule_name = ?, rule_type = ?, applies_to = ?, amount_spent = ?, 
                    points_value = ?, multiplier = ?, minimum_purchase = ?, 
                    valid_from = ?, valid_until = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['rule_name'],
                $_POST['rule_type'],
                $_POST['applies_to'] ?? 'all',
                $_POST['amount_spent'],
                $_POST['points_value'],
                $_POST['multiplier'] ?? 1.00,
                $_POST['minimum_purchase'] ?? 0,
                $_POST['valid_from'] ?? null,
                $_POST['valid_until'] ?? null,
                $_POST['status'] ?? 'active',
                $_POST['rule_id']
            ]);
            
            logActivity($pdo, $_SESSION['user_id'], $_SESSION['username'], 'loyalty_rule_updated', 'loyalty', 'Updated loyalty rule: ' . $_POST['rule_name']);
            
            $_SESSION['success'] = 'Loyalty rule updated successfully!';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
            
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM loyalty_rules WHERE id = ?");
            $stmt->execute([$_POST['rule_id']]);
            
            logActivity($pdo, $_SESSION['user_id'], $_SESSION['username'], 'loyalty_rule_deleted', 'loyalty', 'Deleted loyalty rule');
            
            $_SESSION['success'] = 'Loyalty rule deleted successfully!';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    } catch (PDOException $e) {
        error_log("Loyalty Rules Error: " . $e->getMessage());
        $_SESSION['error'] = 'An error occurred: ' . $e->getMessage();
    }
}

// Get all loyalty rules
try {
    $stmt = $pdo->query("SELECT * FROM loyalty_rules ORDER BY rule_type DESC, created_at DESC");
    $rules = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Loyalty Rules Query Error: " . $e->getMessage());
    $rules = [];
}

// Get a rule for editing (if ID is provided)
$editRule = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM loyalty_rules WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editRule = $stmt->fetch();
}
?>

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="lg:ml-64 min-h-screen bg-gray-100 dark:bg-gray-900">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>
    
    <!-- Page Content -->
    <div class="pt-20 px-6 pb-6">
        <!-- Page Header -->
        <div class="mb-6 flex justify-between items-start">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Loyalty Rules</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Manage loyalty earning and redemption rules</p>
            </div>
            <button onclick="document.getElementById('addRuleModal').classList.remove('hidden')" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg flex items-center gap-2">
                <i data-lucide="plus" class="w-5 h-5"></i>
                <span>Add Rule</span>
            </button>
        </div>
        
        <!-- Alert Messages -->
        <?php if (isset($_SESSION['success'])): ?>
        <div class="mb-4 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700 rounded-lg flex items-center gap-2">
            <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
            <span class="text-green-800 dark:text-green-200"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
        <div class="mb-4 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 rounded-lg flex items-center gap-2">
            <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
            <span class="text-red-800 dark:text-red-200"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
        </div>
        <?php endif; ?>
        
        <!-- Rules Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900 dark:text-white">Rule Name</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900 dark:text-white">Type</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900 dark:text-white">Amount Spent</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900 dark:text-white">Points/Value</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900 dark:text-white">Status</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900 dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($rules as $rule): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-6 py-4">
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white"><?php echo $rule['rule_name']; ?></p>
                                <p class="text-xs text-gray-500">Applies to: <?php echo ucfirst($rule['applies_to']); ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-sm font-semibold <?php echo $rule['rule_type'] === 'earning' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-200' : 'bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-200'; ?>">
                                <?php echo ucfirst($rule['rule_type']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-900 dark:text-white">₱<?php echo number_format($rule['amount_spent'], 2); ?></td>
                        <td class="px-6 py-4 text-gray-900 dark:text-white"><?php echo $rule['points_value']; ?> x <?php echo $rule['multiplier']; ?></td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-sm font-semibold <?php echo $rule['status'] === 'active' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-200' : 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                                <?php echo ucfirst($rule['status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 flex gap-2">
                            <form method="GET" class="inline">
                                <input type="hidden" name="edit" value="<?php echo $rule['id']; ?>">
                                <button type="submit" class="px-3 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded hover:bg-blue-200 dark:hover:bg-blue-900/50 text-sm">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this rule?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="rule_id" value="<?php echo $rule['id']; ?>">
                                <button type="submit" class="px-3 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 rounded hover:bg-red-200 dark:hover:bg-red-900/50 text-sm">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($rules)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center">
                            <p class="text-gray-500 dark:text-gray-400">No loyalty rules found. <a href="javascript:void(0)" onclick="document.getElementById('addRuleModal').classList.remove('hidden')" class="text-blue-600 hover:text-blue-700">Create one now</a></p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Rule Modal -->
<div id="addRuleModal" class="modal hidden">
    <div class="modal-content w-full max-w-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white"><?php echo $editRule ? 'Edit' : 'Add'; ?> Loyalty Rule</h3>
            <button onclick="document.getElementById('addRuleModal').classList.add('hidden'); window.location.href='<?php echo $_SERVER['PHP_SELF']; ?>'" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="<?php echo $editRule ? 'update' : 'create'; ?>">
            <?php if ($editRule): ?>
            <input type="hidden" name="rule_id" value="<?php echo $editRule['id']; ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Rule Name</label>
                    <input type="text" name="rule_name" class="form-input" value="<?php echo $editRule['rule_name'] ?? ''; ?>" required>
                </div>
                
                <div>
                    <label class="form-label">Rule Type</label>
                    <select name="rule_type" class="form-input" required>
                        <option value="earning" <?php echo ($editRule['rule_type'] ?? null) === 'earning' ? 'selected' : ''; ?>>Earning</option>
                        <option value="redemption" <?php echo ($editRule['rule_type'] ?? null) === 'redemption' ? 'selected' : ''; ?>>Redemption</option>
                    </select>
                </div>
                
                <div>
                    <label class="form-label">Applies To</label>
                    <select name="applies_to" class="form-input">
                        <option value="all" <?php echo ($editRule['applies_to'] ?? 'all') === 'all' ? 'selected' : ''; ?>>All</option>
                        <option value="products" <?php echo ($editRule['applies_to'] ?? null) === 'products' ? 'selected' : ''; ?>>Products Only</option>
                        <option value="fuel" <?php echo ($editRule['applies_to'] ?? null) === 'fuel' ? 'selected' : ''; ?>>Fuel Only</option>
                        <option value="categories" <?php echo ($editRule['applies_to'] ?? null) === 'categories' ? 'selected' : ''; ?>>Specific Categories</option>
                    </select>
                </div>
                
                <div>
                    <label class="form-label">Amount Spent (₱)</label>
                    <input type="number" name="amount_spent" class="form-input" value="<?php echo $editRule['amount_spent'] ?? '100'; ?>" step="0.01" required>
                </div>
                
                <div>
                    <label class="form-label">Points/Value Earned</label>
                    <input type="number" name="points_value" class="form-input" value="<?php echo $editRule['points_value'] ?? '1'; ?>" step="0.01" required>
                </div>
                
                <div>
                    <label class="form-label">Multiplier</label>
                    <input type="number" name="multiplier" class="form-input" value="<?php echo $editRule['multiplier'] ?? '1'; ?>" step="0.01">
                </div>
                
                <div>
                    <label class="form-label">Minimum Purchase (₱)</label>
                    <input type="number" name="minimum_purchase" class="form-input" value="<?php echo $editRule['minimum_purchase'] ?? '0'; ?>" step="0.01">
                </div>
                
                <div>
                    <label class="form-label">Valid From</label>
                    <input type="date" name="valid_from" class="form-input" value="<?php echo $editRule['valid_from'] ?? ''; ?>">
                </div>
                
                <div>
                    <label class="form-label">Valid Until</label>
                    <input type="date" name="valid_until" class="form-input" value="<?php echo $editRule['valid_until'] ?? ''; ?>">
                </div>
                
                <div>
                    <label class="form-label">Status</label>
                    <select name="status" class="form-input">
                        <option value="active" <?php echo ($editRule['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($editRule['status'] ?? null) === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
            
            <div class="border-t border-gray-200 dark:border-gray-700 pt-4 flex gap-2">
                <button type="button" onclick="document.getElementById('addRuleModal').classList.add('hidden'); window.location.href='<?php echo $_SERVER['PHP_SELF']; ?>'" class="flex-1 btn-secondary">Cancel</button>
                <button type="submit" class="flex-1 btn-primary"><?php echo $editRule ? 'Update' : 'Create'; ?> Rule</button>
            </div>
        </form>
    </div>
</div>

<script>
    lucide.createIcons();
    
    // If editing, show the modal automatically
    <?php if ($editRule): ?>
    document.getElementById('addRuleModal').classList.remove('hidden');
    <?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
