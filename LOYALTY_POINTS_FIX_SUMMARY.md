# Loyalty Points System - Fix Summary

## Issue
Loyalty points were not being inserted into the loyalty card after transactions.

## Root Causes Identified

1. **Missing Active Loyalty Rule** - The system requires an active earning rule but none might be active
2. **No Customer Selected** - Points only earn if a customer is scanned/selected
3. **Below Minimum Threshold** - Purchase total must meet the rule's minimum amount requirement
4. **No Error Visibility** - No clear indication of why points weren't earned

## Solutions Implemented

### 1. Added Debugging & Logging (api/sales.php)
- Added detailed error logging for loyalty points calculation
- Logs include:
  - Whether customer exists
  - Whether loyalty rule is found
  - Calculation details (subtotal, threshold, points earned)
  - Points update confirmations
  - Any issues preventing points from being earned

### 2. Created Debug Page (debug-loyalty.php)
- Shows active loyalty earning rules
- Lists all customers and their current points
- Displays recent sales with loyalty points earned
- Shows loyalty points ledger entries
- Provides troubleshooting steps

**Access at:** `http://localhost/aj-power-gas-station/debug-loyalty.php`

### 3. Created Loyalty Rules Management Page (admin/loyalty-rules.php)
- Full CRUD interface for managing loyalty rules
- Create new earning/redemption rules
- Edit existing rules
- Delete rules
- Filter by type, status, and application scope

**Access at:** `http://localhost/aj-power-gas-station/admin/loyalty-rules.php`

### 4. Created Comprehensive Guide (LOYALTY_POINTS_GUIDE.md)
- Explains how the system works
- Lists conditions for points to be earned
- Provides SQL queries for verification
- Includes troubleshooting steps
- Real-world examples

## How the System Works Now

### Transaction Flow:
1. **POS** - Customer scans loyalty card → `selectedCustomer` is set
2. **POS** - User adds items and clicks Checkout
3. **API** - Sale data is sent with `customer_id`
4. **API** - Sale is recorded
5. **API** - Points calculation:
   ```
   Points = floor(Subtotal / Amount_Spent) × Points_Value
   ```
6. **API** - Customer points are updated in database
7. **API** - Transaction is logged in loyalty_points_ledger

### Database Updates During Sale:
- `customers`: `available_points` increases
- `customers`: `total_points_earned` increases
- `loyalty_points_ledger`: New entry created with transaction details
- `sales`: `loyalty_points_earned` column is populated

## Verification Steps

### Step 1: Check Debug Page
Visit `debug-loyalty.php` to verify:
- [ ] Active loyalty earning rule exists
- [ ] Customer records exist
- [ ] Recent sales show points earned

### Step 2: Create Loyalty Rule (if needed)
Visit `admin/loyalty-rules.php` and:
- [ ] Create earning rule (e.g., ₱100 → 1 point)
- [ ] Set status to "Active"

### Step 3: Test Transaction
1. Go to POS
2. Scan or select a customer
3. Add products totaling at least ₱100 (or your rule's threshold)
4. Complete sale
5. Check debug page to verify points were added

### Step 4: Verify Customer Points
In debug page, check:
- [ ] Customer's available_points increased
- [ ] New entry in loyalty_points_ledger with type='earned'
- [ ] Sales record shows loyalty_points_earned > 0

## Default Configuration

The database comes with a default loyalty rule:
- **Rule Name:** "Default Earning Rule"
- **Type:** Earning
- **Applies To:** All (products and fuel)
- **Amount Spent:** ₱100
- **Points Value:** 1
- **Status:** Active

This means: **For every ₱100 spent, customer earns 1 point**

## Points Calculation Examples

With the default rule (₱100 → 1 point):

| Subtotal | Calculation | Points Earned |
|----------|-------------|---------------|
| ₱50 | floor(50/100) × 1 | 0 |
| ₱99 | floor(99/100) × 1 | 0 |
| ₱100 | floor(100/100) × 1 | 1 |
| ₱150 | floor(150/100) × 1 | 1 |
| ₱200 | floor(200/100) × 1 | 2 |
| ₱250 | floor(250/100) × 1 | 2 |
| ₱500 | floor(500/100) × 1 | 5 |

## Important Notes

### Points Only Earn When:
1. ✅ Customer is scanned/selected
2. ✅ An active earning rule exists
3. ✅ Purchase total >= rule's amount threshold
4. ✅ Earning rule is set to 'active' status

### Points Do NOT Earn When:
- ❌ No customer is selected (transaction is anonymous)
- ❌ No active loyalty earning rule exists
- ❌ Purchase total is below the rule's threshold
- ❌ Earning rule status is 'inactive'

## Accessing the Tools

### Debug Page
- **URL:** `http://localhost/aj-power-gas-station/debug-loyalty.php`
- **What it shows:** System status, rules, customers, recent transactions
- **Use for:** Identifying why points aren't being earned

### Loyalty Rules Manager
- **URL:** `http://localhost/aj-power-gas-station/admin/loyalty-rules.php`
- **What it does:** Create, edit, delete loyalty rules
- **Access:** Admin only

### Error Logs
- **PHP Error Log:** Check in your PHP/Apache error logs
- **Search for:** "Loyalty Check:" for debug information
- **Location:** Varies by server configuration

## Troubleshooting Matrix

| Issue | Cause | Solution |
|-------|-------|----------|
| Points not earned | No active rule | Create rule at `/admin/loyalty-rules.php` |
| Points not earned | Rule is inactive | Activate rule via loyalty-rules page |
| Points not earned | Subtotal too low | Increase purchase or lower rule threshold |
| Points not earned | No customer selected | Scan/select customer before checkout |
| Calculation seems wrong | Wrong multiplier | Check multiplier setting in rule |
| Test failed | Missing database | Run database.sql setup script |

## Files Modified/Created

### New Files:
- `debug-loyalty.php` - Debug dashboard
- `admin/loyalty-rules.php` - Management interface
- `LOYALTY_POINTS_GUIDE.md` - Detailed guide
- `LOYALTY_POINTS_FIX_SUMMARY.md` - This file

### Modified Files:
- `api/sales.php` - Added logging and improved error handling

## Next Steps

1. Visit `debug-loyalty.php` to verify system status
2. If no active rule exists, create one at `admin/loyalty-rules.php`
3. Test a transaction and verify points are earned
4. Check debug page to confirm everything is working

## Support

If points still aren't being inserted:
1. Run debug-loyalty.php to identify the issue
2. Check "Troubleshooting Matrix" above
3. Review PHP error logs for detailed messages
4. Verify database tables exist and have data
5. Confirm customer is selected during transaction

---

**Last Updated:** December 2026
**System:** AJ Power Gas Station Management System v1.0
