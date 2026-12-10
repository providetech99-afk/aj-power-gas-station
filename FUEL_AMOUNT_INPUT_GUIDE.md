# Fuel Amount Input - User Guide

## How It Works Now

### Customer Workflow:

1. **Page Loads** → Fuel options displayed (not products)
2. **Customer Clicks Fuel** → Modal opens showing:
   - Fuel Type (e.g., "Unleaded 95")
   - Price Per Liter (e.g., "₱50.00/L") - Read-only
   - **Amount to Pump** - Customer enters here (e.g., "₱500")
   - Pump Number (optional, e.g., "Pump 2")

3. **System Auto-calculates:**
   - Formula: `Amount ÷ Price Per Liter = Liters`
   - Example: `₱500 ÷ ₱50/L = 10.00 L`
   - Displays in read-only "Liters" field

4. **Customer Reviews & Confirms:**
   - See exact amount: ₱500
   - See exact liters: 10.00 L
   - See pump number (if entered)

5. **Click "Add to Cart"** → Fuel added with all details

---

## Examples

### Example 1: Standard Fuel Purchase
```
Fuel Type: Unleaded 95
Price Per Liter: ₱48.50
Customer Input Amount: ₱485
Auto-calculated Liters: 10.00 L
Cart Item: 10.00 L × ₱48.50/L = ₱485.00
```

### Example 2: Premium Fuel
```
Fuel Type: Premium 98
Price Per Liter: ₱55.00
Customer Input Amount: ₱550
Auto-calculated Liters: 10.00 L
Cart Item: 10.00 L × ₱55.00/L = ₱550.00
```

### Example 3: Partial Tank
```
Fuel Type: Diesel
Price Per Liter: ₱45.75
Customer Input Amount: ₱250
Auto-calculated Liters: 5.46 L
Cart Item: 5.46 L × ₱45.75/L = ₱250.00
```

---

## Modal Field Details

| Field | Type | Input | Auto | Purpose |
|-------|------|-------|------|---------|
| Fuel Type | Text | ❌ | ✅ | Shows selected fuel type |
| Price Per Liter | Text | ❌ | ✅ | Shows current price (read-only) |
| **Amount to Pump** | Number | ✅ | ❌ | **Customer enters amount (₱)** |
| Liters (Auto-calculated) | Text | ❌ | ✅ | Auto-calculates from amount |
| Pump Number | Text | ✅ | ❌ | Optional pump identifier |

---

## Real-Time Calculation

As the customer types the amount:
- The system instantly calculates liters
- Shows 2 decimal places precision
- Updates every keystroke

**Example typing sequence:**
- Type "5" → Shows 0.10 L (₱5 ÷ ₱50/L)
- Type "50" → Shows 1.00 L (₱50 ÷ ₱50/L)
- Type "500" → Shows 10.00 L (₱500 ÷ ₱50/L)

---

## Validation Rules

✅ **Valid Entry:**
- Amount > 0
- Calculated Liters > 0

❌ **Invalid Entry** (Shows Error Toast):
- Amount is empty or 0
- Calculated liters is 0 (would only happen if price is 0)

---

## Benefits for Customers

1. **Intuitive**: Think in terms of money, not liters
2. **Clear**: See exactly what they're getting
3. **Flexible**: Works with any amount
4. **Real-time**: See liters update instantly
5. **Accurate**: No manual math needed

---

## Technical Notes

- Fuel price comes from fuel_types table (read-only display)
- Amount input is editable by cashier/admin for each transaction
- Liters calculated: `amount ÷ price_per_liter`
- Stored in cart with quantity as liters (for inventory tracking)
- Stored with totalAmount for reference
