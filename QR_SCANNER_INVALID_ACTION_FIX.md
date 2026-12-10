# ❌ Error: Invalid Action - FIX GUIDE

## Problem
You're getting: "❌ Error: Invalid action"

## Root Cause
The backend wasn't properly extracting the `action` parameter from the JSON POST body.

## What Was Fixed

### Backend Fix (api/qrcode_simple.php)

**BEFORE** (Wrong - couldn't read POST JSON):
```php
$action = $_GET['action'] ?? $_POST['action'] ?? '';
```

**AFTER** (Correct - properly extracts from JSON):
```php
$action = $_GET['action'] ?? null;

if (!$action && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $data = json_decode($rawInput, true);
        $action = $data['action'] ?? null;
    }
}
```

**What This Does**:
1. First checks GET parameter (`?action=scan_card`)
2. If no GET action, reads raw POST body
3. Decodes JSON from POST body
4. Extracts `action` from JSON object
5. Falls back to empty string if nothing found

---

## Testing the Fix

### Step 1: Verify Backend Fix

Open browser Developer Tools (F12) and check Console:

```
Type: LC-2024-00001
Press: ENTER

Expected Console Output:
- "Processing QR data: LC-2024-00001"
- "Sending scan request with card_number: LC-2024-00001"
- "API Response Status: 200" ← Look for this!
- "API Response Data: {success: true, data: {...}}"
```

### Step 2: Check Network Request

1. Press F12 to open Developer Tools
2. Click "Network" tab
3. Clear console
4. Type card number and press Enter
5. Look for POST request to `qrcode_simple.php`
6. Click on the request
7. Check "Request" section:
   ```
   POST /api/qrcode_simple.php
   
   Request Body (JSON):
   {
     "action": "scan_card",
     "card_number": "LC-2024-00001"
   }
   ```
8. Check "Response" section:
   - Status should be: **200 OK** ✅
   - Response should be: `{success: true, data: {...}}`

### Step 3: Check PHP Error Log

1. Open XAMPP Control Panel
2. Click "Logs" for Apache
3. Look for recent entries with "API Request"
4. Should show: `API Request - Action: 'scan_card', Method: POST, Body: {...}`

---

## Troubleshooting

### If Still Getting "Invalid action"

**Scenario 1: Response Status 200 but still error**
- Check if response has `success: false`
- Error message will tell what's wrong
- Could be: card not found, invalid JSON, etc.

**Scenario 2: Response Status 400**
- Backend didn't recognize the action
- Check Network tab → Response
- Should show: `{"success": false, "message": "Invalid action: ..."`

**Scenario 3: Connection Failed / CORS Error**
- Browser blocked the request
- Check if fetch URL is correct: `../api/qrcode_simple.php`
- Clear browser cache (Ctrl+Shift+R)
- Try different browser

---

## Debug Information Collection

If you still have issues, collect this information:

### 1. Browser Console Output (F12 → Console)
```
Copy-paste any error messages you see
Example:
  "Processing QR data: LC-2024-00001"
  "API Response Status: 400"
  "TypeError: Cannot read..."
```

### 2. Network Request Details (F12 → Network)
Click on the POST request to `qrcode_simple.php`:

**Request Headers:**
- POST /api/qrcode_simple.php HTTP/1.1
- Content-Type: application/json

**Request Body:**
```json
{
  "action": "scan_card",
  "card_number": "LC-2024-00001"
}
```

**Response:**
```json
{
  "success": false,
  "message": "...",
  "valid_actions": ["scan_card", "apply_points", "get_qr_data"]
}
```

### 3. PHP Error Log
From XAMPP Control Panel → Apache Logs

Look for recent entry with: `API Request - Action:`

---

## Valid Actions

The backend now supports these actions:

```
scan_card        → Scan loyalty card
apply_points     → Apply points to transaction
get_qr_data      → Get QR code data for card
```

---

## Quick Test (After Fix)

1. **Go to**: Cashier → QR Code Scanner
2. **Type**: LC-2024-00001
3. **Press**: ENTER
4. **Wait**: 1-2 seconds
5. **See**: Customer name and points

✅ If you see customer info → **FIX WORKED!**

---

## Common Issues & Solutions

| Issue | Cause | Solution |
|-------|-------|----------|
| Still getting "Invalid action" | Action not extracted from JSON | Verify JSON is being sent correctly in Network tab |
| "Card not found" | Card doesn't exist in DB | Check if card exists: `SELECT * FROM loyalty_cards` |
| Blank response | JSON parsing error | Check request body format in Network tab |
| Connection error | Frontend can't reach backend | Verify URL path: `../api/qrcode_simple.php` |
| CORS error | Cross-origin issue | Usually browser cache - try Ctrl+Shift+R |

---

## Files Updated

✅ `api/qrcode_simple.php` - Fixed action extraction from JSON POST

---

## Next Steps

1. **Test immediately** - Use quick test above
2. **Check Network tab** - Verify request/response format
3. **Review PHP logs** - Confirm action is being extracted
4. **Report issues** - If still failing, provide network request details

---

## Support

For detailed help:
- Check QR_SCANNER_TEST_GUIDE.md
- Check QR_SCANNER_QUICK_REFERENCE.txt
- Check browser console and network tab (F12)

---

**Status**: ✅ FIXED - Ready to Test

**Updated**: December 9, 2026
