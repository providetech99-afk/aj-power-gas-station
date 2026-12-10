# QR Code Generation for Loyalty Cards

## Overview
This feature adds QR code generation and ID card creation for loyalty cards in both Admin and Cashier sections. When a loyalty card is issued, customers receive a professional ID card with a QR code containing their card and customer information.

## Features

### 1. QR Code Generation
- Automatically generates QR codes when viewing a loyalty card
- QR code encodes customer information:
  - Card Number
  - Customer Code
  - Customer Name
  - Contact Number
  - Issue Date
  - Expiry Date
  - Available Points
  - Timestamp

### 2. ID Card Display
- Beautiful, professional loyalty card design with:
  - Gradient blue background (AJ Power branding)
  - Customer name and code
  - QR code (centered and prominently displayed)
  - Card number
  - Contact information
  - Issue and expiry dates
  - Responsive design

### 3. Print Functionality
- Print the loyalty card directly to paper
- Optimized for standard credit card size (3.4" x 2.1")
- Professional formatting with proper spacing and typography

### 4. Download Functionality
- Download the loyalty card as a PNG image
- Canvas-based image generation
- Can be used for digital sharing or reprinting later

## Technical Implementation

### New Files Created

#### `api/qrcode.php`
Main API endpoint for QR code operations:

**Actions:**
- `generate_loyalty_card_qr` (POST)
  - Generates and stores QR code for a loyalty card
  - Parameters: `card_id`
  - Returns: QR code data URL

- `get_qr_data` (GET)
  - Retrieves QR code and card information
  - Parameters: `card_id`
  - Returns: Complete card and customer data with QR code

**Usage:**
```javascript
// Get QR code and card data
fetch(`../api/qrcode.php?action=get_qr_data&card_id=${cardId}`)
  .then(r => r.json())
  .then(result => {
    // Result contains card data and QR code
  });

// Generate QR code
fetch('../api/qrcode.php?action=generate_loyalty_card_qr', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ card_id: cardId })
});
```

### Modified Files

#### `admin/loyalty-cards.php`
- Added QR code button to card actions
- Added `viewQRCode()` function to load and display QR code
- Added `displayIDCard()` function to populate card details
- Added `printIDCard()` function for printing cards
- Added `downloadIDCard()` function to export as PNG
- New modal: `qrCodeModal` for displaying the ID card

#### `cashier/loyalty-cards.php`
- Automatically inherits all QR code functionality from admin page
- No additional changes needed as it includes the admin file

## Database Changes

### Existing Column Used
The `loyalty_cards` table already has a `qr_code` column:
```sql
qr_code TEXT  -- Stores the QR code data URL
```

The QR code is automatically generated and stored when first accessed, then retrieved for subsequent views.

## User Interface

### For Admin Users
1. Navigate to Admin > Loyalty Card Management
2. In the cards list, click the QR code icon (purple) next to each card
3. View the professional ID card with QR code
4. Options:
   - Print Card: Opens print dialog
   - Download: Saves as PNG image
   - Close: Returns to list

### For Cashier Users
1. Navigate to Cashier > Loyalty Card Management
2. Same functionality as Admin (inherited)
3. Can print and download cards for customer distribution

## QR Code Content Format

The QR code encodes a JSON object with customer information:

```json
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
```

## QR Code Generation Method

Currently using **QR Server API** (https://api.qrserver.com) for QR code generation:
- Reliable and tested
- No local dependencies
- Works offline for display (data URL is stored)
- Generates 300x300px images

### Upgrading to Local QR Code Library

To use a local library instead (optional):

1. Install phpqrcode:
```bash
composer require davidscragg/phpqrcode
```

2. Update `api/qrcode.php`:
```php
require_once __DIR__ . '/../vendor/autoload.php';
use Phpqrcode\Qrcode;

function generateSimpleQRCode($data) {
    $qrcodeFile = __DIR__ . '/../temp/qr_' . md5($data) . '.png';
    
    if (!is_dir(dirname($qrcodeFile))) {
        mkdir(dirname($qrcodeFile), 0755, true);
    }
    
    Qrcode::png($data, $qrcodeFile, 'L', 4, 1);
    return 'data:image/png;base64,' . base64_encode(file_get_contents($qrcodeFile));
}
```

## Workflow

### Issue Card Flow
1. Admin clicks "Issue Card"
2. Selects customer
3. Card is created in database
4. QR code is generated on first view

### View Card Flow
1. Admin/Cashier clicks QR icon on card
2. System fetches card data from database
3. QR code is generated if not already stored
4. ID card modal displays with all information
5. User can print or download

## Features by User Role

### Admin
- Full access to all loyalty cards
- Can view, print, and download any card
- Can update card status
- Can search and filter cards

### Cashier
- Same functionality as Admin
- Inherits all features from admin page
- Can print cards for customer distribution

## Printing Best Practices

### For Physical Cards
1. Use high-quality cardstock (200-250 gsm)
2. Set printer to "Best" quality
3. Use glossy or matte finish for professional look
4. Print size: 3.4" x 2.1" (standard credit card size)
5. Consider lamination for durability

### Browser Print Settings
- Disable headers/footers
- Set margins to minimal
- Scale to 100%
- Landscape orientation works best

## Troubleshooting

### QR Code Not Displaying
1. Check internet connection (API is used)
2. Verify card ID is correct
3. Check browser console for errors
4. Clear browser cache

### Print Not Working
1. Ensure pop-ups are allowed
2. Check printer is connected
3. Try different browser if needed
4. Download image as alternative

### Download Not Working
1. Check browser download settings
2. Verify sufficient disk space
3. Try different browser
4. Check for browser extensions blocking downloads

## Security Considerations

1. QR code contains customer information - treat as confidential
2. Only accessible to authenticated users
3. Card data is not exposed in URLs
4. QR code generation is server-side for security
5. Consider encryption for high-security environments

## Future Enhancements

1. Batch QR code generation for multiple cards
2. Email card to customer (with optional encryption)
3. SMS QR code link to customer
4. QR code validation/scanning
5. Card customization options (colors, logos)
6. QR code history/audit log
7. Integration with loyalty point system

## API Endpoints Reference

### Generate QR Code
**POST** `/api/qrcode.php?action=generate_loyalty_card_qr`

Request:
```json
{
  "card_id": 1
}
```

Response:
```json
{
  "success": true,
  "message": "QR code generated successfully",
  "data": {
    "card_id": 1,
    "qr_code": "https://api.qrserver.com/v1/create-qr-code/...",
    "card_number": "LC-2024-00001",
    "customer_name": "John Doe",
    ...
  }
}
```

### Get QR Data
**GET** `/api/qrcode.php?action=get_qr_data&card_id=1`

Response:
```json
{
  "success": true,
  "data": {
    "card_id": 1,
    "card_number": "LC-2024-00001",
    "customer_name": "John Doe",
    "customer_code": "CUST-001",
    "contact_number": "+63-987-654-3210",
    "available_points": 1500.00,
    "total_purchases": 5000.00,
    "issue_date": "2024-01-15",
    "expiry_date": "2025-01-15",
    "status": "active",
    "qr_code": "https://api.qrserver.com/v1/create-qr-code/..."
  }
}
```

## Testing the Feature

### Manual Testing Steps
1. Navigate to Admin > Loyalty Card Management
2. Issue a test loyalty card to a customer
3. Click the QR code icon on the new card
4. Verify the ID card modal displays correctly
5. Test Print functionality
6. Test Download functionality
7. Scan QR code with mobile device to verify content
8. Test in Cashier section as well

### Expected Behavior
- QR code should display centered in white area
- All customer details should be visible
- Print dialog should open on print button click
- Download should save PNG file with card number in filename
- Mobile scan should display customer JSON data
