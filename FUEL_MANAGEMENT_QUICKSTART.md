# Fuel Management - Quick Start Guide

## Accessing the Fuel Management Pages

### From the Admin Dashboard

1. **Log in** as an Administrator
2. Look for the **Fuel** section in the left sidebar (under Inventory)
3. You'll see two options:
   - **Fuel Deliveries** - For recording supplier deliveries
   - **Fuel Inventory** - For monitoring stock and prices

---

## Fuel Deliveries Page

### Recording a New Fuel Delivery

1. Click the **"Record Delivery"** button in the top-right
2. Fill in the form:
   - **Delivery Number**: Auto-generated
   - **Fuel Type**: Select from dropdown (shows current price)
   - **Supplier**: Select supplier
   - **Delivery Date**: Date fuel arrived
   - **Quantity (Liters)**: Amount received
   - **Cost Per Unit**: Price per liter
   - **Total Cost**: Auto-calculated
   - **Delivery Time**: Time of delivery (optional)
   - **Truck Plate**: Vehicle identification (optional)
   - **Driver Name**: Deliverer's name (optional)
   - **Notes**: Any additional information

3. Click **"Save Delivery"**

✅ **What happens automatically**:
- Delivery number is generated (FD-YYYYMMDD-XXXX)
- Fuel stock is automatically increased
- Delivery is logged in the system
- Entry appears in Fuel Movements history

### Viewing Delivery History

**Statistics Cards** show:
- Total number of deliveries
- Total fuel received (all time)
- Total cost this month
- Number of deliveries this month
- Average cost per liter

**Filtering Options**:
- Search by delivery number
- Filter by fuel type
- Select date range
- Click **Filter** to apply

**Actions on Each Delivery**:
- **Eye Icon**: View complete delivery details
- **Trash Icon**: Delete delivery (reverses stock automatically)

---

## Fuel Inventory Page

### Monitoring Fuel Stock

The page displays **Fuel Type Cards** showing:
- Fuel name and status (Active/Inactive)
- Current stock level (liters)
- Minimum required level
- Current price (₱)
- Stock level progress bar
- Low Stock warning (if applicable)

**Color Coding**:
- 🟢 Green = Normal stock
- 🔴 Red = Low stock alert
- Blue border = Active fuel type
- Gray border = Inactive fuel type

### Adjusting Fuel Stock

1. Click **"Adjust Stock"** button OR click **"Adjust Stock"** on a specific fuel card
2. Select the fuel type
3. Current stock will display automatically
4. Choose adjustment type:
   - **Add Stock** - To increase inventory
   - **Remove Stock** - To decrease inventory
5. Enter quantity (liters)
6. Select reason for adjustment:
   - Spillage
   - Evaporation
   - Meter Adjustment
   - Inventory Count
   - Transfer
   - Theft
   - Other
7. Add notes (optional)
8. Click **"Save Adjustment"**

✅ **What happens**:
- Stock level is updated
- Movement is recorded in history
- Reason is logged
- Entry appears in Recent Fuel Movements table

### Updating Fuel Prices

1. Click **"Update Price"** button in the top-right
2. Select fuel type
   - Current price will show
3. Set new price (₱)
4. Select effective date
5. The system shows the price change:
   - Arrow indicating direction (↑ increase, ↓ decrease)
   - Amount and percentage change
6. Click **"Update Price"**

✅ **What happens**:
- Fuel price is updated
- Old price is saved in history
- Change is logged
- Activity is recorded in audit trail

### Viewing Stock Movements

The **Recent Fuel Movements** section shows:
- **Date/Time**: When movement occurred
- **Fuel Type**: Which fuel
- **Movement Type**: 
  - 🟢 Delivery (green)
  - 🔵 Sale (blue)
  - 🟠 Adjustment (orange)
  - 🔴 Loss (red)
- **Previous Stock**: Stock before movement
- **Movement Qty**: Amount added/removed (↑ positive, ↓ negative)
- **New Stock**: Stock after movement
- **Reference**: Delivery/transaction number
- **Processed By**: Which user made the entry

**Filter by Fuel Type**: Use dropdown to view specific fuel movements

---

## Statistics & Summary

### Dashboard Cards

**Fuel Deliveries Page**:
1. **Total Deliveries** - Lifetime count
2. **Total Fuel Received** - All deliveries combined
3. **Total Cost (This Month)** - Current month expenses
4. **This Month Deliveries** - Current month count
5. **Avg Cost Per Liter** - Average delivery cost

**Fuel Inventory Page**:
1. **Total Fuel Types** - Number of fuel products
2. **Total Inventory** - Combined stock (liters)
3. **Low Stock Alert** - Count of low-stock fuels
4. **Inventory Value** - Total inventory worth (₱)

---

## Common Tasks

### I want to record a fuel delivery
1. Go to **Fuel Deliveries** page
2. Click **"Record Delivery"**
3. Fill in supplier details and quantities
4. Click **"Save Delivery"**
✅ Stock automatically increases

### I need to adjust fuel stock (spillage, etc)
1. Go to **Fuel Inventory** page
2. Click **"Adjust Stock"** button
3. Select fuel type and adjustment reason
4. Enter quantity
5. Click **"Save Adjustment"**
✅ Movement is logged

### I need to update fuel prices
1. Go to **Fuel Inventory** page
2. Click **"Update Price"** button
3. Select fuel type
4. Enter new price and effective date
5. Click **"Update Price"**
✅ Price history is saved

### I need to cancel a delivery
1. Go to **Fuel Deliveries** page
2. Find the delivery in the table
3. Click the trash icon
4. Confirm deletion
✅ Stock is automatically reversed

### I want to see fuel price history
1. Go to **Fuel Inventory** page
2. Each fuel card shows the current price
3. Database stores complete history (view through reports)

### I need to filter deliveries by date
1. Go to **Fuel Deliveries** page
2. Use the date filters (From/To)
3. Click **"Filter"**

### I want to know which fuels are low on stock
1. Go to **Fuel Inventory** page
2. Look for red "Low Stock" labels on cards
3. Adjust filter to "Low Stock" to see only low items

---

## Tips & Best Practices

✅ **Always enter complete delivery information**
- Truck plate helps track vehicles
- Driver name aids in record keeping
- Notes can explain special conditions

✅ **Use correct adjustment reasons**
- Helps identify patterns
- Useful for analysis
- Maintains accurate records

✅ **Monitor low stock alerts**
- Plan deliveries ahead
- Avoid running out of fuel
- Review minimum stock levels in settings

✅ **Keep prices current**
- Update when receiving new deliveries
- Use effective dates for accounting
- Reference for cost analysis

✅ **Review movement history**
- Verify accuracy of entries
- Identify discrepancies
- Track fuel usage patterns

---

## Troubleshooting

### "Fuel type not found" error
→ The fuel type may be inactive. Go to Inventory Management to check status.

### Stock went negative
→ This shouldn't happen (system prevents it). If it did, contact administrator.

### Price not updating
→ Verify you have admin access. Check if fuel type still exists.

### No movements showing
→ Wait a moment and refresh. Movements appear after entries are saved.

### Delivery number shows error
→ Ensure fuel type is selected before clicking save.

---

## Related Pages

- **Inventory Management** - Manage store products inventory
- **Sales Reports** - See fuel sales analytics
- **Activity Logs** - Audit trail of all changes
- **Settings** - Configure fuel-related options

---

## Need Help?

Refer to:
- FUEL_MANAGEMENT_PAGES.md - Technical documentation
- FEATURES.md - Complete feature list
- Activity Logs - See what changes were made
- Database documentation - SQL schema details

---

**Happy fuel managing! 🚗⛽**
