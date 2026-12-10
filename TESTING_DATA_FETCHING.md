# Testing Data Fetching Fixes

## Quick Test Checklist

After deploying the fixes, verify that data fetching works in all 5 admin pages:

### 1. Admin → Customer Management
- [ ] Page loads without errors
- [ ] Table shows "Loading customers..." spinner initially
- [ ] Customers table populates with data
- [ ] Search and filter work
- [ ] Add/Edit/Delete buttons work
- [ ] Export button works

**Key API Endpoint**: `api/customers.php?action=list`

### 2. Admin → Loyalty Card Management
- [ ] Page loads without errors
- [ ] Statistics cards show (Active Cards, Total Cards, etc.)
- [ ] Cards table populates
- [ ] Search and filter work
- [ ] Issue Card button works
- [ ] Export button works

**Key API Endpoint**: `api/loyalty.php?action=list_cards`

### 3. Admin → Voucher Management
- [ ] Page loads without errors
- [ ] Vouchers tab shows list of vouchers
- [ ] Assigned tab can load customer assignments
- [ ] Redemptions tab shows redemption history
- [ ] Create/Edit/Delete vouchers work
- [ ] Assign voucher to customer works

**Key API Endpoint**: `api/vouchers.php?action=list`

### 4. Admin → Point Redemption
- [ ] Page loads without errors
- [ ] Available Rewards section displays
- [ ] Customer search works
- [ ] Recent Redemptions table loads
- [ ] Redemption process works

**Key API Endpoint**: `api/loyalty.php?action=search` and others

### 5. Admin → User Management
- [ ] Page loads without errors
- [ ] Statistics show (Total Users, Active Users, Administrators)
- [ ] Users table populates
- [ ] Search works
- [ ] Add/Edit/Delete users work

**Key API Endpoint**: JavaScript loads simulated data (no API call)

## Browser Console Debugging

If pages still have issues, check the browser console for:

1. **Open Developer Tools** (F12)
2. **Go to Console tab**
3. **Look for errors** - should show API response or errors

### Common Errors to Look For

#### 400 Bad Request
- Missing required fields in API request
- Invalid JSON sent to API

#### 401 Unauthorized
- User not logged in
- Session expired
- Need to check `includes/auth-check.php`

#### 500 Internal Server Error
- Database connection failed
- SQL syntax error
- Missing database table

#### 404 Not Found
- API endpoint doesn't exist
- Wrong URL path

## Network Tab Testing

1. Open Developer Tools (F12)
2. Go to **Network** tab
3. Navigate to an admin page
4. Look for API calls like:
   - `/api/customers.php?action=list`
   - `/api/loyalty.php?action=list_cards`
   - `/api/vouchers.php?action=list`

5. Click on each request and check:
   - **Status**: Should be 200 (success)
   - **Response**: Should be valid JSON with `success: true`
   - **Response size**: Should have reasonable amount of data

### Example Successful Response
```json
{
  "success": true,
  "message": "Customers retrieved successfully",
  "data": {
    "customers": [
      {
        "id": 1,
        "customer_code": "CUST0001",
        "full_name": "John Doe",
        ...
      }
    ],
    "total": 42,
    "page": 1,
    "per_page": 20,
    "total_pages": 3
  }
}
```

## Direct API Testing

You can test APIs directly using curl or in the browser:

### Browser URL Method (GET only)
```
http://localhost/aj-power-gas-station/api/customers.php?action=list
```

Should return JSON with customer data.

### cURL Testing (if you have access to command line)
```bash
# Test customers list
curl "http://localhost/aj-power-gas-station/api/customers.php?action=list"

# Test vouchers list
curl "http://localhost/aj-power-gas-station/api/vouchers.php?action=list"

# Test loyalty cards
curl "http://localhost/aj-power-gas-station/api/loyalty.php?action=list_cards"
```

## Database Verification

If API returns no data, verify database has content:

### Check via phpMyAdmin
1. Go to phpMyAdmin (usually http://localhost/phpmyadmin)
2. Select database: `aj_power_gas_station`
3. Check tables have data:
   - `customers` table
   - `loyalty_cards` table
   - `vouchers` table
   - `users` table

### Sample SQL Queries
```sql
-- Check customers
SELECT COUNT(*) as total FROM customers;

-- Check loyalty cards
SELECT COUNT(*) as total FROM loyalty_cards;

-- Check vouchers
SELECT COUNT(*) as total FROM vouchers;

-- Check users
SELECT COUNT(*) as total FROM users;
```

## Common Issues & Solutions

### Issue: "Unauthorized" Error
**Solution**: 
- Verify you're logged in
- Check session is active
- Verify role permissions

### Issue: "No customers found" but table shows "Loading..."
**Solution**:
- Check Network tab for failed API calls
- Look for 500 errors in console
- Verify database connection in `config/database.php`
- Check database has customer data

### Issue: Statistics not showing but table loads
**Solution**:
- API working but query fails
- Check specific API action endpoint
- Verify database table structure

### Issue: "Cannot read properties of undefined"
**Solution**:
- API response format incorrect
- Check API returns proper JSON structure
- Verify `success` field is true in response

## Performance Tips

After verifying fixes work:

1. **Test with many records** (100+) to check pagination
2. **Test search** to verify filtering works
3. **Test sorting** if available
4. **Test export** to verify large data fetching
5. **Check browser console** for performance warnings

## Success Indicators

✅ All admin pages load without console errors
✅ All data tables populate correctly
✅ All API calls return 200 status
✅ Pagination works correctly
✅ Searching and filtering work
✅ CRUD operations (Create/Read/Update/Delete) work
✅ Export functions work
✅ No database errors in server logs

## Additional Notes

- Database fixes are compatible with existing code
- No schema changes were needed
- No breaking changes to API responses
- All changes are backward compatible
- Session-based authentication still required
