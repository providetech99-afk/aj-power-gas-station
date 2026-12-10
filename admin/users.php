<?php
$pageTitle = "User Management";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../config/database.php';

// Ensure only admin can access
requireAdminRole();

// Load pagination
$page = $_GET['page'] ?? 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

$users = [];
$totalUsers = 0;
$totalPages = 0;
$roles = [];

try {
    // Get roles
    $stmt = $pdo->query("SELECT * FROM roles ORDER BY role_name");
    $roles = $stmt->fetchAll();
    
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM users");
    $countStmt->execute();
    $totalUsers = $countStmt->fetchColumn();
    
    // Get users with role info
    $stmt = $pdo->prepare("
        SELECT u.id, u.username, u.full_name, u.email, u.contact_number, 
               u.status, u.last_login, r.role_name
        FROM users u
        LEFT JOIN roles r ON u.role_id = r.id
        ORDER BY u.created_at DESC
        LIMIT ?, ?
    ");
    $stmt->execute([$offset, $perPage]);
    $users = $stmt->fetchAll();
    
    $totalPages = ceil($totalUsers / $perPage);
} catch (PDOException $e) {
    error_log("Users Page Error: " . $e->getMessage());
    $users = [];
    $totalUsers = 0;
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
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">User Management</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Manage system users and permissions</p>
            </div>
            <button id="addUserBtn" class="btn-primary flex items-center gap-2">
                <i data-lucide="user-plus" class="w-5 h-5"></i>
                <span>Add User</span>
            </button>
        </div>
        
        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Users</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="totalUsers">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="users" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Active Users</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="activeUsers">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="user-check" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Administrators</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="adminUsers">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="shield" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Users Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <input 
                    type="text" 
                    id="searchInput" 
                    placeholder="Search users..."
                    class="form-input max-w-md"
                >
            </div>
            
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Last Login</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-8 text-gray-500">No users found</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                                <td><span class="badge <?php echo $user['role_name'] === 'Administrator' ? 'badge-info' : 'badge-secondary'; ?>"><?php echo htmlspecialchars($user['role_name'] ?? 'User'); ?></span></td>
                                <td class="text-sm"><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                                <td>
                                    <?php if ($user['status'] === 'active'): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php elseif ($user['status'] === 'inactive'): ?>
                                        <span class="badge badge-secondary">Inactive</span>
                                    <?php elseif ($user['status'] === 'suspended'): ?>
                                        <span class="badge badge-danger">Suspended</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Unknown</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <button onclick="editUser(<?php echo $user['id']; ?>)" class="text-green-600 hover:text-green-700" title="Edit">
                                            <i data-lucide="edit" class="w-4 h-4"></i>
                                        </button>
                                        <?php if ($user['id'] !== 1): ?>
                                        <button onclick="deleteUser(<?php echo $user['id']; ?>)" class="text-red-600 hover:text-red-700" title="Delete">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                        <?php endif; ?>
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
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        Showing <?php echo $users ? (($page - 1) * $perPage) + 1 : 0; ?> to <?php echo min($page * $perPage, $totalUsers); ?> of <?php echo $totalUsers; ?> users
                    </div>
                    <div class="flex gap-2">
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

<!-- Add/Edit User Modal -->
<div id="userModal" class="modal hidden">
    <div class="modal-content w-full max-w-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white" id="modalTitle">Add User</h3>
            <button onclick="closeModal('userModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="userForm">
            <input type="hidden" id="userId" name="user_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="form-label">Username *</label>
                    <input type="text" id="username" name="username" required class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Full Name *</label>
                    <input type="text" id="fullName" name="full_name" required class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Contact Number</label>
                    <input type="text" id="contactNumber" name="contact_number" class="form-input">
                </div>
                
                <div>
                    <label class="form-label">Role *</label>
                    <select id="roleId" name="role_id" required class="form-input">
                        <option value="">Select Role</option>
                        <?php foreach ($roles as $role): ?>
                        <option value="<?php echo $role['id']; ?>"><?php echo $role['role_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div id="statusGroup" style="display: none;">
                    <label class="form-label">Status</label>
                    <select id="status" name="status" class="form-input">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
            </div>
            
            <div id="passwordGroup" class="mb-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Password *</label>
                        <input type="password" id="password" name="password" class="form-input">
                        <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                    </div>
                    
                    <div>
                        <label class="form-label">Confirm Password *</label>
                        <input type="password" id="confirmPassword" name="confirm_password" class="form-input">
                    </div>
                </div>
            </div>
            
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('userModal')" class="flex-1 btn-secondary">Cancel</button>
                <button type="submit" class="flex-1 btn-primary">Save User</button>
            </div>
        </form>
    </div>
</div>

<script>
    let currentEditingUserId = null;
    
    // Add user
    document.getElementById('addUserBtn').addEventListener('click', function() {
        document.getElementById('modalTitle').textContent = 'Add User';
        document.getElementById('userForm').reset();
        document.getElementById('userId').value = '';
        document.getElementById('statusGroup').style.display = 'none';
        document.getElementById('passwordGroup').style.display = 'block';
        document.getElementById('password').required = true;
        document.getElementById('confirmPassword').required = true;
        openModal('userModal');
    });
    
    // Edit user
    function editUser(id) {
        currentEditingUserId = id;
        
        try {
            // Fetch user data from API
            const xhr = new XMLHttpRequest();
            xhr.open('GET', `../api/customers.php?action=get&id=${id}`, true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        const user = response.data;
                        document.getElementById('modalTitle').textContent = 'Edit User';
                        document.getElementById('userId').value = user.id;
                        document.getElementById('username').value = user.username || '';
                        document.getElementById('fullName').value = user.full_name || '';
                        document.getElementById('email').value = user.email || '';
                        document.getElementById('contactNumber').value = user.contact_number || '';
                        document.getElementById('status').value = user.status || 'active';
                        document.getElementById('statusGroup').style.display = 'block';
                        document.getElementById('passwordGroup').style.display = 'block';
                        document.getElementById('password').required = false;
                        document.getElementById('confirmPassword').required = false;
                        openModal('userModal');
                    }
                }
            };
            xhr.send();
        } catch (error) {
            console.error('Edit user error:', error);
            showToast('Error loading user', 'error');
        }
    }
    
    // Delete user
    function deleteUser(id) {
        if (!confirmAction('Are you sure you want to delete this user?')) return;
        
        try {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', `../api/customers.php?action=delete`, true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.onload = function() {
                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        showToast('User deleted successfully', 'success');
                        location.reload();
                    } else {
                        showToast(response.message, 'error');
                    }
                }
            };
            xhr.send(JSON.stringify({ customer_id: id }));
        } catch (error) {
            console.error('Delete user error:', error);
            showToast('Error deleting user', 'error');
        }
    }
    
    // Form submission
    document.getElementById('userForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        
        if (password && password !== confirmPassword) {
            showToast('Passwords do not match', 'error');
            return;
        }
        
        if (password && password.length < 6) {
            showToast('Password must be at least 6 characters', 'error');
            return;
        }
        
        // Send form data to API
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        const userId = document.getElementById('userId').value;
        
        try {
            showLoading();
            const xhr = new XMLHttpRequest();
            const action = userId ? 'update' : 'create';
            xhr.open('POST', `../api/customers.php?action=${action}`, true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.onload = function() {
                hideLoading();
                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        showToast('User saved successfully', 'success');
                        closeModal('userModal');
                        setTimeout(() => location.reload(), 500);
                    } else {
                        showToast(response.message, 'error');
                    }
                }
            };
            xhr.send(JSON.stringify(data));
        } catch (error) {
            hideLoading();
            console.error('Form submission error:', error);
            showToast('Error saving user', 'error');
        }
    });
    
    // Search
    document.getElementById('searchInput').addEventListener('input', function() {
        const search = this.value.toLowerCase();
        const rows = document.querySelectorAll('#usersTableBody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(search) ? '' : 'none';
        });
    });
    
    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
