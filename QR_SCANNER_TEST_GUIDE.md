# QR Scanner Testing Guide - Step by Step

## ✅ Prerequisites Check

Before testing, verify:

1. **XAMPP is running**
   - Apache: Running ✓
   - MySQL: Running ✓

2. **Database has loyalty cards**
   ```bash
   Open phpMyAdmin → aj_power_gas_station → loyalty_cards table
   Should show cards like: LC-2024-00001, LC-2024-00002, etc.
   ```

3. **PHP files are updated**
   - ✓ `api/qrcode_simple.php` - Backend API
   - ✓ `cashier/qr-scanner.php` - Cashier QR Scanner UI
   - ✓ `admin/pos.php` - Admin POS integration

---

## 🧪 Test 1: Manual QR Code Entry (PRIMARY - EASIEST)

### Steps:
1. **Login** to your AJ Power Gas Station system
2. **Navigate** to: **Cashier → QR Code Scanner**
3. **Look** at the input field that says "Card Number / QR Code"
4. **Type** a valid card number (e.g., `LC-2024-00001`)
5. **Press Enter** key
6. **Wait** for 1-2 seconds

### Expected Results:
✅ Customer name appears in the right panel
✅ Customer code displays
✅ Available points shows (e.g., "1500 pts")
✅ Green toast notification: "✅ Card scanned successfully! [Customer Name]"
✅ Transaction section appears below

### If It Works:
- 🎉 Main scanning functionality is **FIXED**
- Write down the card number you used: `_______________`

### If It Doesn't Work:
- Check error message in red toast notification
- Open browser Developer Tools (F12) → Console tab
- Take screenshot of any error messages
- See **Troubleshooting** section below

---

## 🧪 Test 2: Camera Scanning (SECONDARY - OPTIONAL)

### Prerequisites:
- Browser must have camera permission
- Have a physical loyalty card with QR code or printout

### Steps:
1. **Go to**: Cashier → QR Code Scanner
2. **Click** blue button "Start Camera"
3. **Allow** camera permission when prompted
4. **Wait** for camera to load (black box with green rectangle overlay)
5. **Point** camera at the QR code on the loyalty card
6. **Keep still** for 1-2 seconds

### Expected Results:
✅ Camera opens successfully
✅ Green rectangle overlay visible (scanning area)
✅ When QR code is detected → customer info appears
✅ Green toast: "✅ Card scanned successfully!"
✅ Camera automatically stops

### If Camera Doesn't Detect:
- Try moving the card closer/farther
- Ensure good lighting
- Try a different angle
- **Don't worry** - manual entry still works as backup!

### Stop Camera:
- Click "Stop Camera" button to close camera
- Or simply reload the page

---

## 🧪 Test 3: Apply Points to Transaction

### Prerequisites:
- Must have successfully scanned a card (Test 1 or 2)

### Steps:
1. **After card is scanned**, you should see customer details on right
2. **Scroll down** (if needed) to see "Apply Points to Transaction" section
3. **Enter** transaction amount: `1000` (PHP)
4. **Leave** transaction type as "Fuel & Products"
5. **Leave** reference number blank (optional)
6. **Click** green button "Apply Points"

### Expected Results:
✅ Loading overlay appears briefly
✅ Success section appears showing:
   - Points Earned: 1000
   - Transaction Amount: ₱1000.00
   - New Balance: (previous balance + 1000)
   - Total Earned: (all-time total)
✅ Transaction appears in "Recent Transactions" table at bottom

### Success Result Example:
```
Points Earned: 1000
Transaction Amount: ₱1,000.00
New Balance: 2500
Total Earned: 5000
```

---

## 🧪 Test 4: POS Integration

### Prerequisites:
- Must be logged in as Admin
- POS system must be accessible

### Steps:
1. **Go to**: Admin → Point of Sale
2. **Look** for the blue "Scan" button (should be near search bar)
3. **Click** the "Scan" button
4. **A modal should open** with QR scanner
5. **Type** card number: `LC-2024-00001`
6. **Press Enter**

### Expected Results:
✅ Modal opens with QR scanner form
✅ Customer details displayed in modal
✅ Customer appears in left panel
✅ Available points show for the customer
✅ Can add items to cart
✅ Points are deducted/added based on transaction

### Note:
- If modal doesn't open, check browser console for errors
- If customer doesn't appear, try manual entry in the modal field

---

## 🧪 Test 5: Verify Database Changes

### After applying points, verify database was updated:

1. **Open phpMyAdmin**
2. **Go to**: aj_power_gas_station → customers table
3. **Search** for the customer whose card you scanned
4. **Check** these fields:
   - `available_points` - should be increased by transaction amount
   - `total_points_earned` - should be increased
   - `total_purchases` - should be increased by transaction amount
   - `total_transactions` - should be increased by 1

### Example:
Before: available_points = 1500
After scanning 1000 PHP transaction: available_points = 2500 ✓

---

## 🐛 Troubleshooting Guide

### Error: "Card not found in system"
**Problem**: Card number doesn't exist in database
**Solution**:
1. Check Database: phpMyAdmin → loyalty_cards
2. Verify card number spelling (e.g., `LC-2024-00001`)
3. Try another card number
4. Create test card if none exist

### Error: "Card status is inactive/disabled"
**Problem**: Card is not marked as "active" in database
**Solution**:
1. Go to Admin → Loyalty Cards
2. Find the card
3. Change status to "Active"
4. Try scanning again

### Error: "Loyalty card has expired"
**Problem**: Card's expiry date has passed
**Solution**:
1. Go to Admin → Loyalty Cards
2. Click on the card
3. Update expiry date to future date
4. Try scanning again

### Nothing happens when pressing Enter
**Problem**: Event listener not working
**Solution**:
1. Refresh the page (Ctrl+R or Cmd+R)
2. Click in the input field
3. Type card number again
4. Press Enter
5. If still not working → Check browser console (F12)

### "Cannot set properties of null" error
**Problem**: HTML elements not found
**Solution**:
1. Refresh page completely (Ctrl+Shift+R)
2. Try again
3. If persists, check that all HTML elements are properly loaded
4. Clear browser cache and try again

### Browser Console Shows Red Errors
**How to Check**:
1. Press F12 to open Developer Tools
2. Click "Console" tab
3. Look for red error messages
4. Send screenshot of errors

**Common Errors to Fix**:
```
❌ TypeError: Cannot read properties of null (reading 'textContent')
✓ Fixed - element doesn't exist or page not fully loaded

❌ Fetch failed: 404 Not Found
✓ Check API endpoint URL is correct

❌ SyntaxError: Unexpected token < in JSON at position 0
✓ Server returned HTML instead of JSON (check PHP file)
```

### Camera Permission Denied
**Problem**: Browser blocks camera access
**Solution**:
1. Click the lock icon in address bar
2. Find "Camera" permission
3. Change to "Allow"
4. Refresh page
5. Try again

### Manual Entry Works But Camera Doesn't
**This is OK!** Manual entry is the primary method and is fully functional.
Camera scanning is secondary/optional. Use manual entry as backup.

---

## 📊 Database Query Reference

### Check all loyalty cards:
```sql
SELECT card_number, status, customer_id FROM loyalty_cards LIMIT 10;
```

### Check specific customer's points:
```sql
SELECT full_name, available_points, total_points_earned, total_purchases 
FROM customers 
WHERE customer_code = 'C001';
```

### Check card expiry dates:
```sql
SELECT card_number, expiry_date, status 
FROM loyalty_cards 
WHERE expiry_date > NOW();
```

### Check loyalty points ledger (transaction history):
```sql
SELECT * FROM loyalty_points_ledger 
ORDER BY created_at DESC 
LIMIT 10;
```

---

## ✅ Full Test Checklist

Use this checklist to verify everything is working:

| Test | Expected | Result | Notes |
|------|----------|--------|-------|
| Manual Entry (Enter) | Customer appears | ⬜ |  |
| Camera Opens | Video loads | ⬜ |  |
| Camera Scan | Customer appears | ⬜ |  |
| Apply Points | Points increased | ⬜ |  |
| POS Integration | Modal opens | ⬜ |  |
| Database Updated | Points changed | ⬜ |  |
| Toast Notifications | Messages appear | ⬜ |  |
| Error Handling | Errors show clearly | ⬜ |  |

**Legend**: ⬜ Not tested | ✅ Pass | ❌ Fail

---

## 📞 Still Having Issues?

If tests fail, collect this information:

1. **Browser Console Output** (F12 → Console)
   - Copy-paste any red error messages

2. **Network Request Details** (F12 → Network)
   - Click on POST request to `qrcode_simple.php`
   - Check Request body
   - Check Response

3. **PHP Error Log** (XAMPP → Logs → Apache)
   - Look for recent errors
   - Share relevant lines

4. **Database State**
   - Run query: `SELECT * FROM loyalty_cards LIMIT 5;`
   - Share results

5. **What You Entered**
   - Card number tried: `_______________`
   - Transaction amount: `_______________`

---

## 🎉 Success Indicators

Your QR scanner is working perfectly when:

✅ Manual entry works every time
✅ Customer info displays correctly
✅ Points can be applied to transactions
✅ Database updates reflect the changes
✅ Toast notifications appear
✅ No red errors in console
✅ Works in both Cashier and Admin POS

---

**Updated**: December 9, 2026
**Status**: All fixes applied and ready for testing
