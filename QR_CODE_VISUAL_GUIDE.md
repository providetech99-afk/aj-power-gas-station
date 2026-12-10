# QR Code Loyalty Cards - Visual Guide

## ID Card Design

```
┌────────────────────────────────────┐
│                                    │
│         AJ POWER                   │
│        GAS STATION                 │
│                                    │
│  ┌──────────────────────────────┐  │
│  │                              │  │
│  │    ██████  ██  ██           │  │
│  │    ██  ██  ██  ██           │  │
│  │    ██████  ██  ██           │  │
│  │    ██  ██  ██  ██           │  │
│  │    ██████  ██  ███          │  │
│  │                              │  │
│  │        [QR CODE]             │  │
│  │                              │  │
│  └──────────────────────────────┘  │
│                                    │
│        John Doe                    │
│      (CUST-001)                    │
│                                    │
│  Card Number: LC-2024-00001        │
│  Contact: +63-987-654-3210         │
│                                    │
│  Issue Date: Jan 15, 2024          │
│  Expiry Date: Jan 15, 2025         │
│                                    │
└────────────────────────────────────┘

Color: Blue Gradient (#2563eb to #1e40af)
Size: 320px × 500px (ready for printing)
Text: White with professional spacing
```

## User Interface - Admin Section

```
Loyalty Card Management
├── Issue Card Button
├── Statistics
│   ├── Active Cards: 45
│   ├── Total Cards: 100
│   ├── Blocked Cards: 5
│   └── Expired Cards: 50
├── Search & Filter Section
└── Cards Table
    ├── Card Number | Customer | Contact | Points | Issue Date | Expiry | Status | Actions
    ├── LC-2024-001 | John Doe | 09123456 | 1,500  | Jan 15,24  | Jan24  | Active | [QR][Edit]
    └── [More cards...]
```

## Workflow Diagram

### Issuing a Card

```
Customer Registration
         ↓
    ✓ Issue Card
         ↓
   Card Created
   (card_number, card_number)
         ↓
  Admin/Cashier View QR
         ↓
  QR Code Generated
  (Stored in DB)
         ↓
   ID Card Modal
   (Display to User)
         ↓
  Print or Download
  Customer Has ID Card ✓
```

### QR Code Generation Process

```
User clicks QR icon
         ↓
        viewQRCode(cardId)
         ↓
     API Request
   get_qr_data?card_id=X
         ↓
  Fetch Card from DB
         ↓
  QR Exists? 
  ├─ YES → Return cached
  └─ NO → Generate new
         ↓
  Create QR Code Data URL
  (api.qrserver.com)
         ↓
  Store in Database
  (loyalty_cards.qr_code)
         ↓
   Return JSON with:
   - Card data
   - Customer info
   - QR code URL
         ↓
   Display in Modal
         ↓
  User can:
  ├─ View
  ├─ Print
  └─ Download
```

## QR Code Content Structure

```
QR Code Encodes JSON:

{
  "card_number": "LC-2024-00001",
  "customer_code": "CUST-001",
  "customer_name": "John Doe",
  "contact_number": "+63-987-654-3210",
  "issue_date": "2024-01-15",
  "expiry_date": "2025-01-15",
  "available_points": 1500.00,
  "timestamp": "2024-12-09 14:30:00"
}

Scannable with:
- Mobile phone camera
- QR code reader apps
- Mobile wallet apps
- POS systems
```

## Modal Interface

```
╔════════════════════════════════════════════════╗
║  Loyalty Card ID Card                    [X]   ║
╠════════════════════════════════════════════════╣
║                                                ║
║              [ID Card Preview]                 ║
║           (Gradient Blue Design)               ║
║         with QR Code and Details              ║
║                                                ║
║  ┌────────────────────────────────────────┐   ║
║  │  [Print Card]  [Download]  [Close]    │   ║
║  └────────────────────────────────────────┘   ║
║                                                ║
╚════════════════════════════════════════════════╝
```

## Print Output

```
┌─────────────────────────────────────┐
│                                     │
│        AJ POWER GAS STATION         │
│                                     │
│    ┌─────────────────────────────┐  │
│    │                             │  │
│    │   [QR Code 300x300px]       │  │
│    │                             │  │
│    └─────────────────────────────┘  │
│                                     │
│         John Doe                    │
│       (CUST-001)                    │
│                                     │
│  Card#: LC-2024-00001               │
│  Contact: +63-987-654-3210          │
│                                     │
│  Valid: Jan 15, 2024 - Jan 15, 25  │
│                                     │
└─────────────────────────────────────┘

Physical Card Size: 3.4" × 2.1" (Credit Card)
Recommended Paper: 200-250 gsm Cardstock
Finish: Glossy or Matte
Lamination: Optional for durability
```

## File Structure

```
aj-power-gas-station/
│
├── api/
│   ├── loyalty.php          (Existing - Loyalty operations)
│   ├── customers.php        (Existing - Customer data)
│   └── qrcode.php           ✨ NEW - QR Code generation
│
├── admin/
│   └── loyalty-cards.php    📝 UPDATED - Added QR features
│
├── cashier/
│   └── loyalty-cards.php    (Inherits admin functionality)
│
├── config/
│   └── database.php         (Unchanged - Uses existing columns)
│
├── database/
│   └── database.sql         (No schema changes)
│
└── Documentation/
    ├── QR_CODE_LOYALTY_CARDS.md           (Technical)
    ├── QR_CODE_QUICK_START.md             (User Guide)
    ├── QR_CODE_IMPLEMENTATION_SUMMARY.md  (Summary)
    └── QR_CODE_VISUAL_GUIDE.md            (This file)
```

## Browser View - Responsive

### Desktop View (Wide Screen)
```
┌─────────────────────────────────────────┐
│  Loyalty Cards                   [Issue] │
├─────────────────────────────────────────┤
│  [Search] [Filter] [Search] [Export]    │
├─────────────────────────────────────────┤
│ Card No | Customer | Contact | Points   │
├─────────────────────────────────────────┤
│ LC-001  | John Doe | 09123456| 1500 pts │  [QR][Edit]
│ LC-002  | Jane Doe | 09234567| 2000 pts │  [QR][Edit]
└─────────────────────────────────────────┘
```

### Mobile View (Narrow Screen)
```
┌──────────────────┐
│ Loyalty Cards    │
│   [Issue Card]   │
├──────────────────┤
│ [Search]  [×]    │
├──────────────────┤
│ LC-001           │
│ John Doe         │
│ 1500 pts         │
│ [QR] [Edit]      │
├──────────────────┤
│ LC-002           │
│ Jane Doe         │
│ 2000 pts         │
│ [QR] [Edit]      │
└──────────────────┘
```

## Action Buttons in Table

```
Each card row has two action buttons:

[QR Icon] - Opens ID Card Modal
  ├─ View card details
  ├─ Print to paper
  └─ Download as PNG

[Edit Icon] - Update Card Status
  ├─ Set to Active
  ├─ Set to Inactive
  ├─ Set to Blocked
  └─ Set to Expired
```

## QR Code Scanning Experience

### Customer Scans with Mobile Phone

```
Customer Opens Camera App
         ↓
Points at QR Code
         ↓
Phone Recognizes QR
         ↓
Display JSON Data:
{
  "card_number": "LC-2024-00001",
  "customer_name": "John Doe",
  "points": 1500,
  "valid_until": "2025-01-15"
}
         ↓
Customer Can:
├─ Save to contacts
├─ Share with POS
└─ Use for loyalty
```

## Color Scheme

### ID Card
```
Primary: Blue Gradient
├─ Start: #2563eb (Bright Blue)
└─ End: #1e40af (Dark Blue)

Text: White (#ffffff)
├─ Primary: Opacity 100%
├─ Secondary: Opacity 75%
└─ Tertiary: Opacity 50%

QR Container: White Background
├─ Background: #ffffff
├─ Padding: 12px
└─ Border Radius: 8px
```

### UI Elements
```
Icons: 
├─ QR Icon: Purple (#9333ea)
├─ Edit Icon: Blue (#2563eb)
├─ Print Icon: Blue (#2563eb)
└─ Download Icon: Blue (#2563eb)

Badges:
├─ Active: Green (#22c55e)
├─ Blocked: Red (#ef4444)
└─ Expired: Yellow (#eab308)
```

## Data Flow Visualization

```
┌─────────────────┐
│  User Interface │
│  Loyalty Cards  │
└────────┬────────┘
         │ Click QR Icon
         ↓
┌──────────────────────────┐
│   viewQRCode(cardId)     │
│   Function in JavaScript │
└────────┬─────────────────┘
         │ AJAX Call
         ↓
┌──────────────────────────────┐
│  api/qrcode.php              │
│  ?action=get_qr_data         │
│  &card_id=1                  │
└────────┬─────────────────────┘
         │ Query Database
         ↓
┌──────────────────────────┐
│  Fetch Card Data         │
│  Fetch Customer Data     │
│  Check/Generate QR Code  │
└────────┬─────────────────┘
         │ Return JSON
         ↓
┌──────────────────────────┐
│  displayIDCard(data)     │
│  Populate Modal          │
│  Show QR Code            │
└────────┬─────────────────┘
         │ Display Modal
         ↓
    User Actions:
    ├─ Print
    ├─ Download
    └─ Close
```

## Implementation Timeline

```
Phase 1: API Creation ✓
├─ Create qrcode.php
├─ Implement get_qr_data
└─ Implement generate_loyalty_card_qr

Phase 2: UI Enhancement ✓
├─ Add QR button to table
├─ Create modal layout
├─ Add print function
└─ Add download function

Phase 3: Documentation ✓
├─ Technical guide
├─ Quick start guide
├─ Visual guide
└─ Implementation summary

Phase 4: Testing ✓
├─ PHP syntax check
├─ API testing
├─ UI testing
└─ Feature verification

Phase 5: Deployment ✓
├─ File uploads
├─ Database verification
├─ User testing
└─ Documentation delivery
```

## Success Indicators

✓ QR Code generates on demand
✓ Code contains customer information  
✓ ID Card displays professionally
✓ Print functionality works
✓ Download creates image file
✓ Both Admin and Cashier can use
✓ Dark mode compatible
✓ Mobile responsive
✓ No breaking changes
✓ Error handling implemented

---

**Visual Guide Version**: 1.0
**Last Updated**: December 2024
**Format**: Markdown with ASCII diagrams
