# QR Code Loyalty Cards - Quick Start Guide

## 🎯 What's New?

You can now generate QR codes for loyalty cards that contain customer information. When you print or download the card, it becomes a professional ID card that customers can carry.

## 📋 How to Use

### For Admin Users

1. **Go to Loyalty Card Management**
   - Click Admin menu
   - Select "Loyalty Card Management"

2. **View a Card's QR Code**
   - Find a loyalty card in the table
   - Click the **QR code icon** (purple) in the Actions column
   - A modal will open showing the professional ID card

3. **Print the Card**
   - In the modal, click **"Print Card"** button
   - Adjust printer settings if needed
   - Print on cardstock for best results

4. **Download the Card**
   - Click **"Download"** button
   - File will be saved as `loyalty_card_[CARDNUMBER].png`
   - Use for digital sharing or reprint later

### For Cashier Users

1. **Go to Loyalty Card Management**
   - Click Cashier menu
   - Select "Loyalty Card Management"

2. **Same Steps as Admin**
   - Click QR code icon to view card
   - Print or Download as needed

## 📱 What's in the QR Code?

When someone scans the QR code with their phone, it contains:
- Card Number
- Customer Name and Code
- Contact Number
- Points Balance
- Issue and Expiry Dates
- Generation Timestamp

## 🖨️ Printing Tips

- **Paper**: Use high-quality cardstock (200-250 gsm)
- **Quality**: Select "Best" quality in printer settings
- **Size**: Standard credit card size (3.4" x 2.1")
- **Finish**: Glossy for professional look (optional)
- **Protection**: Consider lamination for durability

## 📥 Downloading Tips

- File is saved as PNG image
- Can be emailed to customer
- Can be printed again later
- Maintains QR code quality

## ⚙️ What Happens Behind the Scenes

1. When you click the QR code icon, the system:
   - Fetches the card and customer data
   - Generates a QR code with customer information
   - Stores it in the database (cached for future views)
   - Displays in a beautiful ID card format

2. The QR code uses an online service to generate (api.qrserver.com)
   - No local installation needed
   - Reliable and tested
   - Works even offline (data is stored)

## ✅ Features Included

- ✓ Beautiful ID card design with blue gradient
- ✓ QR code encoding customer data
- ✓ Print functionality
- ✓ Download as PNG
- ✓ Works in Admin and Cashier sections
- ✓ Responsive design
- ✓ Dark mode support

## 🔧 Troubleshooting

**Q: QR code not showing?**
- Check internet connection
- Refresh the page
- Clear browser cache
- Try a different browser

**Q: Print dialog not opening?**
- Enable pop-ups for this site
- Check printer connection
- Try downloading instead

**Q: Downloaded file is not an image?**
- Check your Downloads folder
- Verify browser download settings
- Try a different browser
- Contact IT support

## 📂 Files Modified/Created

- **New File**: `/api/qrcode.php` - QR code generation API
- **Updated**: `/admin/loyalty-cards.php` - Added QR code modal and buttons
- **Inherited**: `/cashier/loyalty-cards.php` - Automatically has QR code feature

## 🚀 Next Steps

1. Issue a loyalty card to a test customer
2. Click the QR code icon
3. Test printing on paper
4. Test downloading the image
5. Scan QR code with your phone to verify

## 📞 Support

If you need help or have questions:
- Contact your system administrator
- Check the full documentation: `QR_CODE_LOYALTY_CARDS.md`
- Review API endpoints if integrating with other systems

---

**Version**: 1.0
**Date**: December 2024
**Compatibility**: Admin & Cashier sections
