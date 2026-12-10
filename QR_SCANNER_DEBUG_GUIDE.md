# QR Scanner Debugging Guide - "Error Scanning Card"

## Problem: Error message when trying to scan loyalty cards

This guide will help you identify and fix the issue.

---

## Step 1: Check Browser Console for Error Details

This is the FIRST and MOST IMPORTANT step.

### How to Check Console:

1. **Open Scanner Page**
   - Go to QR Code Scanner or POS page

2. **Open Browser Developer Tools**
   - Windows/Linux: **F12**
   - Mac: **Cmd + Option + I**

3. **Go to Console Tab**
   - Look for the "Console" tab at the top

4. **Try to Scan**
   - Scan a QR code or manually enter a card number

5. **Look for Error Messages**
   - Red text = Errors
   - Blue text = Info messages
   - Yellow text = Warnings

### What You'll See:

**Successful Scan Output:**
```
Processing QR data: LC-2024-00001
API Response Status: 200
API Response Data: {success: true, message: "Card scanned successfully", data: {...}}
```

**Failed Scan Output:**
```
Processing QR data: LC-2024-00001
API Response Status: 404
API Response Data: {success: false, message: "Card not found in system"}
```

---

## Step 2: Verify Database Has Active Loyalty Cards

### Check if Cards Exist:

**Using MySQL Command Line or PhpMyAdmin:**

```sql
SELECT lc.id, lc.card_number, lc.status, lc.expiry_date,
       c.full_name, c.customer_code, c.available_points
FROM loyalty_cards lc
JOIN customers c ON lc.customer_id = c.id
WHERE lc.status = 'active'
LIMIT 10;
```

### Expected Result:
Should show at least 1 active loyalty card:
```
id  | card_number | status | expiry_date | full_name | customer_code | available_points
1   | LC-2024-001 | active | 2025-12-31  | John Doe  | CUST-001      | 150.00
```

### If No Results:
- **Problem**: No active loyalty cards in database
- **Solution**: 
  1. Go to Admin → Loyalty Card Management
  2. Check if any cards exist
  3. If cards exist, check their status (must be "active")
  4. If no cards exist, issue one for a customer

---

## Step 3: Check Card Status in Database

### Query to Check Card Status:

```sql
SELECT lc.id, lc.card_number, lc.status, lc.expiry_date,
       c.full_name, c.customer_code
FROM loyalty_cards lc
JOIN customers c ON lc.customer_id = c.id
WHERE lc.card_number = 'LC-2024-00001';  -- Replace with your card number
```

### Valid Status Values:
- `active` ✅ (Will work)
- `inactive` ❌ (Won't work - shows "Card status is inactive")
- `blocked` ❌ (Won't work - shows "Card status is blocked")
- `expired` ❌ (Won't work - shows "Card status is expired")

### Fix if Inactive:
```sql
UPDATE loyalty_cards 
SET status = 'active'
WHERE card_number = 'LC-2024-00001';
```

---

## Step 4: Check Card Expiry Date

### Query:

```sql
SELECT lc.card_number, lc.expiry_date, 
       CURDATE() as today,
       IF(lc.expiry_date >= CURDATE(), 'VALID', 'EXPIRED') as expiry_status
FROM loyalty_cards lc
WHERE lc.card_number = 'LC-2024-00001';
```

### Expected Result:
```
card_number | expiry_date | today      | expiry_status
LC-2024-001 | 2025-12-31  | 2024-01-15 | VALID
```

### If Card is Expired:
Expiry date is in the past

**Fix Option 1: Update Expiry Date**
```sql
UPDATE loyalty_cards 
SET expiry_date = DATE_ADD(CURDATE(), INTERVAL 1 YEAR)
WHERE card_number = 'LC-2024-00001';
```

**Fix Option 2: Reissue Card**
1. Go to Admin → Loyalty Card Management
2. Mark old card as "blocked" or "expired"
3. Issue new card to customer

---

## Step 5: Verify Customer Data Exists

### Query:

```sql
SELECT c.id, c.customer_code, c.full_name, c.contact_number,
       c.available_points, c.status
FROM customers c
WHERE c.id IN (
    SELECT customer_id FROM loyalty_cards WHERE card_number = 'LC-2024-00001'
);
```

### Expected Result:
```
id | customer_code | full_name | contact_number | available_points | status
1  | CUST-001      | John Doe  | +639123456789  | 150.00           | active
```

### If No Result:
- **Problem**: Customer record is missing
- **Solution**: 
  1. Create customer first
  2. Then issue loyalty card to that customer

---

## Step 6: Test API Directly

### Method 1: Browser Console

1. Open Console (F12)
2. Paste this code:

```javascript
fetch('../api/qrcode_simple.php?action=scan_card', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ card_number: 'LC-2024-00001' })
})
.then(r => r.json())
.then(d => {
    console.log('Response:', JSON.stringify(d, null, 2));
})
.catch(e => console.error('Error:', e.message));
```

3. Press Enter
4. Look at the console output

### Expected Successful Response:
```json
{
  "success": true,
  "message": "Card scanned successfully",
  "data": {
    "card_id": 1,
    "card_number": "LC-2024-00001",
    "customer_id": 1,
    "customer_name": "John Doe",
    "customer_code": "CUST-001",
    "available_points": 150,
    "contact_number": "+639123456789",
    "total_purchases": 5000,
    "status": "active",
    "issue_date": "2024-01-15",
    "expiry_date": "2025-12-31"
  }
}
```

### Expected Error Responses:

**Card Not Found:**
```json
{
  "success": false,
  "message": "Card not found in system",
  "card_number": "LC-INVALID"
}
```

**Card Inactive:**
```json
{
  "success": false,
  "message": "Card status is inactive. Please contact support.",
  "status": "inactive"
}
```

**Card Expired:**
```json
{
  "success": false,
  "message": "Loyalty card has expired on 2023-12-31"
}
```

---

## Troubleshooting Tree

```
Error "Card not found"
├─ Card number is wrong
│  └─ Solution: Check QR code or manually type correct number
├─ Card doesn't exist in database
│  └─ Solution: Issue a new loyalty card
└─ Database query failed
   └─ Solution: Check database connection

Error "Card status is inactive/blocked"
└─ Solution: Update card status to "active" in database

Error "Card has expired"
└─ Solution: 
   ├─ Update expiry_date to future date
   └─ Or reissue card

API Response 404 (Not Found)
└─ Solution: Check if api/qrcode_simple.php exists

API Response 500 (Server Error)
└─ Solution: Check server error logs, database connection

No API Response / Timeout
└─ Solution:
   ├─ Check internet connection
   ├─ Check server is running
   └─ Check XAMPP Apache is running
```

---

## Common Issues & Fixes

### Issue 1: "Card not found in system"

**Cause**: Card doesn't exist in database

**Check**:
```sql
SELECT COUNT(*) FROM loyalty_cards WHERE card_number = 'LC-2024-00001';
```

**Fix**: 
1. Go to Admin → Loyalty Card Management
2. Issue a new card if none exist
3. Or manually type a valid card number if one exists

---

### Issue 2: "Card status is inactive"

**Cause**: Card status is not "active"

**Check**:
```sql
SELECT card_number, status FROM loyalty_cards 
WHERE card_number = 'LC-2024-00001';
```

**Fix**:
1. Go to Admin → Loyalty Card Management
2. Click edit icon for card
3. Change status to "Active"
4. Try again

---

### Issue 3: "Card has expired"

**Cause**: Expiry date is in the past

**Check**:
```sql
SELECT card_number, expiry_date, CURDATE() as today
FROM loyalty_cards 
WHERE card_number = 'LC-2024-00001';
```

**Fix Option 1**: Update in Database
```sql
UPDATE loyalty_cards 
SET expiry_date = '2025-12-31'
WHERE card_number = 'LC-2024-00001';
```

**Fix Option 2**: Reissue Card
1. Admin → Loyalty Card Management
2. Mark old card as "blocked"
3. Issue new card to customer

---

### Issue 4: Scanner Not Detecting QR Code

**Check**:
1. Browser console for detection logs
2. QR code quality (not faded/damaged)
3. Camera focus (wait 2-3 seconds)
4. Lighting conditions (add desk lamp)

**Fix**:
1. Improve lighting
2. Keep QR code centered
3. Hold steady for 2-3 seconds
4. Use different card if damaged
5. Manually enter card number in text field

---

### Issue 5: API Endpoint Not Found (404)

**Check**:
1. File exists: `/api/qrcode_simple.php`
2. File has `scan_card` action
3. URL path is correct

**Fix**: Ensure file exists and is readable

---

## SQL Query Checklist

Use these queries to verify everything:

```sql
-- 1. Check active loyalty cards
SELECT COUNT(*) as active_cards FROM loyalty_cards 
WHERE status = 'active';

-- 2. List all active cards with customer info
SELECT lc.card_number, c.full_name, c.customer_code, c.available_points, lc.status
FROM loyalty_cards lc
JOIN customers c ON lc.customer_id = c.id
WHERE lc.status = 'active'
LIMIT 10;

-- 3. Check specific card
SELECT lc.id, lc.card_number, lc.status, lc.expiry_date,
       c.full_name, c.customer_code, c.available_points
FROM loyalty_cards lc
JOIN customers c ON lc.customer_id = c.id
WHERE lc.card_number = 'LC-2024-00001';

-- 4. Find all cards (regardless of status)
SELECT lc.card_number, lc.status, lc.expiry_date, c.full_name
FROM loyalty_cards lc
JOIN customers c ON lc.customer_id = c.id
ORDER BY lc.created_at DESC
LIMIT 20;

-- 5. Count cards by status
SELECT status, COUNT(*) as count
FROM loyalty_cards
GROUP BY status;

-- 6. Find expired cards
SELECT card_number, expiry_date, CURDATE() as today
FROM loyalty_cards
WHERE expiry_date < CURDATE()
LIMIT 10;
```

---

## Enable Debug Mode

To see more detailed logging:

### In Browser Console:

```javascript
// Enable detailed logging
window.DEBUG_QR_SCANNER = true;
```

Then when you scan, you'll see detailed console messages about each step.

---

## Still Not Working?

### Collect This Information:

1. **Error message** from browser console (F12)
2. **Card number** you're trying to scan
3. **Database query result** for that card:
```sql
SELECT * FROM loyalty_cards WHERE card_number = 'YOUR_CARD_NUMBER';
```
4. **API response** from testing endpoint (Step 6 above)
5. **Browser type** and version
6. **Server logs** from XAMPP

### Check Server Logs:

**XAMPP Error Log**:
- Windows: `C:\xampp\apache\logs\error.log`
- Look for lines related to `qrcode_simple.php`

**Check if PHP Errors:**
1. Go to `api/qrcode_simple.php` in browser directly
2. Should show proper JSON error or no output
3. If you see HTML error, there's a PHP syntax error

---

## Quick Checklist

Before concluding something is broken:

- [ ] Browser console shows actual error message
- [ ] Loyalty card exists in database
- [ ] Card status is "active"
- [ ] Card is not expired
- [ ] Customer exists for card
- [ ] API endpoint returns JSON response
- [ ] Camera/QR code is functional
- [ ] Database connection working

---

## Support Information

If you're still having issues:

1. **Take screenshot** of browser console error
2. **Record SQL query result** for card in database
3. **Note exact error message** shown
4. **Provide card number** being tested
5. **Check server error log** for PHP errors

---

**Last Updated**: 2024
**Version**: 1.0
**Status**: Complete
