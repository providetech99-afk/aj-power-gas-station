# Step-by-Step Verification - Invalid Action Error Fix

## 🎯 Goal
Verify that the "Invalid action" error is completely fixed

## 📋 Prerequisites
- XAMPP running (Apache + MySQL)
- Browser with Developer Tools (F12)
- Valid loyalty card number (e.g., LC-2024-00001)

---

## ✅ Step 1: Clear Browser Cache

This ensures you're getting the latest code, not cached versions.

### On Windows:
1. Press: **Ctrl + Shift + R** (while on the QR Scanner page)
2. Wait for page to reload completely

### On Mac:
1. Press: **Cmd + Shift + R**
2. Wait for page to reload

### Manual Method:
1. Press **F12** to open Developer Tools
2. Right-click on the refresh button (circular icon)
3. Select: "Empty cache and hard refresh"

**Expected**: Page reloads and shows fresh content ✅

---

## ✅ Step 2: Navigate to QR Scanner

1. Login to your AJ Power Gas Station system
2. Click on: **Cashier** (in menu)
3. Click on: **QR Code Scanner**

**Expected**: QR Scanner page loads with:
- Input field labeled "Card Number / QR Code"
- Blue "Start Camera" button
- Green "Stop Camera" button
- Empty "Card Details" panel on the right

---

## ✅ Step 3: Open Developer Tools

1. Press **F12** to open Developer Tools
2. Click on **Console** tab
3. Clear any existing messages

**Expected**: Clean console ready for new messages

---

## ✅ Step 4: Test Manual QR Entry

### In QR Scanner Input Field:
1. Click in the input field (should auto-focus)
2. Type: `LC-2024-00001` (or your valid card number)
3. Press: **ENTER** key

**Expected in Console** (watch for these messages):
```
✓ Processing QR data: LC-2024-00001
✓ Sending scan request with card_number: LC-2024-00001
✓ API Response Status: 200
✓ API Response Data: {success: true, data: {card_id: 1, ...}}
✓ Card info displayed successfully: {card_id: 1, ...}
```

**Expected on Page**:
- Customer name appears in right panel
- Customer code appears
- Available points displayed
- Green toast notification: "✅ Card scanned successfully!"

---

## ✅ Step 5: Verify Network Request

If console shows success, verify the network request details:

1. Click on **Network** tab (in F12)
2. Clear the network log
3. Type card number and press ENTER again
4. Look for POST request to `qrcode_simple.php`
5. Click on that request
6. Click on **Request** tab

**Expected Request**:
```
POST /aj-power-gas-station/api/qrcode_simple.php HTTP/1.1
Host: localhost
Content-Type: application/json

{
  "action": "scan_card",
  "card_number": "LC-2024-00001"
}
```

7. Click on **Response** tab

**Expected Response**:
```json
{
  "success": true,
  "message": "Card scanned successfully",
  "data": {
    "card_id": 1,
    "card_number": "LC-2024-00001",
    "customer_id": 5,
    "customer_name": "John Doe",
    "customer_code": "C001",
    "available_points": 1500,
    "contact_number": "09xxxxxxxxx",
    "total_purchases": 50000,
    "status": "active",
    "issue_date": "2024-01-01",
    "expiry_date": "2025-12-31"
  }
}
```

**Expected Status**: **200 OK** ✅

---

## ✅ Step 6: Verify Database

Confirm the card exists in database:

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Select database: **aj_power_gas_station**
3. Click on table: **loyalty_cards**
4. Look for card with number: **LC-2024-00001**

**Expected**:
- Card number exists
- Status = "active"
- Expiry date in future

---

## ✅ Step 7: Apply Points (Optional)

After scanning card successfully, test points application:

1. Enter transaction amount: `1000`
2. Leave transaction type: "Fuel & Products"
3. Click: **Apply Points** button

**Expected in Console**:
```
✓ Points applied successfully
✓ New balance updated
```

**Expected on Page**:
- Success section appears showing:
  - Points Earned: 1000
  - Transaction Amount: ₱1,000.00
  - New Balance: (increased)
  - Total Earned: (increased)

**Expected in Database**:
- Customer's available_points increased by 1000
- Customer's total_purchases increased by 1000
- New entry in loyalty_points_ledger

---

## ✅ Step 8: Test POS Integration (Optional)

If you have admin access:

1. Go to: **Admin → Point of Sale**
2. Look for blue **Scan** button
3. Click it (should open modal)
4. Type card number in modal
5. Press ENTER
6. Customer should appear in left panel

**Expected**:
- Modal opens
- Customer appears in POS left panel
- Can add items and process sale with points

---

## 🐛 Troubleshooting Guide

### Problem 1: Still Getting "Invalid action"

**Check these in order:**

1. **Browser Cache**
   - Did you do hard refresh (Ctrl+Shift+R)?
   - Try again, wait for page to fully load

2. **Network Request**
   - Open F12 → Network
   - Type card and press Enter
   - Look for `qrcode_simple.php` request
   - Click on it, check Request body
   - Does it have `"action": "scan_card"`?
   
   If NO:
   - Frontend isn't sending action correctly
   - Check cashier/qr-scanner.php around line 395
   
   If YES:
   - Backend isn't parsing it correctly
   - Check api/qrcode_simple.php around line 10

3. **Response Status**
   - Should be 200 OK
   - If 400, 404, 500: indicates backend issue
   - If 0, blank, error: indicates network issue

### Problem 2: "Card not found"

**Causes and solutions:**
- Card doesn't exist in database
  - Verify in phpMyAdmin: query `SELECT * FROM loyalty_cards`
  - Try different card number
- Card number spelling wrong
  - Check exact spelling (case-sensitive on some systems)
  - Use card numbers from database

### Problem 3: Console shows error but page looks fine

**This is OK** - Some messages might be warnings, not errors
- Check if customer info is displayed anyway
- If yes → Feature works despite message
- If no → Check specific error message

### Problem 4: Nothing happens on ENTER

**Check:**
1. Input field has focus (cursor blinking?)
2. You pressed ENTER, not just typed
3. Browser console shows any errors (red text)?
4. Check if JavaScript is enabled
5. Try different card number
6. Refresh page and try again

### Problem 5: Response Status 404

**Means:**
- `/api/qrcode_simple.php` not found
- Check URL path in Network tab
- Verify file exists at: `api/qrcode_simple.php`
- Check file permissions

### Problem 6: Response Status 500

**Means:**
- PHP error on server
- Check XAMPP Apache error log
- Look for recent PHP errors
- May need to restart Apache

---

## ✅ Success Checklist

Use this to verify everything is working:

| Step | Check | Result |
|------|-------|--------|
| 1 | Browser cache cleared | ⬜ |
| 2 | QR Scanner page loads | ⬜ |
| 3 | Developer Tools open (F12) | ⬜ |
| 4 | Console shows success messages | ⬜ |
| 5 | Network shows Status 200 | ⬜ |
| 6 | Request has correct JSON | ⬜ |
| 7 | Response has customer data | ⬜ |
| 8 | Customer info displays on page | ⬜ |
| 9 | Card exists in database | ⬜ |
| 10 | Can apply points successfully | ⬜ |

**All Checked ✅** = System is fully operational!

---

## 📊 Expected vs Actual Comparison

### BEFORE FIX (Broken):
```
Type: LC-2024-00001
Press: ENTER
Result: ❌ Nothing happens
Error: ❌ "Invalid action"
Console: ❌ No messages or error messages
Network: ❌ Request fails or returns 400
```

### AFTER FIX (Working):
```
Type: LC-2024-00001
Press: ENTER
Result: ✅ Customer appears instantly
Success: ✅ "Card scanned successfully!"
Console: ✅ All success messages appear
Network: ✅ Status 200, valid response
```

---

## 🔍 Detailed Log Output

When working correctly, Console should show (in order):

```javascript
// 1. User input detected
Processing QR data: LC-2024-00001

// 2. Frontend building request
Sending scan request with card_number: LC-2024-00001

// 3. Network response received
API Response Status: 200

// 4. Response data logged
API Response Data: {
  success: true,
  message: "Card scanned successfully",
  data: {
    card_id: 1,
    customer_id: 5,
    customer_name: "John Doe",
    customer_code: "C001",
    available_points: 1500,
    card_number: "LC-2024-00001",
    ...
  }
}

// 5. UI updated
Card info displayed successfully: {...}
```

---

## 📞 Still Need Help?

### Collect This Information:

1. **Console Output** (Screenshot)
2. **Network Request Details** (From F12 Network tab)
   - Request body
   - Response status
   - Response body
3. **PHP Error Log** (From XAMPP)
4. **Database Query Result**
   - `SELECT * FROM loyalty_cards WHERE card_number='LC-2024-00001'`

### Send Information to Support

Include:
- What you typed
- What you expected to happen
- What actually happened
- Error messages (exact text)
- Screenshots of:
  - Console tab
  - Network tab (request + response)
  - Page display

---

## ✅ Verification Complete!

If all steps pass → **QR Scanner is fully operational** ✅

You're ready to:
- Train staff on QR scanning
- Deploy to production
- Use in real transactions

---

**Document Version**: 1.0
**Last Updated**: December 9, 2026
**Status**: Ready for Verification
