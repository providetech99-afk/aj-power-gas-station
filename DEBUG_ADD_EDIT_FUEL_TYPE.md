# Debug Guide - Add/Edit Fuel Type Not Working

## What I've Fixed

1. **Enhanced JavaScript Logging** - Added console.log statements throughout the submitFuelType function
2. **API Logging** - Added error_log statements in addFuelType and updateFuelType functions  
3. **Error Handling** - Improved error messages and debugging output

---

## How to Troubleshoot

### Step 1: Check Browser Console

1. Open the page and press `F12` to open Developer Tools
2. Go to the **Console** tab
3. Click the "Add Fuel Type" button
4. You should see these console logs:

```javascript
"Add Fuel Type button clicked"
"submitFuelType called with ID: "
"Form data prepared: {action: 'add_fuel_type', fuel_name: '...', ...}"
"Response status: 200"
"Response result: {success: true, ...}"
```

If you don't see these, the problem is in the frontend JavaScript.

### Step 2: Check PHP Error Logs

1. Open `C:\xampp\apache\logs\error.log` or check PHP error logs
2. Look for logs like:
```
addFuelType called
Received data: fuel_name=Diesel Premium, min_stock=1000, price=55.50, initial=5000, status=active
Fuel type added with ID: 5
```

If these don't appear, the API wasn't called correctly.

### Step 3: Verify Form Values

Add this to your browser console (F12 > Console tab):

```javascript
// Check if form elements exist and have values
console.log("Fuel Name:", document.getElementById('fuelTypeName').value);
console.log("Min Stock:", document.getElementById('minimumStock').value);
console.log("Current Price:", document.getElementById('currentPrice').value);
console.log("Status:", document.getElementById('fuelTypeStatus').value);
console.log("allFuels array:", allFuels);
```

### Step 4: Test API Directly

You can test the API endpoint directly by opening a new terminal and running:

```bash
# For Add
curl -X POST http://localhost/aj-power-gas-station/api/fuel.php \
  -d "action=add_fuel_type" \
  -d "fuel_name=Test Diesel" \
  -d "minimum_stock=1000" \
  -d "current_price=55.00" \
  -d "initial_stock=5000" \
  -d "status=active"

# For Update
curl -X POST http://localhost/aj-power-gas-station/api/fuel.php \
  -d "action=update_fuel_type" \
  -d "fuel_type_id=1" \
  -d "fuel_name=Updated Diesel" \
  -d "minimum_stock=1000" \
  -d "current_price=56.00" \
  -d "status=active"
```

---

## Common Issues and Fixes

### Issue 1: "Response status: 401"
**Problem:** Unauthorized - User not logged in
**Fix:** Make sure you're logged in to the admin panel before trying to add/edit fuel types

### Issue 2: "Response status: 403"
**Problem:** Forbidden - User doesn't have admin role
**Fix:** Make sure your user has admin role

### Issue 3: "Fuel type already exists"
**Problem:** You're trying to add a fuel type with a name that already exists
**Fix:** Use a unique fuel type name

### Issue 4: "Missing or invalid required fields"
**Problem:** One or more required fields are empty or have invalid values
**Fix:**
- Fuel Type Name must be filled (not empty)
- Minimum Stock must be >= 0
- Current Price must be >= 0
- All required fields must have values before submitting

### Issue 5: "Response: {success: false, message: 'Error adding fuel type: ...'}"
**Problem:** Database error or other server-side issue
**Fix:** 
- Check PHP error logs for detailed error message
- Look for PDOException in the error logs
- Verify database is running and connected

---

## Console Output Examples

### Successful Add Operation:
```
Add Fuel Type button clicked                               fuel-inventory.php:649
submitFuelType called with ID:                             fuel-inventory.php:1083
Form data prepared: {action: 'add_fuel_type', fuel_name: 'Diesel Premium', minimum_stock: '1000', current_price: '55.50', status: 'active'}  fuel-inventory.php:1097
Response status: 200                                       fuel-inventory.php:1105
Response result: {success: true, message: 'Fuel type added successfully!', data: {…}}  fuel-inventory.php:1106
Fuel type added successfully!
Closing modal: fuelTypeModal
Modal closed successfully
Opening modal: undefined
```

### Successful Edit Operation:
```
editFuelType called with ID: 1
Fuel found: {id: 1, fuel_name: 'Diesel', current_stock: 10000, minimum_stock: 2000, current_price: 48, status: 'active', …}
Opening modal: fuelTypeModal
Modal opened successfully
(User fills in form and clicks Submit)
submitFuelType called with ID: 1
Form data prepared: {action: 'update_fuel_type', fuel_type_id: '1', fuel_name: 'Diesel Updated', minimum_stock: '2500', current_price: '50.00', status: 'active'}
Response status: 200
Response result: {success: true, message: 'Fuel type updated successfully!', data: null}
Fuel type updated successfully!
```

---

## Testing Checklist

### Add Fuel Type
- [ ] Modal opens when "Add Fuel Type" button clicked
- [ ] Form is empty/reset
- [ ] "Initial Stock" field is visible
- [ ] All form fields can be filled
- [ ] Submit button works
- [ ] Success message appears
- [ ] Modal closes
- [ ] Inventory grid refreshes with new fuel type
- [ ] Check browser console for errors
- [ ] Check PHP error logs for logs

### Edit Fuel Type
- [ ] Edit button appears on each fuel card
- [ ] Modal opens when Edit button clicked
- [ ] Modal title changes to "Edit Fuel Type"
- [ ] Form fills with existing fuel data
- [ ] "Initial Stock" field is hidden
- [ ] Submit button text changes to "Update Fuel Type"
- [ ] Submit button works
- [ ] Success message appears
- [ ] Modal closes
- [ ] Inventory grid updates with changes
- [ ] Check browser console for errors

### Delete Fuel Type
- [ ] Delete button appears on each fuel card
- [ ] Clicking Delete shows confirmation dialog
- [ ] Confirming deletion removes fuel type
- [ ] Inventory grid refreshes
- [ ] Cannot delete if fuel type has transactions (should show error message)

---

## Database Verification

To verify the database is working, you can run these SQL queries:

```sql
-- Check if fuel_types table exists
SELECT * FROM fuel_types;

-- Count fuel types
SELECT COUNT(*) as total_fuel_types FROM fuel_types;

-- Check structure
DESCRIBE fuel_types;

-- Check fuel movements table (for logging)
SELECT * FROM fuel_movements ORDER BY created_at DESC LIMIT 5;

-- Check activity logs (for logging)
SELECT * FROM activity_logs WHERE module = 'Fuel Management' ORDER BY created_at DESC LIMIT 10;
```

---

## Code Changes Made

### Frontend (admin/fuel-inventory.php)
1. Enhanced `submitFuelType()` with console logging
2. Added error logging in `editFuelType()`
3. Added error logging in `deleteFuelType()`
4. Improved `openModal()` and `closeModal()` with verification
5. Added null checks in `setupEventListeners()`

### Backend (api/fuel.php)
1. Added `error_log()` calls in `addFuelType()`
2. Added `error_log()` calls in `updateFuelType()`
3. Detailed logging of received data
4. Logging of database operations

---

## Browser Console Commands

You can run these commands in the browser console (F12 > Console):

```javascript
// Test if elements exist
console.log("Modal exists:", !!document.getElementById('fuelTypeModal'));
console.log("Form exists:", !!document.getElementById('fuelTypeForm'));
console.log("Add button exists:", !!document.getElementById('addFuelTypeBtn'));

// Test opening modal directly
openModal('fuelTypeModal');

// Test closing modal directly
closeModal('fuelTypeModal');

// View all fuels loaded
console.log("All fuels:", allFuels);

// Test form submission manually
submitFuelType();
```

---

## Next Steps

1. **Follow the troubleshooting steps above** to identify where the problem is
2. **Check console output** while performing add/edit operations
3. **Check PHP error logs** for server-side issues
4. **If still stuck**, share:
   - Browser console output (copy/paste the full console logs)
   - PHP error logs (from C:\xampp\apache\logs\error.log)
   - The error message shown in the alert dialog

---

## Expected Working Behavior

1. User clicks "Add Fuel Type" → Modal opens blank
2. User fills form → Submits
3. Frontend sends data to API via POST to `../api/fuel.php`
4. Backend validates and inserts into `fuel_types` table
5. Backend returns JSON response with `{success: true}`
6. Frontend shows "Fuel type added successfully!" alert
7. Frontend closes modal
8. Frontend refreshes inventory list
9. New fuel type appears in grid

