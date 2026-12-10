# Loyalty Points System - Troubleshooting Guide

## Overview
The loyalty points system automatically earns points for registered customers when they make purchases. However, points will NOT be earned if certain conditions are not met.

## Why Points Might Not Be Inserting

### 1. **No Active Loyalty Earning Rule**
The system requires an active "earning" rule in the `loyalty_rules` table.

**Default rule from database setup:**
- Rule Name: "Default Earning Rule"
- Type: "earning"
- Amount Spent: ₱100
- Points Value: 1
- Status: "active"

This means: For every ₱100 spent, the customer earns 1 point.

### 2. **Customer ID Not Provided**
Points are ONLY earned if a customer is scanned/selected during the transaction.
- If NO customer is scanned → NO points are earned
- If a customer IS scanned → Points are calculated and earned

### 3. **Purchase Amount Below Threshold**
If the purchase total is below the "Amount Spent" threshold in the earning rule, NO points are earned.

Example: If the rule requires ₱100 to earn 1 point:
- Purchase of ₱50 → 0 points (below threshold)
- Purchase of ₱100 → 1 point
- Purchase of ₱250 → 2 points (floor function: 250/100 = 2.5 → 2)

## How to Verify the System is Working

### Step 1: Check Debug Page
Visit: `http://localhost/aj-power-gas-station/debug-loyalty.php`

This will show you:
- ✅ If loyalty rules exist
- ✅ If the earning rule is active
- ✅ Recent sales and points earned
- ✅ Customer points ledger entries

### Step 2: Check the Points Calculation
The formula is:
```
Points Earned = floor(Subtotal / Amount_Spent) * Points_Value
```

Example with default rule (₱100 → 1 point):
- Subtotal ₱550 → floor(550/100) × 1 = 5 points
- Subtotal ₱99 → floor(99/100) × 1 = 0 points
- Subtotal ₱100 → floor(100/100) × 1 = 1 point

### Step 3: Create Test Transaction
1. Scan or select a customer
2. Add products totaling at least ₱100
3. Complete the sale
4. Check the debug page to verify points were added

## Database Tables Involved

### 1. **loyalty_rules** - Defines earning rules
```sql
SELECT * FROM loyalty_rules WHERE rule_type = 'earning' AND status = 'active';
```

### 2. **customers** - Stores customer points
```sql
SELECT id, full_name, available_points, total_points_earned FROM customers;
```

### 3. **loyalty_points_ledger** - Transaction history
```sql
SELECT * FROM loyalty_points_ledger WHERE customer_id = ?;
```

### 4. **sales** - Sale records with loyalty_points_earned column
```sql
SELECT transaction_number, total_amount, loyalty_points_earned FROM sales WHERE customer_id IS NOT NULL;
```

## Fixing Common Issues

### Issue 1: No Active Earning Rule
**Solution:** Create an active earning rule

```sql
INSERT INTO loyalty_rules (rule_name, rule_type, applies_to, amount_spent, points_value, status)
VALUES ('Standard Earning', 'earning', 'all', 100.00, 1.00, 'active');
```

### Issue 2: Existing Rule is Inactive
**Solution:** Activate the rule

```sql
UPDATE loyalty_rules 
SET status = 'active' 
WHERE rule_type = 'earning' AND id = 1;
```

### Issue 3: Rule Has Wrong Amount Threshold
**Solution:** Update the amount spent requirement

```sql
UPDATE loyalty_rules 
SET amount_spent = 100.00  -- Adjust as needed
WHERE rule_type = 'earning' AND id = 1;
```

### Issue 4: Points Value is Wrong
**Solution:** Update the points earned

```sql
UPDATE loyalty_rules 
SET points_value = 1.00  -- Adjust as needed
WHERE rule_type = 'earning' AND id = 1;
```

## What Happens During a Transaction

### In POS (admin/pos.php):
1. Customer scans loyalty card → `selectedCustomer` is set
2. User adds items to cart
3. User clicks Checkout
4. System sends `customer_id` in saleData to API

### In API (api/sales.php):
1. Sale is recorded in `sales` table
2. Sale items are recorded in `sale_items` table
3. Inventory is updated
4. **IF customer_id exists:**
   - Get active earning rule
   - Calculate points: `floor(subtotal / amount_spent) * points_value`
   - Update customer's `available_points`
   - Log transaction in `loyalty_points_ledger`
   - Update `loyalty_points_earned` column in sales record

## Debug Mode

The system logs information to PHP error log. Check:
- Error log path: Check your PHP configuration (`php.ini`)
- Look for logs starting with "Loyalty Check:" and "Points calculation:"

## Real-World Example

**Setup:**
- Earning Rule: ₱100 → 1 point
- Customer: Maria (ID: 1) with 10 existing points

**Transaction:**
1. Maria scans loyalty card
2. Purchases: Coca Cola (₱35) + Chips (₱38) + Oil (₱150) = ₱223 subtotal
3. Points calculation: floor(223/100) × 1 = 2 points earned
4. Maria's new balance: 10 + 2 = 12 points

**Database Updates:**
- `customers`: available_points = 12, total_points_earned increases by 2
- `loyalty_points_ledger`: New entry with transaction_type='earned'
- `sales`: loyalty_points_earned = 2

## Testing Checklist

- [ ] Debug page shows active earning rule
- [ ] Debug page shows recent sales with points earned > 0
- [ ] Test transaction totals at least ₱100
- [ ] Customer is scanned before checkout
- [ ] After sale completes, customer points increase
- [ ] Loyalty ledger shows new entry with 'earned' type

## Support
If points still aren't being earned:
1. Run the debug page to identify the issue
2. Check error logs for specific error messages
3. Verify database entries using the SQL queries above
4. Ensure the transaction meets the minimum amount requirement
