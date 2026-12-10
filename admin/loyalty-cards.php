<?php
$pageTitle = "Loyalty Card Management";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../config/database.php';

// Load loyalty cards data
$page = $_GET['page'] ?? 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

try {
    // Get statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loyalty_cards WHERE status = 'active'");
    $stmt->execute();
    $activeCards = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loyalty_cards");
    $stmt->execute();
    $totalCards = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loyalty_cards WHERE status = 'blocked'");
    $stmt->execute();
    $blockedCards = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loyalty_cards WHERE status = 'expired'");
    $stmt->execute();
    $expiredCards = $stmt->fetchColumn();
    
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM loyalty_cards lc JOIN customers c ON lc.customer_id = c.id");
    $countStmt->execute();
    $totalCount = $countStmt->fetchColumn();
    
    // Get loyalty cards
    $stmt = $pdo->prepare("
        SELECT lc.*, 
               c.customer_code, c.full_name as customer_name,
               c.contact_number, c.available_points
        FROM loyalty_cards lc
        JOIN customers c ON lc.customer_id = c.id
        ORDER BY lc.created_at DESC
        LIMIT ?, ?
    ");
    $stmt->execute([$offset, $perPage]);
    $cards = $stmt->fetchAll();
    
    $totalPages = ceil($totalCount / $perPage);
} catch (PDOException $e) {
    error_log("Error loading loyalty cards: " . $e->getMessage());
    $cards = [];
    $activeCards = 0;
    $totalCards = 0;
    $blockedCards = 0;
    $expiredCards = 0;
    $totalCount = 0;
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
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Loyalty Card Management</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Issue and manage customer loyalty cards</p>
            </div>
            <button id="issueCardBtn" class="btn-primary flex items-center gap-2">
                <i data-lucide="credit-card" class="w-5 h-5"></i>
                <span>Issue Card</span>
            </button>
        </div>
        
        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Active Cards</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="activeCards"><?php echo $activeCards; ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Total Cards</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="totalCards"><?php echo $totalCards; ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="credit-card" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Blocked Cards</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="blockedCards"><?php echo $blockedCards; ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-red-100 dark:bg-red-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-6 h-6 text-red-600 dark:text-red-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Expired Cards</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="expiredCards"><?php echo $expiredCards; ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-900 rounded-lg flex items-center justify-center">
                        <i data-lucide="alert-circle" class="w-6 h-6 text-yellow-600 dark:text-yellow-400"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <input 
                        type="text" 
                        id="searchInput" 
                        placeholder="Search by card number or customer..."
                        class="form-input"
                    >
                </div>
                <div>
                    <select id="statusFilter" class="form-input">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="blocked">Blocked</option>
                        <option value="expired">Expired</option>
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
        
        <!-- Cards Table -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Card Number</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Available Points</th>
                            <th>Issue Date</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="cardsTableBody">
                        <?php if (empty($cards)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-8 text-gray-500">No loyalty cards found</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($cards as $card): ?>
                            <tr>
                                <td class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($card['card_number']); ?></td>
                                <td>
                                    <div class="font-semibold"><?php echo htmlspecialchars($card['customer_name']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($card['customer_code']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($card['contact_number'] ?? '-'); ?></td>
                                <td class="font-semibold text-blue-600"><?php echo number_format($card['available_points'], 2); ?> pts</td>
                                <td><?php echo date('M d, Y', strtotime($card['issue_date'])); ?></td>
                                <td><?php echo $card['expiry_date'] ? date('M d, Y', strtotime($card['expiry_date'])) : 'No expiry'; ?></td>
                                <td>
                                    <?php if ($card['status'] === 'active'): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php elseif ($card['status'] === 'inactive'): ?>
                                        <span class="badge badge-secondary">Inactive</span>
                                    <?php elseif ($card['status'] === 'blocked'): ?>
                                        <span class="badge badge-danger">Blocked</span>
                                    <?php elseif ($card['status'] === 'expired'): ?>
                                        <span class="badge badge-warning">Expired</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <button onclick="viewQRCode(<?php echo $card['id']; ?>, '<?php echo htmlspecialchars($card['card_number']); ?>')" class="text-purple-600 hover:text-purple-700" title="View QR Code & ID Card">
                                            <i data-lucide="qr-code" class="w-4 h-4"></i>
                                        </button>
                                        <button onclick="updateCardStatus(<?php echo $card['id']; ?>, '<?php echo htmlspecialchars($card['card_number']); ?>', '<?php echo htmlspecialchars($card['status']); ?>')" class="text-blue-600 hover:text-blue-700" title="Update Status">
                                            <i data-lucide="edit" class="w-4 h-4"></i>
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
                        Showing <?php echo $cards ? (($page - 1) * $perPage) + 1 : 0; ?> to <?php echo min($page * $perPage, $totalCount); ?> of <?php echo $totalCount; ?> cards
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

<!-- Issue Card Modal -->
<div id="issueCardModal" class="modal hidden">
    <div class="modal-content w-full max-w-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Issue Loyalty Card</h3>
            <button onclick="closeModal('issueCardModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="issueCardForm">
            <div class="mb-4">
                <label class="form-label">Select Customer *</label>
                <select id="customerId" name="customer_id" required class="form-input">
                    <option value="">Choose a customer</option>
                </select>
                <p class="text-xs text-gray-500 mt-1">Only customers without active cards are shown</p>
            </div>
            
            <div class="mb-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg hidden" id="customerPreview">
                <h4 class="font-semibold text-blue-900 dark:text-blue-300 mb-2">Customer Information</h4>
                <p class="text-sm text-blue-800 dark:text-blue-400" id="customerDetails"></p>
            </div>
            
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('issueCardModal')" class="flex-1 btn-secondary">Cancel</button>
                <button type="submit" class="flex-1 btn-primary">Issue Card</button>
            </div>
        </form>
    </div>
</div>

<!-- QR Code and ID Card Modal -->
<div id="qrCodeModal" class="modal hidden">
    <div class="modal-content w-full max-w-2xl p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Loyalty Card ID Card</h3>
            <button onclick="closeModal('qrCodeModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <!-- ID Card Preview -->
        <div class="mb-6 flex justify-center">
            <div id="idCardPreview" class="w-80 bg-gradient-to-br from-blue-600 to-blue-800 text-white rounded-xl shadow-2xl overflow-hidden">
                <!-- Card Front -->
                <div class="p-6 relative h-auto">
                    <!-- Card Header -->
                    <div class="mb-6 text-center">
                        <div class="text-sm font-semibold tracking-widest opacity-75">AJ POWER</div>
                        <div class="text-xs opacity-50">GAS STATION</div>
                    </div>
                    
                    <!-- QR Code -->
                    <div class="mb-6 flex justify-center bg-white rounded p-3">
                        <img id="qrCodeImage" src="" alt="QR Code" class="w-40 h-40">
                    </div>
                    
                    <!-- Customer Details -->
                    <div class="text-center mb-6">
                        <div class="text-sm font-bold mb-1" id="cardCustomerName">Customer Name</div>
                        <div class="text-xs opacity-75" id="cardCustomerCode">CODE-000</div>
                    </div>
                    
                    <!-- Card Information -->
                    <div class="grid grid-cols-2 gap-4 text-xs mb-4">
                        <div>
                            <div class="opacity-75 text-xs">Card Number</div>
                            <div class="font-semibold text-sm" id="cardNumber">0000-0000-0000</div>
                        </div>
                        <div>
                            <div class="opacity-75 text-xs">Contact</div>
                            <div class="font-semibold text-sm" id="cardContact">+63-000-0000</div>
                        </div>
                    </div>
                    
                    <!-- Validity -->
                    <div class="grid grid-cols-2 gap-4 text-xs border-t border-blue-500 pt-4">
                        <div>
                            <div class="opacity-75 text-xs">Issue Date</div>
                            <div class="font-semibold" id="cardIssueDate">Jan 01, 2024</div>
                        </div>
                        <div>
                            <div class="opacity-75 text-xs">Expiry Date</div>
                            <div class="font-semibold" id="cardExpiryDate">Dec 31, 2025</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex gap-2 mb-4">
            <button onclick="printIDCard()" class="flex-1 btn-primary flex items-center justify-center gap-2">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Print Card</span>
            </button>
            <button onclick="downloadIDCard()" class="flex-1 btn-secondary flex items-center justify-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>Download</span>
            </button>
            <button onclick="closeModal('qrCodeModal')" class="flex-1 btn-secondary">Close</button>
        </div>
    </div>
</div>

<!-- Update Card Status Modal -->
<div id="updateStatusModal" class="modal hidden">
    <div class="modal-content w-full max-w-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Update Card Status</h3>
            <button onclick="closeModal('updateStatusModal')" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <form id="updateStatusForm">
            <input type="hidden" id="updateCardId">
            
            <div class="mb-4">
                <label class="form-label">Card Number</label>
                <input type="text" id="updateCardNumber" readonly class="form-input bg-gray-100">
            </div>
            
            <div class="mb-4">
                <label class="form-label">New Status *</label>
                <select id="updateStatus" required class="form-input">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="blocked">Blocked</option>
                    <option value="expired">Expired</option>
                </select>
            </div>
            
            <div class="flex gap-2">
                <button type="button" onclick="closeModal('updateStatusModal')" class="flex-1 btn-secondary">Cancel</button>
                <button type="submit" class="flex-1 btn-primary">Update Status</button>
            </div>
        </form>
    </div>
</div>

<script>
    let currentCardData = null;
    let currentPage = 1;
    let currentSearch = '';
    let currentStatus = '';
    
    // Load statistics
    async function loadStatistics() {
        try {
            const response = await fetch('../api/loyalty.php?action=list_cards&per_page=10000');
            const result = await response.json();
            
            if (result.success) {
                const cards = result.data.cards;
                document.getElementById('totalCards').textContent = cards.length;
                document.getElementById('activeCards').textContent = cards.filter(c => c.status === 'active').length;
                document.getElementById('blockedCards').textContent = cards.filter(c => c.status === 'blocked').length;
                document.getElementById('expiredCards').textContent = cards.filter(c => c.status === 'expired').length;
            }
        } catch (error) {
            console.error('Load statistics error:', error);
        }
    }
    
    // Load cards
    async function loadCards(page = 1) {
        currentPage = page;
        
        try {
            showLoading();
            const response = await fetch(`../api/loyalty.php?action=list_cards&page=${page}&search=${currentSearch}&status=${currentStatus}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                displayCards(result.data.cards);
                updatePagination(result.data);
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Load cards error:', error);
            showToast('Error loading cards', 'error');
        }
    }
    
    // Display cards
    function displayCards(cards) {
        const tbody = document.getElementById('cardsTableBody');
        
        if (cards.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-8 text-gray-500">No loyalty cards found</td></tr>';
            return;
        }
        
        tbody.innerHTML = cards.map(card => `
            <tr>
                <td class="font-medium text-gray-900 dark:text-white">${card.card_number}</td>
                <td>
                    <div class="font-semibold">${card.customer_name}</div>
                    <div class="text-xs text-gray-500">${card.customer_code}</div>
                </td>
                <td>${card.contact_number || '-'}</td>
                <td class="font-semibold text-blue-600">${formatNumber(card.available_points, 2)} pts</td>
                <td>${formatDate(card.issue_date)}</td>
                <td>${card.expiry_date ? formatDate(card.expiry_date) : 'No expiry'}</td>
                <td>
                    ${card.status === 'active' ? '<span class="badge badge-success">Active</span>' : ''}
                    ${card.status === 'inactive' ? '<span class="badge badge-secondary">Inactive</span>' : ''}
                    ${card.status === 'blocked' ? '<span class="badge badge-danger">Blocked</span>' : ''}
                    ${card.status === 'expired' ? '<span class="badge badge-warning">Expired</span>' : ''}
                </td>
                <td>
                    <div class="flex gap-2">
                        <button onclick="viewQRCode(${card.id}, '${card.card_number}')" class="text-purple-600 hover:text-purple-700" title="View QR Code & ID Card">
                            <i data-lucide="qr-code" class="w-4 h-4"></i>
                        </button>
                        <button onclick="updateCardStatus(${card.id}, '${card.card_number}', '${card.status}')" class="text-blue-600 hover:text-blue-700" title="Update Status">
                            <i data-lucide="edit" class="w-4 h-4"></i>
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
            `Showing ${((data.page - 1) * data.per_page) + 1} to ${Math.min(data.page * data.per_page, data.total)} of ${data.total} cards`;
        
        createPagination('paginationButtons', data.total_pages, data.page, loadCards);
    }
    
    // View QR Code and ID Card
    async function viewQRCode(cardId, cardNumber) {
        try {
            showLoading();
            const response = await fetch(`../api/qrcode_simple.php?action=get_qr_data&card_id=${cardId}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                currentCardData = result.data;
                displayIDCard(result.data);
                openModal('qrCodeModal');
            } else {
                showToast(result.message || 'Error loading QR code', 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Get QR data error:', error);
            showToast('Error loading QR code', 'error');
        }
    }
    
    // Display ID Card
    function displayIDCard(data) {
        document.getElementById('cardCustomerName').textContent = data.customer_name;
        document.getElementById('cardCustomerCode').textContent = data.customer_code;
        document.getElementById('cardNumber').textContent = data.card_number;
        document.getElementById('cardContact').textContent = data.contact_number || 'N/A';
        document.getElementById('cardIssueDate').textContent = formatDate(data.issue_date);
        document.getElementById('cardExpiryDate').textContent = data.expiry_date ? formatDate(data.expiry_date) : 'No expiry';
        
        // Display QR code from external service
        const qrImage = document.getElementById('qrCodeImage');
        qrImage.src = data.qr_code;
        qrImage.onerror = function() {
            console.error('QR image failed to load');
            this.src = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22300%22%3E%3Crect fill=%22%23fff%22 width=%22300%22 height=%22300%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 font-size=%2220%22 fill=%22%23000%22%3EQR Code Image%3C/text%3E%3C/svg%3E';
        };
        
        lucide.createIcons();
    }
    
    // Print ID Card
    function printIDCard() {
        if (!currentCardData) {
            showToast('No card data available', 'error');
            return;
        }
        
        const printWindow = window.open('', '', 'width=800,height=600');
        const cardHtml = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Loyalty Card - ${currentCardData.card_number}</title>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        margin: 20px;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        min-height: 100vh;
                        background: #f0f0f0;
                    }
                    .card-container {
                        width: 320px;
                        background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
                        color: white;
                        border-radius: 12px;
                        padding: 24px;
                        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                        text-align: center;
                    }
                    .card-header {
                        margin-bottom: 24px;
                    }
                    .card-header .brand {
                        font-size: 12px;
                        font-weight: bold;
                        letter-spacing: 2px;
                        opacity: 0.75;
                    }
                    .card-header .subtext {
                        font-size: 10px;
                        opacity: 0.5;
                    }
                    .qr-section {
                        margin-bottom: 24px;
                        display: flex;
                        justify-content: center;
                        background: white;
                        border-radius: 8px;
                        padding: 12px;
                    }
                    .qr-section img {
                        width: 160px;
                        height: 160px;
                        image-rendering: pixelated;
                    }
                    .customer-name {
                        font-size: 16px;
                        font-weight: bold;
                        margin-bottom: 4px;
                    }
                    .customer-code {
                        font-size: 11px;
                        opacity: 0.75;
                        margin-bottom: 16px;
                    }
                    .details-grid {
                        display: grid;
                        grid-template-columns: 1fr 1fr;
                        gap: 16px;
                        margin-bottom: 16px;
                        font-size: 11px;
                    }
                    .detail-item {
                        text-align: left;
                    }
                    .detail-label {
                        opacity: 0.75;
                        font-size: 9px;
                        margin-bottom: 2px;
                    }
                    .detail-value {
                        font-weight: bold;
                        font-size: 12px;
                    }
                    .validity-section {
                        border-top: 1px solid rgba(255,255,255,0.3);
                        padding-top: 16px;
                        display: grid;
                        grid-template-columns: 1fr 1fr;
                        gap: 16px;
                        font-size: 11px;
                    }
                    .validity-item {
                        text-align: left;
                    }
                    .validity-label {
                        opacity: 0.75;
                        font-size: 9px;
                        margin-bottom: 2px;
                    }
                    .validity-value {
                        font-weight: bold;
                        font-size: 12px;
                    }
                </style>
            </head>
            <body>
                <div class="card-container">
                    <div class="card-header">
                        <div class="brand">AJ POWER</div>
                        <div class="subtext">GAS STATION</div>
                    </div>
                    
                    <div class="qr-section">
                        <img src="${currentCardData.qr_code}" alt="QR Code" onload="window.print();">
                    </div>
                    
                    <div class="customer-name">${currentCardData.customer_name}</div>
                    <div class="customer-code">${currentCardData.customer_code}</div>
                    
                    <div class="details-grid">
                        <div class="detail-item">
                            <div class="detail-label">Card Number</div>
                            <div class="detail-value">${currentCardData.card_number}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Contact</div>
                            <div class="detail-value">${currentCardData.contact_number || 'N/A'}</div>
                        </div>
                    </div>
                    
                    <div class="validity-section">
                        <div class="validity-item">
                            <div class="validity-label">Issue Date</div>
                            <div class="validity-value">${formatDate(currentCardData.issue_date)}</div>
                        </div>
                        <div class="validity-item">
                            <div class="validity-label">Expiry Date</div>
                            <div class="validity-value">${currentCardData.expiry_date ? formatDate(currentCardData.expiry_date) : 'No expiry'}</div>
                        </div>
                    </div>
                </div>
            </body>
            </html>
        `;
        
        printWindow.document.write(cardHtml);
        printWindow.document.close();
        
        showToast('Print dialog opened', 'success');
    }
    
    // Download ID Card as Image
    function downloadIDCard() {
        if (!currentCardData) {
            showToast('No card data available', 'error');
            return;
        }
        
        // Create a temporary container to render HTML as image
        const container = document.createElement('div');
        container.style.cssText = 'position: absolute; left: -9999px; width: 320px; background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); color: white; border-radius: 12px; padding: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); text-align: center; font-family: Arial, sans-serif;';
        
        container.innerHTML = `
            <div style="margin-bottom: 24px;">
                <div style="font-size: 12px; font-weight: bold; letter-spacing: 2px; opacity: 0.75; margin-bottom: 8px;">AJ POWER</div>
                <div style="font-size: 10px; opacity: 0.5;">GAS STATION</div>
            </div>
            
            <div style="margin-bottom: 24px; display: flex; justify-content: center; background: white; border-radius: 8px; padding: 12px;">
                <img id="qrDownloadImage" src="${currentCardData.qr_code}" alt="QR Code" style="width: 160px; height: 160px; image-rendering: pixelated;">
            </div>
            
            <div style="font-size: 16px; font-weight: bold; margin-bottom: 4px;">${currentCardData.customer_name}</div>
            <div style="font-size: 11px; opacity: 0.75; margin-bottom: 16px;">${currentCardData.customer_code}</div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; font-size: 11px;">
                <div style="text-align: left;">
                    <div style="opacity: 0.75; font-size: 9px; margin-bottom: 2px;">Card Number</div>
                    <div style="font-weight: bold; font-size: 12px;">${currentCardData.card_number}</div>
                </div>
                <div style="text-align: left;">
                    <div style="opacity: 0.75; font-size: 9px; margin-bottom: 2px;">Contact</div>
                    <div style="font-weight: bold; font-size: 12px;">${currentCardData.contact_number || 'N/A'}</div>
                </div>
            </div>
            
            <div style="border-top: 1px solid rgba(255,255,255,0.3); padding-top: 16px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px; font-size: 11px;">
                <div style="text-align: left;">
                    <div style="opacity: 0.75; font-size: 9px; margin-bottom: 2px;">Issue Date</div>
                    <div style="font-weight: bold; font-size: 12px;">${formatDate(currentCardData.issue_date)}</div>
                </div>
                <div style="text-align: left;">
                    <div style="opacity: 0.75; font-size: 9px; margin-bottom: 2px;">Expiry Date</div>
                    <div style="font-weight: bold; font-size: 12px;">${currentCardData.expiry_date ? formatDate(currentCardData.expiry_date) : 'No expiry'}</div>
                </div>
            </div>
        `;
        
        document.body.appendChild(container);
        
        // Wait for QR image to load
        const qrImage = container.querySelector('#qrDownloadImage');
        qrImage.onload = function() {
            html2canvas(container, {
                scale: 2,
                backgroundColor: null,
                logging: false,
                useCORS: true,
                allowTaint: true
            }).then(canvas => {
                // Download the canvas as image
                canvas.toBlob(function(blob) {
                    const url = window.URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = `loyalty_card_${currentCardData.card_number}.png`;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    document.body.removeChild(container);
                    window.URL.revokeObjectURL(url);
                    showToast('Card downloaded successfully', 'success');
                });
            }).catch(error => {
                console.error('html2canvas error:', error);
                document.body.removeChild(container);
                showToast('Error generating card image. Please try again.', 'error');
            });
        };
        
        qrImage.onerror = function() {
            console.error('Failed to load QR code image');
            document.body.removeChild(container);
            showToast('Failed to load QR code. Please try again.', 'error');
        };
        
        // Fallback timeout if image doesn't load
        setTimeout(() => {
            if (container.parentNode) {
                document.body.removeChild(container);
                showToast('QR code load timeout. Please try again.', 'error');
            }
        }, 5000);
    }
    
    // Issue card
    document.getElementById('issueCardBtn').addEventListener('click', async function() {
        // Load customers without active cards
        try {
            showLoading();
            const response = await fetch('../api/customers.php?action=list&per_page=1000&status=active');
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                const select = document.getElementById('customerId');
                select.innerHTML = '<option value="">Choose a customer</option>';
                
                // Filter customers without active cards
                for (const customer of result.data.customers) {
                    if (!customer.has_loyalty_card) {
                        select.innerHTML += `<option value="${customer.id}">${customer.full_name} (${customer.customer_code})</option>`;
                    }
                }
                
                openModal('issueCardModal');
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Load customers error:', error);
            showToast('Error loading customers', 'error');
        }
    });
    
    // Form submission
    document.getElementById('issueCardForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const customerId = document.getElementById('customerId').value;
        
        if (!customerId) {
            showToast('Please select a customer', 'error');
            return;
        }
        
        try {
            showLoading();
            const response = await fetch('../api/loyalty.php?action=create_card', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ customer_id: customerId })
            });
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showToast('Loyalty card issued successfully!', 'success');
                closeModal('issueCardModal');
                loadCards(currentPage);
                loadStatistics();
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Issue card error:', error);
            showToast('Error issuing card', 'error');
        }
    });
    
    // Update card status
    function updateCardStatus(cardId, cardNumber, currentStatus) {
        document.getElementById('updateCardId').value = cardId;
        document.getElementById('updateCardNumber').value = cardNumber;
        document.getElementById('updateStatus').value = currentStatus;
        openModal('updateStatusModal');
    }
    
    document.getElementById('updateStatusForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const cardId = document.getElementById('updateCardId').value;
        const status = document.getElementById('updateStatus').value;
        
        try {
            showLoading();
            const response = await fetch('../api/loyalty.php?action=update_card', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ card_id: cardId, status: status })
            });
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                showToast('Card status updated successfully', 'success');
                closeModal('updateStatusModal');
                loadCards(currentPage);
                loadStatistics();
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            hideLoading();
            console.error('Update status error:', error);
            showToast('Error updating status', 'error');
        }
    });
    
    // Search
    document.getElementById('searchBtn').addEventListener('click', function() {
        currentSearch = document.getElementById('searchInput').value;
        currentStatus = document.getElementById('statusFilter').value;
        loadCards(1);
    });
    
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') document.getElementById('searchBtn').click();
    });
    
    // Export
    document.getElementById('exportBtn').addEventListener('click', async function() {
        try {
            showLoading();
            const response = await fetch(`../api/loyalty.php?action=list_cards&per_page=10000&search=${currentSearch}&status=${currentStatus}`);
            const result = await response.json();
            hideLoading();
            
            if (result.success) {
                const data = result.data.cards.map(c => ({
                    'Card Number': c.card_number,
                    'Customer': c.customer_name,
                    'Contact': c.contact_number,
                    'Available Points': c.available_points,
                    'Issue Date': c.issue_date,
                    'Expiry Date': c.expiry_date || 'No expiry',
                    'Status': c.status
                }));
                exportToCSV(data, 'loyalty_cards_' + new Date().toISOString().split('T')[0]);
            }
        } catch (error) {
            hideLoading();
            console.error('Export error:', error);
            showToast('Error exporting data', 'error');
        }
    });
    
    // Initial load
    loadCards();
    loadStatistics();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
