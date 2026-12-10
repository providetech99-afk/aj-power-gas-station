# QR Scanner Troubleshooting & Debugging Guide

## Problem: "Scanner not showing customer loyalty card after scanning QR code"

### Root Causes & Solutions

---

## Issue 1: QR Code Not Being Detected

### Symptoms
- Camera is on but not detecting any QR codes
- No scanner status messages
- Camera shows but nothing happens

### Diagnosis Steps

**Step 1: Check Browser Console**
1. Open browser developer tools: **F12**
2. Go to **Console** tab
3. Look for error messages
4. Take screenshot of any errors

**Step 2: Verify Camera Access**
- Browser should ask for camera permission
- Must click "Allow"
- If blocked, check browser settings

**Step 3: Check QR Code Quality**
- QR code should be:
  - Black and white with good contrast
  - Not damaged or faded
  - Completely visible (all corners)
  - On printed or screen card

**Step 4: Test Lighting**
- Ensure adequate lighting
- Try different room lighting
- Avoid harsh shadows
- Avoid glare on code

### Solutions

**If Camera Permission Issue:**
1. Clear browser site data: Settings → Privacy → Clear data
2. Reload page
3. Grant camera permission when asked

**If QR Code Quality Issue:**
1. Check if card code is damaged
2. Try scanning different loyalty card
3. Print test QR code from https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=LC-2024-00001
4. Try scanning that test code

**If Lighting Issue:**
1. Move to brighter location
2. Use desk lamp to illuminate QR code
3. Ensure code is not in shadow
4. Avoid bright glare on code

---

## Issue 2: QR Code Detected But Customer Card Not Showing

### Symptoms
- QR code appears to be detected (toast message shown)
- But customer information doesn't display
- Card details blank or missing

### Root Cause Analysis

This typically means:
1. QR detection worked ✓
2. API call failed ✗
3. Card lookup failed ✗
4. Customer data not found ✗

### Diagnosis Steps

**Step 1: Check Browser Console for Error Messages**
```
F12 → Console → Look for error messages
Common errors:
- "Card not found"
- "Card is inactive"
- "Card has expired"
- Network errors
```

**Step 2: Verify Card Number in QR Code**
1. Scan QR code manually:
   - In modal, there's a text input field
   - Open another tab and paste: https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=[QR_DATA]
   - Should show a QR code for that data

**Step 3: Check if Loyalty Card Exists in Database**
Database query to verify:
```sql
SELECT lc.id, lc.card_number, lc.status, c.full_name
FROM loyalty_cards lc
JOIN customers c ON lc.customer_id = c.id
WHERE lc.card_number = 'LC-2024-00001';  -- Replace with scanned card number
```

**Step 4: Check Card Status**
Card status can be:
- `active` → Should work ✓
- `inactive` → Won't work ✗
- `blocked` → Won't work ✗
- `expired` → Won't work ✗

### Solutions by Error Message

**"Card not found"**
- Loyalty card doesn't exist in database
- Card number in QR code is different from what's in database
- Database issue

**Fix**: 
1. Check if card exists: Admin → Loyalty Cards
2. Verify card number matches QR code
3. Create missing card if needed

---

**"Card is inactive/blocked/expired"**
- Card status is not "active"

**Fix**:
1. Go to Admin → Loyalty Card Management
2. Find the card
3. Click edit icon
4. Change status to "Active"
5. Try scanning again

---

**Network Error / API Error**
- Backend API call failed

**Fix**:
1. Check browser console for exact error
2. Verify `/api/qrcode_simple.php` exists
3. Check database connection working
4. Test API directly in browser:
```
POST to: http://localhost/aj-power-gas-station/api/qrcode_simple.php?action=scan_card
Body: {"card_number": "LC-2024-00001"}
```

---

## Issue 3: Manual QR Input Not Working

### Symptoms
- Can manually enter QR code text
- Nothing happens after Enter
- No error message

### Solutions

**Step 1: Verify QR Input Field**
- Text input should be visible
- Should have autofocus (cursor in field)
- Should accept text entry

**Step 2: Test Manual Entry**
1. Click in QR input text field
2. Type: `LC-2024-00001` (or valid card number)
3. Press Enter
4. Should process

**Step 3: Check for JavaScript Errors**
1. F12 → Console
2. Look for "processQRData" errors
3. Look for fetch/network errors

**Step 4: Verify Event Listener**
In browser console, type:
```javascript
document.getElementById('qrInput')
// Should show the input element
// If undefined, element not found
```

### Fix
1. Ensure page fully loaded
2. Refresh page
3. Try different browser
4. Check if JavaScript is enabled

---

## Issue 4: Instascan Library Not Loading

### Symptoms
- Status shows "Camera Active (jsQR)" instead of "Instascan"
- Slower scanning
- Different behavior

### Explanation
- Instascan is optional library
- Falls back to jsQR if not available
- Both work, Instascan is faster

### Is This a Problem?
**No** - jsQR is a valid fallback
- Still detects QR codes
- Just slower (1-2 seconds vs 0.5-1 second)
- Works in all browsers

### If You Want Instascan
- Use Chrome, Firefox, or Edge (90+)
- Avoid Safari if possible
- Ensure JavaScript enabled
- Check CDN available: https://cdn.jsdelivr.net/npm/instascan@1.0.0/js/instascan.min.js

---

## Complete Testing Checklist

### Before Scanning
- [ ] Browser: Chrome, Firefox, Safari, or Edge (latest version)
- [ ] Camera: Connected and working
- [ ] Permissions: Camera permission granted to website
- [ ] Internet: Connected
- [ ] QR Code: Printed or on screen, good quality
- [ ] Lighting: Adequate, no harsh shadows

### During Scanning
- [ ] Camera starts when "Start Scanner" clicked
- [ ] Green camera indicator shows
- [ ] Can see camera preview
- [ ] QR code centered in frame
- [ ] Holding steady for 2-3 seconds
- [ ] Browser not throwing errors (F12 Console)

### After Scanning
- [ ] Toast message shows success/error
- [ ] Customer name displays (if successful)
- [ ] Card details populate
- [ ] Transaction amount field ready
- [ ] No browser errors

---

## Debug Information to Collect

If scanning still not working, collect this info:

**1. Browser Information**
- Browser name and version
- Operating system
- Device type (desktop/mobile/tablet)
- Screenshot of URL bar

**2. Console Errors** (F12 → Console)
- Copy all error messages
- Note any red text errors
- Screenshots of errors

**3. Network Tab** (F12 → Network)
- Filter for "qrcode_simple"
- Take screenshot of API call
- Note response status (200, 404, 500, etc.)

**4. Card Information**
- Card number being scanned
- Expected customer name
- Card status in database

**5. Environment**
- Lighting conditions (bright/dim)
- QR code quality (clear/faded)
- Camera distance from code
- Phone/device type

---

## API Debugging

### Test API Endpoint Directly

**Using Browser Console:**
```javascript
fetch('../api/qrcode_simple.php?action=scan_card', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ card_number: 'LC-2024-00001' })
})
.then(r => r.json())
.then(d => console.log(JSON.stringify(d, null, 2)))
.catch(e => console.error(e))
```

**Expected Success Response:**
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
    "contact_number": "+63912345678",
    "total_purchases": 5000,
    "status": "active",
    "issue_date": "2024-01-15",
    "expiry_date": "2025-12-31"
  }
}
```

**Expected Error Response:**
```json
{
  "success": false,
  "message": "Card not found",
  "card_number": "LC-INVALID"
}
```

### Check Database Directly

**Query to find cards:**
```sql
SELECT lc.id, lc.card_number, lc.status, lc.issue_date, lc.expiry_date,
       c.id as customer_id, c.full_name, c.customer_code, c.available_points
FROM loyalty_cards lc
JOIN customers c ON lc.customer_id = c.id
ORDER BY lc.created_at DESC
LIMIT 10;
```

---

## Common Error Messages & Fixes

| Error | Cause | Fix |
|-------|-------|-----|
| "Card not found" | Card doesn't exist in DB | Create card or check number |
| "Card is inactive" | Card status is inactive | Change status to active |
| "Card has expired" | Expiry date passed | Renew card or update date |
| "Camera access denied" | No permission | Grant camera permission |
| "Camera not available" | No camera device | Use device with camera |
| Network error | API call failed | Check API endpoint exists |
| "Card number required" | Empty card number | Ensure QR detected correctly |

---

## Step-by-Step Restoration

If nothing is working:

**Step 1: Clear Browser Cache**
- Ctrl+Shift+Delete (Windows)
- Cmd+Shift+Delete (Mac)
- Select all, click Clear

**Step 2: Reload Page**
- Ctrl+F5 (Windows)
- Cmd+Shift+R (Mac)

**Step 3: Try Different Browser**
- Chrome (best)
- Firefox
- Safari
- Edge

**Step 4: Check Database**
- Verify loyalty cards exist
- Verify cards are active
- Verify customer data present

**Step 5: Test Manual Entry**
- Manually type card number in text field
- Press Enter
- Should work without scanning

**Step 6: Check API**
- Test API endpoint directly (see above)
- Check response format
- Verify data returned

---

## Support Information

When contacting support, provide:

1. **What you did**: Step by step actions
2. **What happened**: Exact error/behavior
3. **What you expected**: What should happen
4. **Environment**: Browser, device, OS
5. **Console errors**: Screenshot or copy of errors
6. **Card number**: What card being tested
7. **Database query results**: Card info from DB

---

## Quick Reference Commands

**Browser Console Debug:**
```javascript
// Check if Instascan loaded
typeof Instascan !== 'undefined'  // true = loaded, false = not loaded

// Check if jsQR loaded
typeof jsQR !== 'undefined'  // true = loaded, false = not loaded

// Test API
fetch('../api/qrcode_simple.php?action=scan_card', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ card_number: 'LC-TEST-001' })
}).then(r => r.json()).then(d => console.log(d))
```

---

**This should resolve most QR scanner issues. If not resolved, follow the support information section above.**
