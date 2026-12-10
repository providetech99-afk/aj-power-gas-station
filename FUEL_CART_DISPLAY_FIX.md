# Fuel Cart Display Fix

## Changes Made

### Problem
- Cart was showing: "10.05 L" or "10.10 L" for fuel items
- This confused customers who wanted to show only the amount (₱500)

### Solution
Cart now displays fuel items differently:

#### Fuel Items (Fuel)
```
Item Name: Unleaded 95
Details: ₱50.00/L · 10.00 L
Amount: ₱500
```

#### Product Items (Unchanged)
```
Item Name: Water Bottle
Price: ₱50.00
Quantity: 2 (with +/- buttons)
Total: ₱100.00
```

## Cart Display Comparison

### Before (Fuel):
```
Unleaded 95
₱50.00 / L
[−] 10.05 [+] ← Showed decimal quantity with controls
₱500.50
```

### After (Fuel):
```
Unleaded 95
₱50.00/L · 10.00 L ← Shows price and liters clearly
(Delete button only - no quantity controls)
₱500 ← Exact amount entered
```

## Benefits

✅ **Cleaner Display:** Shows amount in whole number (₱500, not ₱500.50)
✅ **No Confusion:** No quantity adjustment controls for fuel
✅ **Transparent:** Shows both price/liter and total liters
✅ **Professional:** Fuel items look distinct from products

## Implementation Details

- Fuel items: Display totalAmount field (what customer entered)
- Fuel items: Show liters only for reference (₱50/L · 10.00 L)
- Fuel items: Only delete button (no +/- quantity controls)
- Products: Unchanged (still have quantity controls)

## Cart Item Structure

### Fuel Item Data:
```javascript
{
    id: 1,
    type: 'fuel',
    name: 'Unleaded 95',
    price: 50.00,          // Price per liter
    quantity: 10.00,       // Liters (calculated)
    totalAmount: 500       // Amount customer entered (₱)
}
```

### Product Item Data:
```javascript
{
    id: 2,
    type: 'product',
    name: 'Water Bottle',
    price: 50.00,          // Price per unit
    quantity: 2,           // Number of units
    stock: 100
}
```

## User Experience

**Customer adds ₱500 of fuel:**
1. Click fuel item → Modal opens
2. Enter: Amount to Pump = ₱500
3. System calculates: 10.00 L
4. Click "Add to Cart"
5. **Cart shows: ₱500 (clean, no decimals)**
6. Checkout shows: ₱500 exactly
