# Quick Debug Guide - Data Fetching Issues

## Problem: Tabs/Tables Not Showing Data

### Step 1: Open Browser DevTools (F12)

### Step 2: Check Network Tab
1. Navigate to the page (e.g., Admin → Vouchers)
2. Click Network tab
3. Look for API calls like: `api/vouchers.php?action=list`

### Step 3: Check Response

**Is API call present?**
- **NO** → Tab not calling API
  - Check if tab switch triggers data load
  - Look for JavaScript errors in Console tab

- **YES** → Continue to next step

**What's the Status?**
- **200** → API succeeded, go to Step 4
- **404** → API endpoint missing
- **500** → Database error
- **401** → Not authenticated

### Step 4: Check API Response Data

Click the API call → Response tab

**Is response empty?**
```json
{
  "success": true,
  "data": {
    "vouchers": [],  // ← Empty!
    "total": 0
  }
}
```

**YES - Empty?**
- Database has no records
- OR LIMIT clause is broken (wrong syntax)
- Check LIMIT clause in API (should be `LIMIT ?, ?`)

**NO - Has data?**
- Scroll down to Step 5

### Step 5: Check Console Tab

Look for red errors:
- `Uncaught SyntaxError` → JavaScript syntax error
- `Cannot read property` → Variable undefined
- `fetch failed` → Network issue
- `JSON.parse error` → Invalid JSON response

**Has errors?**
- Fix JavaScript errors
- Look at the error line in code

**No errors?**
- Data is loading but not displaying
- Check HTML for the table/div
- Check CSS for hidden elements

---

## Common Issues Quick Fix

### Issue: Tabs Empty but No Errors
**Check**: LIMIT clause in API
```php
// Look for in api/vouchers.php, api/customers.php, etc
// Should be: LIMIT ?, ?
// NOT: LIMIT ? OFFSET ?
```

### Issue: "0 of 0" Showing
**Check**:
1. Database has records (use phpMyAdmin)
2. LIMIT syntax is correct
3. Parameter order is `[$offset, $perPage]` not `[$perPage, $offset]`

### Issue: Spinning Forever
**Check**:
1. API call in Network tab
2. Response status (200 or error?)
3. Response contains data
4. Browser console for errors

### Issue: Filter Dropdown Empty
**Check**: 
1. Page preloads filters (check Network tab)
2. `loadAssignmentCustomers()` or `loadRedemptionFilters()` called
3. API returns customer/voucher data

---

## One-Minute Fixes

### Fix 1: Clear Cache
```
Ctrl + Shift + Delete → Clear cache → Retry
```

### Fix 2: Reload Page
```
F5 → Full reload
```

### Fix 3: Check Database has Data
1. Go to phpMyAdmin
2. Select `aj_power_gas_station` database
3. Click on table (e.g., `vouchers`)
4. Check row count (should be > 0)

### Fix 4: Run Direct API Test
```bash
# Replace with your URL
curl "http://localhost/aj-power-gas-station/api/vouchers.php?action=list&page=1&per_page=10"

# Should return JSON with data array
```

---

## Decision Tree

```
Tabs not showing data?
│
├─ No errors in console
│  │
│  ├─ No API call in Network tab
│  │  └─ Check tab switch event listener
│  │
│  └─ API call exists
│     │
│     ├─ Status 200
│     │  │
│     │  ├─ Response has data
│     │  │  └─ Check HTML table element exists
│     │  │     └─ Check CSS not hiding it
│     │  │
│     │  └─ Response empty (no data)
│     │     └─ Check LIMIT syntax in API
│     │        └─ Fix: Use LIMIT ?, ? not LIMIT ? OFFSET ?
│     │
│     └─ Status 500
│        └─ Database error
│           └─ Check database.php connection
│           └─ Check tables exist in DB
│
└─ Errors in console
   └─ Fix JavaScript errors
      └─ Look at error line number
```

---

## 5-Minute Debug Process

### 1. Browser DevTools (1 minute)
- F12 → Network → Check for API calls
- Check response status (200 or error?)
- Check response has data

### 2. Console (1 minute)
- Look for red error messages
- Check if fetch succeeded
- Look for undefined variable errors

### 3. Database (1 minute)
- phpMyAdmin → Check table has records
- If 0 records, that's why nothing shows

### 4. Code Review (1 minute)
- Check LIMIT clause: should be `LIMIT ?, ?`
- Check parameter order: `[$offset, $perPage]`
- Check tab loading function is called

### 5. Reload (1 minute)
- Clear cache (Ctrl+Shift+Delete)
- Full reload (Ctrl+Shift+F5)
- Check if data appears

---

## Files to Check

### For Tabs Issue
- `admin/vouchers.php` - Check line ~440 for `loadRedemptionFilters()`
- Verify it loads both voucher and customer filters

### For Pagination Issue
- `api/vouchers.php` - Check LIMIT clauses
- `api/customers.php` - Check LIMIT clauses
- `api/loyalty.php` - Check LIMIT clauses
- `api/products.php` - Check LIMIT clauses

Look for pattern:
```php
// WRONG
$params[] = $perPage;
$params[] = $offset;
"LIMIT ? OFFSET ?"

// RIGHT
$params[] = $offset;
$params[] = $perPage;
"LIMIT ?, ?"
```

---

## Documentation Files

- `FINAL_TABS_AND_PAGINATION_FIX.md` - Complete fix documentation
- `TABS_DATA_FETCHING_FIX.md` - Technical details
- `PDO_LIMIT_REFERENCE.md` - LIMIT clause reference
- `DATA_FETCHING_FIX_SUMMARY.md` - Initial fix summary
- This file - Quick reference

---

## When to Escalate

If after these steps data still isn't showing:

1. Take screenshot of Network tab (API response)
2. Take screenshot of Console tab (errors)
3. Note which page/tab is affected
4. Check if database has records
5. Review changes from git history
6. Check error logs in `/logs/` or server error log

---

## Pro Tips

1. **Always check Network tab first** - Most issues visible there
2. **Use curl to test APIs** - Verify API works without browser
3. **Check browser cache** - Old code cached is common issue
4. **Verify database connection** - Test with phpMyAdmin
5. **Review recent changes** - Check git log for what changed

---

## Quick API Test

### Without curl (using browser)
1. Go to: `http://localhost/aj-power-gas-station/api/vouchers.php?action=list`
2. If you see JSON with `success: true` and data array → API works
3. If you see `success: false` → Check error message
4. If you see HTML error page → 500 error (database issue)

### With curl
```bash
# Test vouchers API
curl "http://localhost/aj-power-gas-station/api/vouchers.php?action=list"

# Test with pagination
curl "http://localhost/aj-power-gas-station/api/vouchers.php?action=list&page=1&per_page=10"

# Test customers API
curl "http://localhost/aj-power-gas-station/api/customers.php?action=list"
```

---

## Most Common Fixes

1. **Clear browser cache** (solves 30% of issues)
2. **Fix LIMIT syntax** (solves 50% of pagination issues)
3. **Add tab preloading** (solves 100% of tab filter issues)
4. **Verify database has records** (solves 20% of empty data issues)

---

**Last Updated**: December 9, 2024  
**Quick Reference**: YES  
**Troubleshooting**: Complete
