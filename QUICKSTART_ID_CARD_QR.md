# Quick Start: ID Card Download & Print with QR Code

## For Admin Users

### How to Print a Loyalty Card with QR Code

1. Navigate to **Admin → Loyalty Card Management**
2. Find the customer's loyalty card in the table
3. Click the **QR Code icon** (purple icon in Actions column)
4. Modal opens showing the ID card preview
5. Click **"Print Card"** button
6. Print dialog opens (should show card with QR code)
7. Click **Print** to send to printer
8. Adjust print settings if needed:
   - Page size: A4 or Letter
   - Scale: 100% or fit to page
   - Enable "Background images and colors"

**Result**: Printed card with working QR code

---

### How to Download a Loyalty Card as PNG

1. Navigate to **Admin → Loyalty Card Management**
2. Find the customer's loyalty card in the table
3. Click the **QR Code icon** (purple icon in Actions column)
4. Modal opens showing the ID card preview
5. Click **"Download"** button
6. PNG file automatically downloads
7. File saved as: `loyalty_card_[card_number].png`

**Result**: Digital PNG image with QR code

---

### What You'll See

The card includes:
```
┌────────────────────────────────┐
│      AJ POWER GAS STATION      │
│                                │
│    ████████████████████        │
│    ████  QR CODE  ████         │  ← Scannable QR code
│    ████████████████████        │
│                                │
│    John Doe Customer           │
│    CUS-00123                   │
│                                │
│  Card Number  │  Contact      │
│  LC-2024-001  │  09123456789  │
│                                │
│  Issue Date   │  Expiry Date  │
│  Jan 1, 2024  │  Dec 31, 2025 │
└────────────────────────────────┘
```

---

## For Cashier Users

The same functionality is available:

1. Navigate to **Cashier → Loyalty Card Management**
2. Click QR Code icon on any card
3. Use Print or Download (same as admin)

---

## Common Use Cases

### Case 1: Issue Physical Cards
1. Print cards for new customers
2. QR code is scannable with any reader
3. Scan during checkout to identify customer

### Case 2: Send Digital Cards
1. Download card PNG
2. Email to customer
3. Customer can save/print on their device
4. QR code remains scannable

### Case 3: Backup/Records
1. Download and store card images
2. Maintains record of issued cards
3. QR code for quick reference

### Case 4: Mobile QR Scanning
1. Download card PNG to phone
2. Use QR scanner app
3. Scans from phone screen
4. Same as physical card

---

## QR Code Scanning

### Scan the QR Code
- Use any standard QR code reader app
- Points to card number: `LC-2024-00001` (example)
- Used in POS for point system

### Where QR Scanning is Used
1. **At Checkout** (POS): Scan to identify customer for loyalty points
2. **On Phone**: Share card, scan from screen
3. **On Printed Card**: Scan from physical card
4. **As Digital Archive**: Download and store

---

## Troubleshooting

### QR Code Not Visible in Print

**Problem**: QR code appears blank in print preview

**Solution**:
1. Check print settings → enable "Background images and colors"
2. Try "Save as PDF" instead of printing
3. Use different browser
4. Close and reopen the modal

### Download Button Not Working

**Problem**: Click download but nothing happens

**Solution**:
1. Check browser console for errors (F12)
2. Try different browser
3. Ensure JavaScript is enabled
4. Check if ad blocker is blocking downloads
5. Clear browser cache

### QR Code Won't Scan

**Problem**: Printed or downloaded QR code can't be scanned

**Solution**:
1. QR must be clearly visible
2. Try different scanner app
3. Adjust print quality if printed
4. Ensure good lighting when scanning
5. Try scanning from different angle

### File Download Location

**Problem**: Can't find downloaded PNG file

**Solution**:
1. Check Downloads folder in your computer
2. Check browser's download history
3. Look for file named `loyalty_card_[NUMBER].png`
4. Adjust browser download settings if needed

---

## Keyboard Shortcuts

**None available** - Use mouse/touchscreen to interact with modal buttons

---

## Tips & Tricks

✅ **Batch Printing**: 
- Download multiple cards
- Print all at once to reduce paper waste

✅ **Quality Printing**:
- Use photo printer for best results
- Use glossy or cardstock paper
- 100% scale for optimal QR readability

✅ **Mobile Distribution**:
- Download card
- Email as PNG attachment
- Customer can open and screenshot
- QR remains scannable from phone

✅ **Digital Archiving**:
- Download all customer cards
- Store in organized folder
- Rename files if needed
- Keep backup copy

---

## File Information

### Downloaded File Details
- **Format**: PNG (image file)
- **Size**: ~50-100 KB
- **Dimensions**: 320×500 pixels (high quality, 2x resolution)
- **Filename**: `loyalty_card_[CARD_NUMBER].png`
- **Example**: `loyalty_card_LC-2024-00001.png`

### Image Properties
- Quality: High (2x scale rendering)
- Gradient: Blue gradient background
- QR Code: 160×160 pixels (scannable)
- Text: White on gradient
- Format: 32-bit PNG with transparency

---

## Supported Browsers

✅ Google Chrome (90+)
✅ Microsoft Edge (90+)
✅ Mozilla Firefox (88+)
✅ Apple Safari (15+)
✅ Mobile Chrome/Firefox
✅ Mobile Safari (iOS)

---

## Security Notes

- QR code contains only card number (public information)
- No customer personal data encoded in QR
- Safe to print and share
- Each QR code is unique per card

---

## Support

If you encounter issues:

1. **Check the logs**
   - Open browser developer tools (F12)
   - Look for error messages in Console tab
   - Screenshot error messages

2. **Clear browser cache**
   - Ctrl+Shift+Delete (Windows)
   - Cmd+Shift+Delete (Mac)
   - Select all options and clear

3. **Try different browser**
   - Some older browsers may not support all features
   - Modern browsers work best

4. **Contact IT Support**
   - Provide error message
   - Mention browser/OS
   - Describe steps taken

---

## Related Features

- **Loyalty Card Management**: Create and manage cards
- **QR Code Scanning**: Scan at checkout for points
- **POS Integration**: Use scanned cards in sales
- **Points System**: Earn points from purchases
- **Customer Records**: View all customer cards

---

## Keyboard Controls

| Key | Action |
|-----|--------|
| Tab | Navigate through buttons |
| Enter | Activate focused button |
| Escape | Close modal |
| F12 | Open developer tools (debugging) |

---

## Mobile Usage

**On Mobile/Tablet**:
1. Tap QR code icon
2. Modal opens (may adjust size)
3. Tap "Print Card" to open print dialog
4. Tap "Download" to save image
5. Downloaded file in Downloads folder
6. Can share/email from device

---

This feature is now production-ready! 🎉
