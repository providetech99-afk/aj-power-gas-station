# QR Scanner - Testing & Verification Checklist

## Pre-Testing Setup

### Browser Preparation
- [ ] Clear browser cache: Ctrl+Shift+Delete (Windows) or Cmd+Shift+Delete (Mac)
- [ ] Close all tabs except one
- [ ] Reload page: Ctrl+F5 (Windows) or Cmd+Shift+R (Mac)
- [ ] Open browser console: F12
- [ ] Go to Console tab

### Environment Setup
- [ ] Good room lighting (desk lamp helps)
- [ ] Camera working and not blocked
- [ ] At least one loyalty card exists in database
- [ ] Loyalty card status is "active"
- [ ] Camera permission granted to website

---

## Test 1: Library Loading

### Objective
Verify that required libraries are loaded

### Steps
1. Open browser console (F12)
2. Type: `typeof Instascan !== 'undefined'`
3. Press Enter

### Expected Result
- **Should show**: `true` (Instascan loaded) or `false` (using jsQR fallback)
- **Both are OK** - at least one library required

### Pass/Fail
- [ ] Pass - Library loaded
- [ ] Fail - No libraries available

---

## Test 2: Camera Permission

### Objective
Verify browser can access camera

### Steps
1. Click "Start Scanner" button
2. Browser should prompt for camera permission
3. Click "Allow"

### Expected Result
- Camera preview shows
- Video feed visible
- Green camera indicator appears
- Status shows "Camera Active"

### Pass/Fail
- [ ] Pass - Camera working
- [ ] Fail - Camera blocked or not available

---

## Test 3: QR Code Detection

### Objective
Verify QR scanner can detect QR codes

### Steps
1. With scanner running, point camera at QR code
2. Hold steady for 2-3 seconds
3. Let autofocus adjust
4. Watch for detection

### Expected Result
- Toast message: "Card scanned successfully!"
- Camera stops automatically
- No error messages in console

### Pass/Fail
- [ ] Pass - QR detected
- [ ] Fail - QR not detected

**If Fail**: Check:
- QR code quality (not faded)
- Lighting (too dark?)
- Distance (15-30cm optimal)
- Autofocus adjusting (wait 2-3s)

---

## Test 4: Customer Data Display

### Objective
Verify customer information displays after scan

### Steps
1. After successful QR detection
2. Wait for API response
3. Check right panel

### Expected Result
- Customer name displays
- Available points show
- Card number visible
- Contact information shown

### Pass/Fail
- [ ] Pass - Data displays correctly
- [ ] Fail - Data blank or error message

**If Fail**: Check:
- Browser console for errors (F12)
- API response (Network tab in F12)
- Database has customer record
- Card is marked as active

---

## Test 5: Manual Input (Fallback)

### Objective
Verify manual entry works if scanning fails

### Steps
1. If scanner fails, use text input field
2. Type or paste card number
3. Example: `LC-2024-00001`
4. Press Enter

### Expected Result
- Same customer data displays
- Works without camera
- No errors in console

### Pass/Fail
- [ ] Pass - Manual entry works
- [ ] Fail - Entry doesn't process

---

## Test 6: Transaction Amount Entry

### Objective
Verify transaction amount input works

### Steps
1. After customer data displays
2. Click transaction amount field
3. Enter amount: `1000`
4. Select transaction type
5. Click "Apply Points"

### Expected Result
- Amount accepted
- Points calculated correctly
- Success message shown
- Transaction recorded

### Expected Points
- 1000 PHP → 10 points (1 point per 100 PHP)

### Pass/Fail
- [ ] Pass - Points applied correctly
- [ ] Fail - Error or points wrong

---

## Test 7: Multiple Browsers

### Objective
Verify scanner works across browsers

### Steps for Each Browser:
1. Open browser
2. Go to scanner page
3. Grant camera permission
4. Scan QR code
5. Verify customer data shows

### Browsers to Test:
- [ ] Chrome (best support)
- [ ] Firefox
- [ ] Safari
- [ ] Edge

### Pass/Fail
- [ ] Pass - Works in all browsers
- [ ] Partial Pass - Works in some browsers
- [ ] Fail - Doesn't work

**Note**: Safari may be slower (uses jsQR fallback only)

---

## Test 8: Different Lighting Conditions

### Objective
Verify scanner works in various lighting

### Scenarios:
1. **Bright Room** (desk lamp on)
   - [ ] Pass - Detects quickly
   
2. **Normal Lighting** (ambient office light)
   - [ ] Pass - Detects in reasonable time
   
3. **Dim Lighting** (reduced light)
   - [ ] Pass - Still detects
   - [ ] Partial - Takes longer
   
4. **Poor Lighting** (very dim)
   - [ ] Pass - Detects with patience
   - [ ] Fail - Can't detect

### Recommendation
- Use desk lamp for best results
- Avoid harsh shadows
- Avoid direct glare on code

---

## Test 9: Different QR Code Positions

### Objective
Verify scanner handles various angles

### Test Positions:
1. **Center Frame** (QR centered)
   - [ ] Pass - Detects immediately
   
2. **Off-Center** (QR to side)
   - [ ] Pass - Detects
   - [ ] Partial - Takes longer
   
3. **Angled** (45-degree angle)
   - [ ] Pass - Detects
   - [ ] Partial - Takes longer
   
4. **Extreme Angle** (nearly sideways)
   - [ ] Fail/Pass - Expected to fail

### Recommendation
- Keep QR code roughly centered for best results
- Slight angles OK
- Extreme angles may fail

---

## Test 10: Distance Variations

### Objective
Verify scanner works at different distances

### Test Distances:
1. **Too Close** (<10cm)
   - [ ] Fail - Expected
   
2. **Optimal** (15-30cm)
   - [ ] Pass - Fastest detection
   
3. **Far** (30-50cm)
   - [ ] Pass - Still detects
   - [ ] Partial - Takes longer
   
4. **Very Far** (>50cm)
   - [ ] Fail - Expected

### Recommendation
- Optimal: 15-30cm from code
- Farthest: ~50cm possible
- Closest: ~10cm minimum

---

## Test 11: QR Code Damage Tolerance

### Objective
Verify scanner handles slightly damaged codes

### Test Codes:
1. **Perfect Code** (pristine)
   - [ ] Pass - Instant detection
   
2. **Slightly Faded** (10% faded)
   - [ ] Pass - Still detects
   
3. **More Faded** (30% faded)
   - [ ] Pass/Partial - May take longer
   
4. **Heavily Damaged** (50%+ faded)
   - [ ] Fail - Expected

### Recommendation
- Works with slightly damaged codes
- Completely faded codes won't work
- Good contrast (B&W) essential

---

## Test 12: Duplicate Detection

### Objective
Verify same QR code not processed twice

### Steps
1. Scan QR code successfully
2. Close scanner modal
3. Open scanner again
4. Scan SAME QR code immediately
5. Should not process twice

### Expected Result
- First scan processes successfully
- Second scan processes fresh
- No duplicate processing error

### Pass/Fail
- [ ] Pass - No duplicates
- [ ] Fail - Processes multiple times

---

## Test 13: Inactive Card Handling

### Objective
Verify scanner rejects inactive cards

### Steps
1. Mark a card as "inactive" in database
2. Scan that card's QR code
3. Watch for error message

### Expected Result
- Error: "Card is inactive"
- Customer data NOT displayed
- Clear error message shown

### Pass/Fail
- [ ] Pass - Correctly rejects
- [ ] Fail - Shows inactive card

---

## Test 14: Expired Card Handling

### Objective
Verify scanner rejects expired cards

### Steps
1. Set card expiry to past date
2. Scan that card's QR code
3. Watch for error message

### Expected Result
- Error: "Card has expired"
- Customer data NOT displayed
- Clear error message shown

### Pass/Fail
- [ ] Pass - Correctly rejects
- [ ] Fail - Shows expired card

---

## Test 15: Error Recovery

### Objective
Verify scanner recovers from errors

### Steps
1. Scan invalid QR code (or wrong code)
2. See error message
3. Click "Start Scanner" again
4. Scan valid code

### Expected Result
- Error shown clearly
- Scanner restarts
- Valid code processes normally

### Pass/Fail
- [ ] Pass - Error recovers cleanly
- [ ] Fail - Stuck in error state

---

## Test 16: Console Errors Check

### Objective
Verify no JavaScript errors in console

### Steps
1. After all tests
2. Open browser console (F12)
3. Look for red error messages
4. Note any warnings

### Expected Result
- No red error messages
- May have blue info messages
- No "undefined" references

### Pass/Fail
- [ ] Pass - No errors
- [ ] Partial - Warnings only
- [ ] Fail - Red errors present

---

## Final Verification Checklist

### Overall Functionality
- [ ] Camera starts on button click
- [ ] QR code detected and processed
- [ ] Customer information displays
- [ ] Transaction amount entered
- [ ] Points applied correctly
- [ ] Success messages show
- [ ] Error messages clear

### Performance
- [ ] Detection time: <2 seconds (or close)
- [ ] No lag when clicking buttons
- [ ] API responses quick
- [ ] No freezing or hanging

### Cross-Platform
- [ ] Works in Chrome ✓
- [ ] Works in Firefox ✓
- [ ] Works in Safari ✓
- [ ] Works in Edge ✓
- [ ] Works on Mobile ✓

### Browser Console
- [ ] No critical errors
- [ ] No undefined variables
- [ ] Libraries loaded
- [ ] API calls successful

---

## Summary Results

### Total Tests: 16
- **Passed**: ___ / 16
- **Partial**: ___ / 16
- **Failed**: ___ / 16

### Overall Status
- [ ] ✅ Ready for Production (13+ Pass)
- [ ] ⚠️ Needs Work (10-12 Pass)
- [ ] ❌ Not Ready (<10 Pass)

### Notes & Issues Found
```
(Space for documenting issues)


```

---

## Sign-Off

**Tested By**: _________________________
**Date**: _________________________
**Browser Used**: _________________________
**Device**: _________________________

**Overall Assessment**:
- [ ] ✅ Ready for Production
- [ ] ⚠️ Needs Fixes
- [ ] ❌ Major Issues

**Recommendation**:
_________________________________________________________________
_________________________________________________________________

---

## Support Contacts

If tests fail, check:
1. **QR_SCANNER_TROUBLESHOOTING.md** - Detailed debugging
2. **QR_SCANNER_USER_GUIDE.md** - Usage instructions
3. **Browser Console (F12)** - Error messages
4. **Database** - Verify cards exist and are active

---

**Testing Complete!** 🎉

If all tests passed, scanner is ready for production use.

If issues found, refer to troubleshooting guide for fixes.
