# Loyalty & Voucher Redemptions - User Guide

## Quick Start

The Point Redemption page allows administrators to process both loyalty point and voucher redemptions for customers.

## Accessing the Feature

1. Navigate to **Admin Dashboard**
2. Click on **Point Redemption** in the sidebar
3. You'll see the redemption interface with customer search on the left

## Processing a Loyalty Point Redemption

### Step 1: Search for Customer
1. Click the search box labeled "Search by Card Number or Name"
2. Type the customer's name or loyalty card number
3. Select the customer from the dropdown results
4. Customer details including available points will be displayed

### Step 2: Select a Loyalty Reward
1. Make sure you're on the **"Loyalty Rewards" tab** (shown at the top right)
2. Browse available rewards which show:
   - Reward name
   - Points required (badge)
   - Reward value in currency
   - Minimum purchase requirement (if any)
3. Click on a reward card to select it

### Step 3: Confirm Redemption
1. The selected reward will appear in the green box below
2. Review the details:
   - Reward name
   - Points to be deducted
3. Click **"Process Redemption"** button
4. Confirm in the popup dialog
5. Success message will appear, and customer points will be updated immediately

### Result
- ✅ Customer's available points reduced by the amount required
- ✅ Redemption recorded in the system
- ✅ Transaction appears in "Recent Redemptions" table
- ✅ Activity logged for audit trail

---

## Processing a Voucher Redemption

### Step 1: Search for Customer
(Same as loyalty point redemption - see above)

### Step 2: Switch to Vouchers Tab
1. Click the **"Vouchers" tab** at the top right
2. Available vouchers will be displayed showing:
   - Voucher name
   - Voucher code (badge)
   - Discount amount or percentage
   - Minimum purchase requirement
   - Validity period (expires on date)

### Step 3: Select a Voucher
1. Review voucher details to ensure it's appropriate
2. Check if minimum purchase requirements are met
3. Click on a voucher card to select it

### Step 4: Confirm Redemption
1. The selected voucher appears in the green box below
2. Review the details:
   - Voucher name and code
   - Discount amount
3. Click **"Process Redemption"** button
4. Confirm in the popup dialog
5. Success message will appear

### Result
- ✅ Voucher redemption recorded in the system
- ✅ Usage count updated
- ✅ Transaction appears in "Recent Redemptions" table
- ✅ Discount amount recorded
- ✅ Activity logged for audit trail

---

## Viewing Redemption History

The **"Recent Redemptions"** section at the bottom shows all recent transactions.

### Table Columns
| Column | Description |
|--------|-------------|
| **Type** | Badge showing "Loyalty Points" or "Voucher" |
| **Date** | When the redemption was processed |
| **Customer** | Customer name (or "Guest" for walk-ins) |
| **Description** | What was redeemed (e.g., "Loyalty Reward - ₱50 Discount" or "Voucher - Special Offer") |
| **Amount/Points** | Points deducted or discount amount applied |
| **Processed By** | Administrator who processed the redemption |

### Viewing More History
- Use the pagination controls at the bottom to navigate through pages
- Earlier redemptions are shown first

---

## Error Messages & Solutions

### "Please select a customer first"
- **Solution**: Search and select a customer before choosing a reward or voucher

### "Customer does not have enough points for this reward"
- **Cause**: Customer's available points are less than required
- **Solution**: Choose a reward that requires fewer points, or inform customer to earn more points

### "Voucher is not active, inactive, or expired"
- **Cause**: The voucher's validity period has ended or it's been deactivated
- **Solution**: Choose a different active voucher

### "Voucher usage limit reached"
- **Cause**: The voucher has been redeemed the maximum number of times allowed
- **Solution**: Choose a different voucher

### "Insufficient loyalty points"
- **Cause**: Customer doesn't have enough points
- **Solution**: Same as "not enough points" above

### "No customers found"
- **Cause**: No matching customer in the search
- **Solution**: 
  - Check spelling of customer name
  - Try searching by different information
  - Verify customer is registered in the system

---

## Best Practices

### For Loyalty Point Redemptions
✅ Verify customer identity before processing  
✅ Confirm customer wants to redeem points  
✅ Show available rewards clearly  
✅ Double-check point balance before processing  
✅ Keep receipts for customer records  
✅ Note any special requests in activity log  

### For Voucher Redemptions
✅ Verify voucher is not already expired  
✅ Check minimum purchase requirements  
✅ Confirm voucher applies to customer's purchase  
✅ Explain discount amount clearly  
✅ Verify usage limits before redemption  
✅ Keep voucher codes for records  

### General Best Practices
✅ Process redemptions promptly  
✅ Verify customer information  
✅ Always confirm redemption details  
✅ Monitor the activity log for accuracy  
✅ Report any system issues immediately  

---

## Common Scenarios

### Scenario 1: Customer has 150 points, wants ₱100 reward
- ₱100 reward = 100 points required
- Result: ✅ **Can proceed** (150 > 100)
- Customer ends with 50 points

### Scenario 2: Customer has 75 points, wants ₱100 reward
- ₱100 reward = 100 points required
- Result: ❌ **Cannot proceed** (75 < 100)
- Error: "Customer does not have enough points"

### Scenario 3: Voucher for ₱50 discount, minimum purchase ₱500
- Customer's purchase: ₱600
- Result: ✅ **Can redeem** (600 > 500 minimum)

### Scenario 4: Voucher expired on 2024-01-15, today is 2024-02-01
- Result: ❌ **Cannot redeem**
- Error: "Voucher is inactive or expired"

---

## Tips & Tricks

💡 **Tip 1**: You can switch tabs without losing the selected customer  
💡 **Tip 2**: Click "Clear Customer" to start fresh with a new customer  
💡 **Tip 3**: The search updates automatically as you type  
💡 **Tip 4**: Check Recent Redemptions to verify successful processing  
💡 **Tip 5**: Customer points update immediately after successful redemption  

---

## Support & Troubleshooting

**Issue**: Customer shows 0 available points but should have points
- Check if customer has an active loyalty card
- Verify points were earned from previous transactions
- Contact system administrator to review loyalty settings

**Issue**: Redemption appears to process but doesn't show in Recent Redemptions
- Wait a few seconds and refresh the page
- Check if you're on the correct page number in pagination
- Contact system administrator if issue persists

**Issue**: "An error occurred" message
- Note the exact error message
- Check your internet connection
- Try the redemption again
- Contact system administrator with error details

---

## Questions or Issues?

Contact your System Administrator for:
- Adding new loyalty rewards
- Modifying voucher settings
- Resetting customer points
- Troubleshooting system errors
- Reviewing redemption history reports

---

**Last Updated**: February 2024  
**Version**: 1.0.0
