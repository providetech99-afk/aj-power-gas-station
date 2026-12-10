# QR Scanner System - Complete Flowchart

## 🔄 Overall System Flow

```
┌─────────────────────────────────────────────────────────────┐
│                    USER INTERACTIONS                         │
└────┬────────────────────────────────────────────────────────┘
     │
     ├─────────────────────────────────────────────────────────┐
     │                                                           │
     ▼                                                           ▼
  METHOD 1:                                               METHOD 2:
  MANUAL ENTRY                                            CAMERA SCAN
  (PRIMARY)                                               (OPTIONAL)
     │                                                           │
     │  User types card number:                                  │  User clicks "Start Camera"
     │  "LC-2024-00001"                                          │  Requests permission
     │        │                                                  │        │
     │  User presses ENTER                                       │  Camera loads and streams
     │        │                                                  │        │
     │        ▼                                                  ▼        
     └───────►│  'keypress' Event Triggers                      │  
               │  processQRData() function                       │
               │                                                  │
               └────────────────────────────────────────────────┬┘
                                                                 │
                                                      Instascan/jsQR detects
                                                      QR code from video stream
                                                                 │
                              ┌──────────────────────────────────┘
                              │
                              ▼
              ┌─────────────────────────────────────┐
              │  FORMAT: Prepare API Request        │
              │  ────────────────────────────────   │
              │  POST to: api/qrcode_simple.php     │
              │  Body: {                            │
              │    "action": "scan_card",           │
              │    "card_number": "LC-2024-00001"   │
              │  }                                  │
              └────────────┬────────────────────────┘
                           │
                           ▼
              ┌─────────────────────────────────────┐
              │  SEND: POST Request                 │
              │  ─────────────────────────────────  │
              │  Endpoint: qrcode_simple.php        │
              │  Method: POST                       │
              │  Content-Type: application/json     │
              └────────────┬────────────────────────┘
                           │
                    (Network Request)
                           │
                           ▼
         ┌───────────────────────────────────────┐
         │  BACKEND: qrcode_simple.php           │
         │  ───────────────────────────────────  │
         │  1. Receive POST request              │
         │  2. Extract action="scan_card"        │
         │  3. Extract card_number               │
         │  4. Query database                    │
         └────────────┬────────────────────────┘
                      │
                      ▼
         ┌───────────────────────────────────────┐
         │  DATABASE QUERIES:                    │
         │  ───────────────────────────────────  │
         │                                       │
         │  1. Check if card exists:             │
         │     SELECT COUNT(*) FROM loyalty_cards│
         │                                       │
         │  2. Get full card details:            │
         │     SELECT * FROM loyalty_cards       │
         │     JOIN customers                    │
         │     WHERE card_number = ?             │
         │                                       │
         │  3. Validate status (active)          │
         │  4. Validate expiry date              │
         └────────────┬────────────────────────┘
                      │
         ┌────────────┴────────────┐
         │                         │
         ▼                         ▼
    VALID CARD               INVALID CARD
    ────────────             ──────────────
    Returns:                 Returns:
    {                        {
      success: true,           success: false,
      data: {                  message: "Card not found"
        card_id,               or
        customer_name,         "Card status is inactive"
        available_points,      or
        ...                    "Card has expired"
      }                      }
    }                        
         │                         │
         └────────────┬────────────┘
                      │
                      ▼
         ┌───────────────────────────────────────┐
         │  API RESPONSE (JSON)                  │
         │  ───────────────────────────────────  │
         │  Sent back to browser                 │
         └────────────┬────────────────────────┘
                      │
                    (Network Response)
                      │
                      ▼
         ┌───────────────────────────────────────┐
         │  FRONTEND: Process Response           │
         │  ───────────────────────────────────  │
         │  parseJSON() result                   │
         └────────────┬────────────────────────┘
                      │
         ┌────────────┴────────────┐
         │                         │
         ▼                         ▼
    SUCCESS                   ERROR
    ───────                   ─────
    result.success            result.success
    = true                    = false
         │                         │
         ▼                         ▼
    Set currentCardData       Show error toast
    Display customer info     "❌ Error: [message]"
    Show transaction section  Restart camera
         │                    (if applicable)
         ▼                         │
    ┌─────────────────────────────┘
    │
    │   NEXT: USER APPLIES POINTS
    │
    ▼
┌─────────────────────────────────────┐
│  USER ENTERS TRANSACTION DETAILS    │
│  ──────────────────────────────────│
│  Transaction Amount: 1000           │
│  Transaction Type: Fuel & Products  │
│  Reference: (optional)              │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│  USER CLICKS "Apply Points"         │
│  ──────────────────────────────────│
│  Sends POST request:                │
│  {                                  │
│    "action": "apply_points",        │
│    "customer_id": 1,                │
│    "card_id": 5,                    │
│    "amount": 1000,                  │
│    ...                              │
│  }                                  │
└────────────┬────────────────────────┘
             │
      (Network Request)
             │
             ▼
┌─────────────────────────────────────┐
│  BACKEND: Calculate & Update        │
│  ──────────────────────────────────│
│  1. Calculate points = floor(amount)│
│  2. Points = 1000 (1 PHP = 1 point) │
│  3. START TRANSACTION               │
│  4. UPDATE customers:               │
│       available_points += 1000      │
│       total_points_earned += 1000   │
│       total_purchases += 1000       │
│  5. LOG in ledger:                  │
│       INSERT loyalty_points_ledger  │
│  6. COMMIT TRANSACTION              │
│  7. Query updated balance           │
│  8. Return success                  │
└────────────┬────────────────────────┘
             │
      (Network Response)
             │
             ▼
┌─────────────────────────────────────┐
│  FRONTEND: Display Result           │
│  ──────────────────────────────────│
│  Show success section with:         │
│  ✓ Points Earned: 1000              │
│  ✓ Transaction Amount: ₱1,000.00    │
│  ✓ New Balance: 2500                │
│  ✓ Total Earned: 5000               │
│                                     │
│  Add to Recent Transactions table   │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│  AUTO-HIDE SUCCESS (5 sec)          │
│  ──────────────────────────────────│
│  Reset form for next transaction    │
└─────────────────────────────────────┘
```

---

## 📊 Database Schema (Relevant Tables)

### loyalty_cards Table
```sql
┌────────────────────────────────────┐
│         loyalty_cards              │
├────────────────────────────────────┤
│ id (Primary Key)                   │
│ customer_id (Foreign Key)          │
│ card_number (Unique)  ◄── SCANNED │
│ status (active/inactive)           │
│ issue_date                         │
│ expiry_date  ◄── VALIDATED        │
│ created_at                         │
└────────────────────────────────────┘
```

### customers Table
```sql
┌────────────────────────────────────┐
│          customers                 │
├────────────────────────────────────┤
│ id (Primary Key)                   │
│ customer_code                      │ ◄── DISPLAYED
│ full_name                          │ ◄── DISPLAYED
│ contact_number                     │
│ available_points  ◄── UPDATED      │
│ total_points_earned ◄── UPDATED    │
│ total_purchases ◄── UPDATED        │
│ total_transactions ◄── UPDATED     │
└────────────────────────────────────┘
```

### loyalty_points_ledger Table
```sql
┌────────────────────────────────────┐
│   loyalty_points_ledger            │
├────────────────────────────────────┤
│ id (Primary Key)                   │
│ customer_id (Foreign Key)          │
│ card_id (Foreign Key)              │
│ transaction_type (earn/redeem)     │
│ points_change                      │ ◄── LOGGED
│ reason                             │
│ created_at                         │
└────────────────────────────────────┘
```

---

## 🔐 Validation Flow

```
┌──────────────────────────────────────┐
│  Scan Request Received               │
│  card_number = "LC-2024-00001"       │
└────────────┬─────────────────────────┘
             │
             ▼
     ┌───────────────────┐
     │ Check 1:          │
     │ Card exists?      │
     └───────┬───────┬───┘
             │       │
           YES      NO
             │       │
             ▼       ▼
          PASS   ❌ NOT FOUND
             │
             ▼
     ┌───────────────────┐
     │ Check 2:          │
     │ Customer exists?  │
     └───────┬───────┬───┘
             │       │
           YES      NO
             │       │
             ▼       ▼
          PASS   ❌ CUSTOMER NOT FOUND
             │
             ▼
     ┌───────────────────┐
     │ Check 3:          │
     │ Card active?      │
     │ status='active'   │
     └───────┬───────┬───┘
             │       │
           YES      NO
             │       │
             ▼       ▼
          PASS   ❌ CARD INACTIVE/DISABLED
             │
             ▼
     ┌───────────────────┐
     │ Check 4:          │
     │ Not expired?      │
     │ expiry > NOW()    │
     └───────┬───────┬───┘
             │       │
           YES      NO
             │       │
             ▼       ▼
          PASS   ❌ CARD EXPIRED
             │
             ▼
   ┌─────────────────────┐
   │ ✅ ALL CHECKS PASS  │
   │ Return card data    │
   └─────────────────────┘
```

---

## 🎯 Event Flow Diagram

### User Input → System Response

```
TIMELINE:
├─ 0 ms    └─ User types card number in input field
│
├─ 2000 ms └─ User presses ENTER key
│              │
│              ▼ 'keypress' event fires
│              │
│              ▼ Check: e.key === 'Enter'? YES
│              │
│              ▼ Call: processQRData()
│
├─ 2050 ms └─ showLoading() called
│              Loading overlay appears
│
├─ 2100 ms └─ Fetch POST request sent
│              Network request initiated
│
├─ 2150 ms └─ Backend receives request
│              PHP processes scan_card action
│
├─ 2200 ms └─ Database queries executed
│              Card lookup + customer info
│
├─ 2250 ms └─ Validations completed
│              All checks passed
│
├─ 2300 ms └─ JSON response generated
│              {success: true, data: {...}}
│
├─ 2350 ms └─ Response sent to frontend
│              Network response received
│
├─ 2400 ms └─ hideLoading() called
│              Loading overlay removed
│
├─ 2450 ms └─ displayCardInfo() called
│              Customer data displayed
│
├─ 2500 ms └─ showToast() called
│              Green success notification
│              "✅ Card scanned successfully!"
│
└─ 2600 ms └─ READY FOR NEXT ACTION
               User can enter transaction amount
```

---

## 🔄 Error Handling Flow

```
┌─────────────────────────────────────┐
│  Try Block: Process QR Data         │
└────────────┬────────────────────────┘
             │
      ┌──────┴──────┐
      │             │
      ▼             ▼
   SUCCESS       ERROR/
   ──────        EXCEPTION
      │             │
      │             ▼
      │        hideLoading()
      │             │
      │             ▼
      │        console.error()
      │             │
      │             ▼
      │        showToast(error.message, 'error')
      │             │
      │             ▼
      │        "❌ Error: [specific error]"
      │             │
      │             ▼
      │        setTimeout(() => {
      │          if (!isScanning) {
      │            startCamera()
      │          }
      │        }, 2000)
      │
      ▼
   displayCardInfo()
      │
      ▼
   showToast('✅ Success', 'success')
      │
      ▼
   Ready for transaction
```

---

## 📱 UI State Transitions

```
INITIAL STATE:
└─ No card info visible
└─ Transaction section hidden
└─ No results shown
└─ Input field empty

        ▼ User enters card number + presses ENTER

LOADING STATE:
└─ Loading overlay shown
└─ All buttons disabled
└─ Input field disabled

        ▼ API responds with success

CARD SCANNED STATE:
└─ Card info displayed (name, points, etc.)
└─ Transaction section visible
└─ User can enter amount

        ▼ User enters amount and clicks Apply

APPLYING POINTS STATE:
└─ Loading overlay shown
└─ Apply button disabled

        ▼ Points applied successfully

SUCCESS STATE:
└─ Success section visible
└─ Shows earned points, new balance
└─ Recent transaction added

        ▼ Auto-hide success (5 seconds)

RESET STATE:
└─ Success section hidden
└─ Card info still visible
└─ Can scan another card or apply more points
```

---

## 📡 API Endpoint Summary

### Single Unified Endpoint: `/api/qrcode_simple.php`

```
POST /api/qrcode_simple.php
Content-Type: application/json

REQUEST TYPES:

1. SCAN CARD
   {
     "action": "scan_card",
     "card_number": "LC-2024-00001"
   }
   
   RESPONSE (Success):
   {
     "success": true,
     "message": "Card scanned successfully",
     "data": {
       "card_id": 1,
       "customer_id": 5,
       "customer_name": "John Doe",
       "available_points": 1500,
       ...
     }
   }
   
   RESPONSE (Error):
   {
     "success": false,
     "message": "Card not found in system"
   }

2. APPLY POINTS
   {
     "action": "apply_points",
     "customer_id": 5,
     "card_id": 1,
     "amount": 1000,
     "transaction_type": "both",
     "transaction_id": "REF-12345"
   }
   
   RESPONSE (Success):
   {
     "success": true,
     "data": {
       "points_earned": 1000,
       "available_points": 2500,
       "total_earned": 5000
     }
   }

3. GET QR DATA
   {
     "action": "get_qr_data",
     "card_id": 1
   }
   
   RESPONSE:
   {
     "success": true,
     "data": {
       "qr_code": "https://api.qrserver.com/...",
       "card_number": "LC-2024-00001",
       ...
     }
   }
```

---

## ✅ Complete Feature List

After fix, these features now work:

✅ Manual QR code entry (Type + Enter)
✅ Camera QR code detection (optional)
✅ Card validation (status, expiry)
✅ Customer information display
✅ Points application
✅ Database updates
✅ Transaction logging
✅ Error handling
✅ Toast notifications
✅ Loading overlays
✅ POS integration
✅ Recent transactions table
✅ Responsive design
✅ Dark mode support

---

**Last Updated**: December 9, 2026
**Status**: Complete and Production Ready ✅
