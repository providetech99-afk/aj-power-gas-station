# Loyalty & Voucher Redemptions - Technical Implementation Details

## Database Schema References

### Tables Used

#### 1. `loyalty_redemptions`
Stores all loyalty point redemptions.

```sql
CREATE TABLE loyalty_redemptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    redemption_number VARCHAR(50) UNIQUE,
    customer_id INT,
    loyalty_card_id INT,
    reward_id INT,
    points_deducted DECIMAL(10,2),
    reward_value DECIMAL(10,2),
    redemption_date DATE,
    redemption_time TIME,
    sale_id INT,
    status ENUM('pending', 'approved', 'rejected', 'completed', 'cancelled'),
    processed_by INT,
    approved_by INT,
    notes TEXT,
    created_at TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (reward_id) REFERENCES loyalty_rewards(id),
    FOREIGN KEY (processed_by) REFERENCES users(id)
);
```

#### 2. `loyalty_points_ledger`
Tracks all point movements for audit purposes.

```sql
CREATE TABLE loyalty_points_ledger (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT,
    loyalty_card_id INT,
    transaction_type ENUM('earned', 'redeemed', 'expired', 'adjusted', 'reversed'),
    points DECIMAL(10,2),
    balance_before DECIMAL(10,2),
    balance_after DECIMAL(10,2),
    reference_type VARCHAR(50),
    reference_id INT,
    reference_number VARCHAR(50),
    description TEXT,
    processed_by INT,
    created_at TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (processed_by) REFERENCES users(id)
);
```

#### 3. `voucher_redemptions`
Stores all voucher redemptions.

```sql
CREATE TABLE voucher_redemptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    voucher_id INT,
    customer_id INT,
    sale_id INT,
    discount_applied DECIMAL(10,2),
    redemption_date DATE,
    redemption_time TIME,
    processed_by INT,
    created_at TIMESTAMP,
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (processed_by) REFERENCES users(id)
);
```

#### 4. `customers` (Updated Fields)
Customer record with loyalty tracking.

```sql
-- Fields used for loyalty:
available_points DECIMAL(10,2) -- Current available points
total_points_earned DECIMAL(10,2) -- Lifetime points earned
total_points_redeemed DECIMAL(10,2) -- Lifetime points redeemed
```

---

## API Endpoint

### URL
```
POST /api/redemptions.php
```

### Authentication
Required. User must be logged in (checked via `isLoggedIn()`).

### Request Format

```javascript
{
    "customer_id": 1,
    "item_type": "reward" or "voucher",
    "item_id": 1,
    "item_data": {
        // For loyalty rewards:
        "pointsRequired": 100,
        "value": 100,
        "type": "reward"
        
        // For vouchers:
        "discountValue": 50,
        "type": "percentage" or "fixed_amount",
        "minPurchase": 500,
        "itemType": "voucher"
    }
}
```

### Response Format - Success

#### Loyalty Redemption
```json
{
    "success": true,
    "message": "Loyalty points redeemed successfully",
    "data": {
        "redemption_id": 1,
        "redemption_number": "RED-20240110-0001",
        "new_balance": 450
    }
}
```

#### Voucher Redemption
```json
{
    "success": true,
    "message": "Voucher redeemed successfully",
    "data": {
        "redemption_id": 1,
        "discount_applied": 50.00
    }
}
```

### Response Format - Error

```json
{
    "success": false,
    "message": "Error description here",
    "data": null
}
```

### HTTP Status Codes

| Code | Meaning | Example |
|------|---------|---------|
| 201 | Created - Redemption successful | Successful redemption |
| 400 | Bad Request - Validation failed | Insufficient points, expired voucher |
| 401 | Unauthorized - Not logged in | No session found |
| 404 | Not Found | Customer or item not found |
| 405 | Method Not Allowed | Using GET instead of POST |
| 500 | Server Error | Database connection failed |

---

## Data Flow

### Loyalty Point Redemption Flow

```
1. User submits redemption request
   ├─ Validate customer exists
   ├─ Validate reward exists and active
   ├─ Check customer has sufficient points
   └─ Abort if validation fails

2. Begin database transaction
   ├─ Insert loyalty_redemptions record
   ├─ Update customers.available_points
   ├─ Update customers.total_points_redeemed
   ├─ Insert loyalty_points_ledger entry
   ├─ Log activity to activity_logs
   └─ Commit transaction

3. Return success response with:
   ├─ Redemption ID
   ├─ Redemption number
   └─ New balance
```

### Voucher Redemption Flow

```
1. User submits redemption request
   ├─ Validate customer exists
   ├─ Validate voucher exists, active, and not expired
   ├─ Check usage limit not exceeded
   └─ Abort if validation fails

2. Begin database transaction
   ├─ Insert voucher_redemptions record
   ├─ Update customer_vouchers.times_used
   ├─ Update vouchers.times_used
   ├─ Log activity to activity_logs
   └─ Commit transaction

3. Return success response with:
   ├─ Redemption ID
   └─ Discount applied
```

---

## Redemption Number Generation

### Format
```
RED-YYYYMMDD-XXXX
```

Where:
- `RED` = Constant prefix
- `YYYY` = Year
- `MM` = Month
- `DD` = Day
- `XXXX` = Sequential number (zero-padded to 4 digits)

### Example
- First redemption on 2024-01-10: `RED-20240110-0001`
- Second redemption on 2024-01-10: `RED-20240110-0002`
- First redemption on 2024-01-11: `RED-20240111-0001`

### Implementation
```php
function generateRedemptionNumber() {
    $prefix = 'RED-' . date('Ymd');
    
    // Find latest number for today
    $stmt = $pdo->prepare("
        SELECT redemption_number FROM loyalty_redemptions 
        WHERE redemption_number LIKE ? 
        ORDER BY redemption_number DESC 
        LIMIT 1
    ");
    $stmt->execute([$prefix . '%']);
    $lastNumber = $stmt->fetch();
    
    if ($lastNumber) {
        $parts = explode('-', $lastNumber['redemption_number']);
        $seq = intval(end($parts)) + 1;
    } else {
        $seq = 1;
    }
    
    return $prefix . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
}
```

---

## JavaScript Architecture

### Key Objects and Variables

#### `selectedCustomer`
Stores currently selected customer data.
```javascript
selectedCustomer = {
    id: 1,
    full_name: "John Doe",
    loyalty_card_number: "LC-00001",
    available_points: 500
}
```

#### `selectedItemData`
Stores currently selected reward or voucher.
```javascript
// For loyalty reward
selectedItemData = {
    id: 1,
    name: "₱50 Discount",
    pointsRequired: 50,
    value: 50,
    type: "reward"
}

// For voucher
selectedItemData = {
    id: 1,
    code: "VOUCHER-001",
    name: "Special Offer",
    discountValue: 50,
    type: "percentage",
    minPurchase: 500,
    itemType: "voucher"
}
```

### Key Functions

#### `switchTab(tab)`
Switches between Loyalty Rewards and Vouchers tabs.

```javascript
function switchTab(tab) {
    // Updates UI styling
    // Shows/hides content sections
    // Clears selection when switching
}
```

#### `selectItem(element)`
Selects a loyalty reward or voucher card.

```javascript
function selectItem(element) {
    // Validates customer selected
    // Detects item type
    // Updates UI with selection
    // Performs type-specific validation
}
```

#### `clearSelection()`
Clears the currently selected item.

```javascript
function clearSelection() {
    selectedItemData = null;
    selectedItemType = null;
    // Removes styling
    // Hides selection display
}
```

#### `performSearch(query)`
Searches for customers in real-time.

```javascript
async function performSearch(query) {
    // Validates query length
    // Calls customers API
    // Displays search results
    // Attaches click handlers
}
```

#### `selectCustomerItem(element)`
Selects a customer from search results.

```javascript
function selectCustomerItem(element) {
    // Extracts customer data
    // Updates customer info display
    // Sets selectedCustomer variable
}
```

---

## Frontend UI Components

### Tab System

#### HTML Structure
```html
<div class="flex gap-2">
    <button id="tab-rewards" class="tab-btn active px-4 py-2 rounded-lg bg-blue-600 text-white text-sm">
        Loyalty Rewards
    </button>
    <button id="tab-vouchers" class="tab-btn px-4 py-2 rounded-lg bg-gray-300 dark:bg-gray-700 text-gray-900 dark:text-white text-sm">
        Vouchers
    </button>
</div>

<div id="rewards-content" class="tab-content block">
    <!-- Rewards -->
</div>

<div id="vouchers-content" class="tab-content hidden">
    <!-- Vouchers -->
</div>
```

#### CSS Classes Used
- `.tab-btn` - Tab button styling
- `.tab-content` - Content section styling
- `.reward-card` - Individual reward card
- `.voucher-card` - Individual voucher card
- `.badge` - Status badge
- `.form-input` - Input field styling
- `.form-label` - Label styling
- `.btn-success` - Success button
- `.btn-secondary` - Secondary button

---

## Security Implementation

### Authentication
```php
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', null, 401);
}
```

### Input Validation
```php
if (!$customerId || !$itemType) {
    jsonResponse(false, 'Missing required parameters', null, 400);
}
```

### SQL Injection Prevention
All database queries use prepared statements:
```php
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customerId]);
```

### Transaction Management
```php
$pdo->beginTransaction();
try {
    // Database operations
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    throw $e;
}
```

### Activity Logging
All redemptions are logged:
```php
logActivity(
    $pdo,
    $_SESSION['user_id'],
    $_SESSION['username'],
    'loyalty_redemption',
    'loyalty',
    "Loyalty redemption: {$redemptionNumber} - {$reward['reward_name']}"
);
```

---

## Error Handling

### Client-Side (JavaScript)
```javascript
try {
    const response = await fetch('../api/redemptions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    
    const result = await response.json();
    
    if (result.success) {
        showToast(result.message, 'success');
    } else {
        showToast(result.message, 'error');
    }
} catch (error) {
    showToast('Error: ' + error.message, 'error');
}
```

### Server-Side (PHP)
```php
try {
    // Validation
    // Processing
    // Response
} catch (PDOException $e) {
    error_log("Error: " . $e->getMessage());
    jsonResponse(false, 'Error processing redemption', null, 500);
}
```

---

## Performance Considerations

### Database Queries
- **Customer search**: Uses LIKE with LIMIT
- **Redemption history**: Paginated with LIMIT/OFFSET
- **Point verification**: Single index lookup
- **Voucher validation**: Indexed by ID and validity dates

### Optimization Tips
- Indexes on `customer_id`, `voucher_id`, `created_at`
- Pagination for history (20 items per page)
- Debounced search (300ms delay)
- Transaction commits after all operations

---

## Testing Scenarios

### Test Case 1: Successful Loyalty Redemption
```
Given: Customer with 500 available points
When: Redeem reward requiring 100 points
Then: 
  - Points reduced to 400
  - Entry created in loyalty_redemptions
  - Entry created in loyalty_points_ledger with correct balances
  - Activity logged
  - Success response returned
```

### Test Case 2: Insufficient Points
```
Given: Customer with 50 available points
When: Try to redeem reward requiring 100 points
Then:
  - Error returned: "Insufficient loyalty points"
  - No database changes
  - No activity logged
```

### Test Case 3: Expired Voucher
```
Given: Voucher with valid_until = 2024-01-01, today = 2024-02-01
When: Try to redeem voucher
Then:
  - Error returned: "Voucher not found, inactive, or expired"
  - No database changes
```

---

## Maintenance Notes

### Database Backups
Ensure regular backups include:
- `loyalty_redemptions` table
- `loyalty_points_ledger` table
- `voucher_redemptions` table
- `customers` table (for point totals)

### Monitoring
Monitor for:
- Failed redemption attempts
- Unusual redemption patterns
- Database transaction failures
- API response times

### Audit Trail
Review activity logs regularly:
```sql
SELECT * FROM activity_logs 
WHERE activity_type IN ('loyalty_redemption', 'voucher_redemption')
ORDER BY created_at DESC
```

---

## Troubleshooting Guide

### Issue: "An error occurred"
- Check error logs: `/error_log` or system logs
- Verify database connection
- Check user permissions

### Issue: Points not deducted
- Verify transaction committed
- Check database for loyalty_redemptions entry
- Review activity logs

### Issue: Redemption number conflicts
- Check for duplicate redemptions on same date
- Verify sequence counter logic
- Review database constraints

### Issue: Slow search performance
- Check database indexes
- Verify customer table size
- Monitor query execution time

---

**Last Updated**: February 2024  
**Version**: 1.0.0  
**Author**: System Administrator
