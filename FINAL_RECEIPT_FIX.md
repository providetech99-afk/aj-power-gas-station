# Final Receipt Fuel Amount Accuracy Fix

## Problem
Receipt was showing `₱499.72` instead of `₱500.00` because:
1. POS enters: ₱500 (exact amount)
2. System calculates: 8.06 L
3. API was storing: 8.06 × ₱62.00 = ₱499.72 ❌
4. Receipt showed: ₱499.72 (wrong!)

## Solution

### Part 1: Sales API (`api/sales.php`)
Fixed to store **exact amounts** separately for fuel items:

```php
// For fuel items, use totalAmount if available
$itemTotal = ($itemType === 'fuel' && isset($item['totalAmount'])) 
    ? $item['totalAmount'] 
    : $quantity * $unitPrice;

// For fuel, subtotal = exact amount; for products = calculated
$itemSubtotal = ($itemType === 'fuel' && isset($item['totalAmount'])) 
    ? $item['totalAmount'] 
    : $itemTotal;

// Save both:
// - subtotal: ₱500.00 (exact for fuel)
// - total_amount: ₱500.00 (calculated for products)
```

### Part 2: Receipt Display (`api/receipt.php`)
Fixed to show **subtotal for fuel** (the exact amount):

```php
if ($item['item_type'] === 'fuel') {
    echo formatCurrency($item['subtotal']);  // Show ₱500.00
} else {
    echo formatCurrency($item['total_amount']);  // Show calculated amount
}
```

## Database Storage

### Fuel Item Now Stored As:
```
sale_items table:
- item_type: 'fuel'
- quantity: 8.06 (liters)
- unit_price: 62.00 (₱/L)
- subtotal: 500.00 ✅ (EXACT amount entered)
- total_amount: 500.00 (same as subtotal for fuel)
```

### Product Item (Unchanged):
```
sale_items table:
- item_type: 'product'
- quantity: 2
- unit_price: 50.00
- subtotal: 100.00 (calculated)
- total_amount: 100.00 (calculated)
```

## Receipt Output (Now Accurate)

### Before ❌:
```
Unleaded 95
8.06 x ₱62.00
8.06        ₱499.72

SUBTOTAL:            ₱499.72
```

### After ✅:
```
Unleaded 95
8.06 L @ ₱62.00/L
8.06        ₱500.00

SUBTOTAL:            ₱500.00
```

## Data Flow Summary

```
POS Frontend
    ↓
Customer enters: ₱500 (Amount to Pump)
    ↓
System calculates: 500 ÷ 62 = 8.06 L
    ↓
Cart Item {
    type: 'fuel',
    name: 'Unleaded 95',
    price: 62.00,
    quantity: 8.06,
    totalAmount: 500 ← EXACT AMOUNT STORED
}
    ↓
Sales API (api/sales.php)
    ↓
Save to Database:
- subtotal: 500.00 ← Use totalAmount (exact)
- total_amount: 500.00 ← Also exact for fuel
    ↓
Receipt Display (api/receipt.php)
    ↓
Show subtotal for fuel items:
- Display: "8.06 L @ ₱62.00/L"
- Amount: ₱500.00 ✅
```

## Files Modified
1. `/api/sales.php` - Lines 144-154 (storage logic)
2. `/api/receipt.php` - Lines 280-286 (display logic)

## Verification Checklist
- ✅ POS shows ₱500 in cart
- ✅ Checkout modal shows ₱500
- ✅ Database stores subtotal = ₱500
- ✅ Receipt displays ₱500
- ✅ Clear format: "8.06 L @ ₱62.00/L"
- ✅ No calculation marks for fuel
- ✅ Products still work normally

## Notes
- This fix ensures audit trail accuracy
- Database has both exact and calculated amounts
- Receipt is now a true record of transaction
- No data loss - all info preserved
