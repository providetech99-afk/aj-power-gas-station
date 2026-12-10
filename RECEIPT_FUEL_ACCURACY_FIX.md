# Receipt Fuel Amount Accuracy Fix

## Changes Made

### 1. Sales API (`api/sales.php`)

**Problem:** When saving sale items, the system was calculating `itemTotal = quantity × unitPrice`, which caused rounding errors for fuel.

**Solution:** Now uses `totalAmount` directly for fuel items:
```php
$itemTotal = ($itemType === 'fuel' && isset($item['totalAmount'])) 
    ? $item['totalAmount'] 
    : $quantity * $unitPrice;
```

**Result:**
- Fuel items: Uses exact amount entered (₱500)
- Product items: Uses normal calculation (qty × price)

### 2. Receipt Display (`api/receipt.php`)

**Problem:** Receipt was showing fuel items as `8.06 x ₱62.00` which looks like a calculation and confuses accuracy.

**Solution:** Changed display format for fuel vs. products:

**For Fuel Items:**
```
Unleaded 95
Pump: 2
8.06 L @ ₱62.00/L
Amount: ₱500.00
```

**For Product Items:**
```
Water Bottle
2 x ₱50.00
Amount: ₱100.00
```

## Data Flow

### Before (Inaccurate):
1. Customer enters: ₱500
2. System calculates: 8.06 L
3. API saves: 8.06 × ₱62.00 = ₱499.72
4. Receipt shows: 8.06 x ₱62.00 = ₱499.72 ❌

### After (Accurate):
1. Customer enters: ₱500
2. System calculates: 8.06 L
3. API saves: totalAmount = ₱500 (exact)
4. Receipt shows: 8.06 L @ ₱62.00/L = ₱500.00 ✅

## Receipt Output Example

### Fuel Transaction:
```
RECEIPT NO: RCT-2024-0001
DATE: Dec 10, 2024
TIME: 02:30 PM

ITEMS PURCHASED
Item                 Qty    Amount
─────────────────────────────────────
Unleaded 95
Pump: 2              8.06   ₱500.00
8.06 L @ ₱62.00/L

SUBTOTAL:                    ₱500.00
TAX (12%):                   ₱60.00
─────────────────────────────────────
TOTAL:                       ₱560.00

PAYMENT METHOD: Cash
AMOUNT RECEIVED:             ₱600.00
CHANGE:                      ₱40.00
```

## Technical Details

### Sale Item Structure (Database):
```
- sale_id: 123
- item_type: 'fuel'
- item_name: 'Unleaded 95'
- quantity: 8.06        (liters)
- unit_price: 62.00     (price per liter)
- subtotal: 500.00      (exact amount entered)
- total_amount: 500.00  (exact amount entered)
- pump_number: '2'
```

### Calculation Logic:
- **Fuel items:** `total_amount` = customer's entered amount (not recalculated)
- **Product items:** `total_amount` = `quantity × unit_price`

## Benefits
✅ **Accurate:** Shows exact amount customer entered
✅ **Transparent:** Clear format (L @ price/L for fuel)
✅ **Professional:** No confusing calculation marks for fuel
✅ **Consistent:** Matches POS display format
✅ **Traceable:** Database has exact amounts for audits

## Files Modified
1. `/api/sales.php` - Line 144-147 (itemTotal calculation)
2. `/api/receipt.php` - Line 273-278 (fuel display format)

## Related Changes
- POS Cart display updated to match
- Checkout calculations updated to use totalAmount for fuel
- Payment processing uses accurate amounts
