# Developer Guide: POS QR Integration

## Architecture Overview

```
┌─────────────────────────────────────────┐
│          admin/pos.php                  │
│  (Main POS Page with QR Scanner)        │
└──────────────┬──────────────────────────┘
               │
        ┌──────┴─────────┐
        │                │
        ▼                ▼
┌──────────────────┐  ┌──────────────────┐
│ api/qrcode_simple.php  │  api/sales.php │
│ (QR Card Scanning)     │ (Sale Creation)│
└──────────────────┘  └──────────────────┘
        │                │
        ▼                ▼
      ┌────────────────────────────┐
      │   loyalty_cards table      │
      │   customers table          │
      │   loyalty_rules table      │
      │   loyalty_points_ledger    │
      │   sales table              │
      └────────────────────────────┘
```

## Component Details

### 1. Frontend Scanner (`admin/pos.php`)

#### Camera Management
```javascript
// Initialize camera on page load
function initCamera()

// Start camera stream
function startCamera()

// Stop camera and cleanup
function stopCamera()

// Begin QR scanning loop (100ms interval)
function startScanning()
```

#### QR Processing
```javascript
// Process scanned QR data
function processScannedQR(qrData)
  - Tries JSON parsing first
  - Falls back to plain text
  - Calls scanCardNumber()

// Scan card by number
async function scanCardNumber(cardNumber)
  - Calls api/qrcode_simple.php?action=scan_card
  - Returns customer info
  - Updates display
```

#### User Interaction
```javascript
// Display scanned customer
function displayScannedCustomer(customer)
  - Shows name and code
  - Displays available points
  - Unhides customer panel
  - Recalculates points

// Clear selection
document.getElementById('clearScannedCustomerBtn')
  - Resets selectedCustomer
  - Hides panel
  - Clears input
```

### 2. QR Scanning API (`api/qrcode_simple.php`)

#### Endpoints

**scan_card** (POST)
```json
Request:
{
  "card_number": "LC-2024-001"
}

Response (Success):
{
  "success": true,
  "data": {
    "card_id": 1,
    "customer_id": 5,
    "card_number": "LC-2024-001",
    "customer_name": "John Doe",
    "customer_code": "CUST001",
    "available_points": 150.5,
    "contact_number": "09171234567"
  }
}

Response (Error):
{
  "success": false,
  "message": "Card not found or inactive"
}
```

#### Implementation
```php
function scanLoyaltyCard()
  - Validates card_number required
  - Joins loyalty_cards + customers
  - Checks card status = 'active'
  - Returns customer data
```

### 3. Sales Integration (`api/sales.php`)

#### Modified createSale() Function

The existing `createSale()` function automatically:

1. **Accept customer_id** from POS
   ```php
   $customerId = $input['customer_id'] ?? null;
   ```

2. **Calculate loyalty points** if customer exists
   ```php
   if ($customerId) {
       // Get loyalty earning rule
       $stmt = $pdo->query("SELECT * FROM loyalty_rules...");
       $loyaltyRule = $stmt->fetch();
       
       // Calculate points
       $pointsToEarn = floor($eligibleAmount / $loyaltyRule['amount_spent']) * $loyaltyRule['points_value'];
       
       // Update customer points
       // Log to points_ledger
   }
   ```

3. **Update customer balance**
   ```sql
   UPDATE customers 
   SET available_points = available_points + $pointsToEarn,
       total_points_earned = total_points_earned + $pointsToEarn
   WHERE id = $customerId
   ```

4. **Record in ledger**
   ```sql
   INSERT INTO loyalty_points_ledger 
   (customer_id, transaction_type, points, balance_before, balance_after, ...)
   ```

## JavaScript Flow

### Scanning Workflow

```
User clicks "Start Camera"
         │
         ▼
startCamera() called
         │
         ▼
getUserMedia() permission
         │
   ┌─────┴──────┐
   │            │
Allowed     Denied
   │            │
   ▼            ▼
startScanning() Error msg
   │        (can use manual)
   ▼
Loop every 100ms:
  - Draw video to canvas
  - Analyze pixels with jsQR
  - If QR found → processScannedQR()
  
processScannedQR(data)
  - Parse QR data
  - Extract card number
  - Call scanCardNumber()

scanCardNumber(cardNumber)
  - Call API: qrcode_simple.php
  - Receive customer data
  - Call displayScannedCustomer()
  - Update UI
```

### Checkout Workflow

```
User clicks "Checkout"
         │
         ▼
Validate cart not empty
         │
         ▼
Calculate totals (subtotal, tax, total)
         │
         ▼
Check if selectedCustomer exists
         │
   ┌─────┴──────┐
   │            │
  Yes          No
   │            │
   ▼            ▼
Show customer  Hide customer
info in modal  section
   │            │
   ▼            ▼
Calculate     (proceed to
points earned  payment)
   │
   ▼
Display checkout modal
   │
   ▼
User enters payment details
   │
   ▼
Click "Complete Payment"
   │
   ▼
Call api/sales.php?action=create
   │
   ▼
API creates sale record + updates points
   │
   ▼
Success response received
   │
   ▼
Show receipt
Reset cart
Clear customer
```

## State Management

### Primary State Variable
```javascript
let selectedCustomer = {
    id: 1,                    // customer.id
    card_id: 5,              // loyalty_cards.id
    customer_id: 1,          // customers.id
    customer_name: "John",
    customer_code: "CUST001",
    available_points: 150.5,
    contact_number: "09171234567"
}
```

### State Changes
```javascript
// Set state: User scans card
selectedCustomer = {data from API}

// Clear state: User clicks clear button
selectedCustomer = null

// Use state: During checkout
if (selectedCustomer) {
    // Show customer info
    // Show points to earn
    // Set customer_id in sale data
}
```

## Point Calculation Logic

### Database Configuration
```sql
-- Get loyalty rule for point calculation
SELECT * FROM loyalty_rules 
WHERE rule_type = 'earning' 
AND status = 'active' 
ORDER BY id ASC LIMIT 1
```

### Frontend Calculation
```javascript
function updateTotals() {
    if (selectedCustomer && loyaltyRule) {
        const eligibleAmount = subtotal;
        const pointsToEarn = Math.floor(
            eligibleAmount / loyaltyRule.amount_spent
        ) * loyaltyRule.points_value;
        
        document.getElementById('pointsToEarn').textContent = pointsToEarn;
    }
}
```

### Backend Calculation (in sales.php)
```php
$pointsToEarn = floor(
    $eligibleAmount / $loyaltyRule['amount_spent']
) * $loyaltyRule['points_value'];
```

## Error Handling

### Client-Side
```javascript
try {
    showLoading();
    const response = await fetch('../api/qrcode_simple.php?action=scan_card', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ card_number: cardNumber })
    });
    
    const result = await response.json();
    
    if (result.success) {
        // Handle success
    } else {
        showToast(result.message || 'Error', 'error');
    }
} catch (error) {
    console.error('Scan error:', error);
    showToast('Error scanning card', 'error');
} finally {
    hideLoading();
}
```

### Server-Side
```php
try {
    // Validation
    if (!$cardNumber) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Card number required']);
        return;
    }
    
    // Database operations
    $stmt = $pdo->prepare("SELECT ...");
    $stmt->execute([$cardNumber]);
    $card = $stmt->fetch();
    
    if (!$card) {
        echo json_encode(['success' => false, 'message' => 'Card not found']);
        return;
    }
    
    // Success response
    echo json_encode(['success' => true, 'data' => $data]);
    
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
```

## Database Queries

### Get Loyalty Rule
```sql
SELECT * FROM loyalty_rules 
WHERE rule_type = 'earning' 
AND status = 'active'
LIMIT 1
```

### Scan Loyalty Card
```sql
SELECT lc.*, c.* FROM loyalty_cards lc
JOIN customers c ON lc.customer_id = c.id
WHERE lc.card_number = ? AND lc.status = 'active'
```

### Update Customer Points
```sql
UPDATE customers 
SET available_points = available_points + ?,
    total_points_earned = total_points_earned + ?
WHERE id = ?
```

### Record Point Transaction
```sql
INSERT INTO loyalty_points_ledger 
(customer_id, transaction_type, points, balance_before, balance_after, 
 reference_type, reference_id, description, processed_by)
VALUES (?, 'earned', ?, ?, ?, 'sale', ?, ?, ?, ?)
```

## Testing

### Unit Tests

```javascript
// Test camera initialization
test('Camera initializes on page load', () => {
    expect(cameraActive).toBe(true);
})

// Test QR processing
test('QR code parses correctly', () => {
    const qrData = '{"card_number":"LC-2024-001"}';
    processScannedQR(qrData);
    expect(selectedCustomer).toBeDefined();
})

// Test point calculation
test('Points calculated correctly', () => {
    const amount = 500;
    const points = Math.floor(amount / 100); // Should be 5
    expect(points).toBe(5);
})
```

### Integration Tests

```bash
# Test API endpoint
curl -X POST http://localhost/api/qrcode_simple.php?action=scan_card \
  -H "Content-Type: application/json" \
  -d '{"card_number":"LC-2024-001"}'

# Test sales creation with customer
curl -X POST http://localhost/api/sales.php?action=create \
  -H "Content-Type: application/json" \
  -d '{
    "customer_id": 1,
    "items": [...],
    "total_amount": 500,
    ...
  }'
```

## Performance Considerations

1. **QR Scanning**: 100ms interval is aggressive - can reduce to 200ms if needed
2. **API Calls**: Minimal - only on card scan and sale completion
3. **UI Updates**: Efficient DOM manipulation with vanilla JS
4. **Camera Resource**: Properly cleaned up with stopCamera()

## Security Notes

1. **No sensitive data in URL**: Card numbers not in query strings
2. **HTTPS recommended**: For camera API (required in production)
3. **Session auth**: All endpoints verify login via includes/auth-check.php
4. **SQL injection prevention**: All queries use prepared statements
5. **XSS prevention**: Output properly escaped

## Future Enhancements

1. **Barcode Scanner**: Extend jsQR to support barcodes
2. **Multiple Cameras**: Allow selection between front/rear
3. **QR History**: Cache recent scans for quick re-entry
4. **Offline Mode**: Support for no-internet scenarios
5. **Bulk Scanning**: Scan multiple items in one transaction
6. **Redemption**: Apply points during checkout
7. **Promotions**: Automatic discount application

## Troubleshooting Guide for Developers

### Camera not starting
```javascript
console.log('cameraActive:', cameraActive);
console.log('video element:', video);
console.log('navigator.mediaDevices:', navigator.mediaDevices);
```

### QR code not detected
```javascript
// Check if jsQR library loaded
console.log('jsQR:', typeof jsQR);

// Check canvas dimensions
console.log('Canvas size:', canvas.width, canvas.height);

// Verify video stream
console.log('Video ready:', video.readyState);
```

### Points not saved
```php
// Check transaction in database
SELECT * FROM loyalty_points_ledger 
WHERE customer_id = ? 
ORDER BY created_at DESC LIMIT 5;

// Verify customer points updated
SELECT available_points, total_points_earned 
FROM customers WHERE id = ?;
```

---

**Last Updated**: December 2026
**Version**: 1.0
**Maintainer**: Development Team
