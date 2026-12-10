# AJ Power Gas Station - Quick Start Guide

## 🚀 Get Started in 10 Minutes

### Step 1: Install (5 minutes)

1. **Start XAMPP**
   - Open XAMPP Control Panel
   - Start Apache
   - Start MySQL

2. **Copy Files**
   ```
   Extract to: C:\xampp\htdocs\aj-power-gas-station\
   ```

3. **Create Database**
   - Open: http://localhost/phpmyadmin
   - Create database: `aj_power_gas_station`
   - Import: `database/database.sql`

4. **Access System**
   - Open: http://localhost/aj-power-gas-station
   - Login: `admin` / `admin123`

✅ **Done! System is ready.**

---

## 📝 Common Tasks

### 1. Process a Sale (Cashier)

1. Click **Point of Sale** in sidebar
2. Search/select products
3. Enter customer info (optional)
4. Click product cards to add to cart
5. Adjust quantities if needed
6. Click **Checkout**
7. Enter amount received
8. Click **Complete Payment**
9. Receipt opens automatically

**Time**: ~1 minute per transaction

---

### 2. Register a Customer

1. Go to **Customers**
2. Click **Add Customer**
3. Fill in:
   - Full Name (required)
   - Contact Number (required)
   - Email (optional)
   - Address (optional)
4. Click **Save Customer**

**Time**: ~30 seconds

---

### 3. Issue Loyalty Card

1. Go to **Loyalty Card Management**
2. Click **Issue Card**
3. Select customer from dropdown
4. Click **Issue Card**
5. Card number is auto-generated

**Time**: ~15 seconds

---

### 4. Add a Product

1. Go to **Inventory Management**
2. Click **Add Product**
3. Fill in:
   - Product Name (required)
   - Barcode (optional)
   - Category
   - Cost Price (required)
   - Selling Price (required)
   - Initial Stock
   - Minimum Stock
4. Click **Save Product**

**Time**: ~1 minute

---

### 5. Redeem Loyalty Points

1. Go to **Point Redemption**
2. Search customer by card/name
3. Select reward from available options
4. Click **Process Redemption**
5. Points are deducted automatically

**Time**: ~30 seconds

---

### 6. View Sales Report

1. Go to **Sales Tracker**
2. Select date range:
   - Today
   - This Week
   - This Month
   - Custom range
3. Click **Apply Filter**
4. View charts and statistics
5. Click **Export** for CSV

**Time**: ~20 seconds

---

### 7. Adjust Stock

1. Go to **Inventory Management**
2. Find product in table
3. Click **Adjust Stock** icon (⚙️)
4. Enter new quantity
5. Add reason
6. Click **Adjust Stock**

**Time**: ~30 seconds

---

### 8. Void a Transaction (Admin only)

1. Go to **Sales Management**
2. Find transaction
3. Click **Void** icon (❌)
4. Enter reason for voiding
5. Confirm action
6. Inventory and points reversed automatically

**Time**: ~1 minute

---

### 9. Add a New User (Admin)

1. Go to **User Management**
2. Click **Add User**
3. Fill in:
   - Username (required)
   - Full Name (required)
   - Email (optional)
   - Role (Administrator/Cashier)
   - Password (required)
4. Click **Save User**

**Time**: ~1 minute

---

### 10. Change System Settings (Admin)

1. Go to **Settings**
2. Update:
   - Business information
   - POS settings
   - Loyalty program rules
   - Inventory settings
3. Click **Save Settings**
4. Page reloads with new settings

**Time**: ~2 minutes

---

## 🎯 Daily Operations Checklist

### Opening (Cashier)
- [ ] Login to system
- [ ] Check today's statistics
- [ ] Verify printer is working
- [ ] Review low stock alerts

### During Operation
- [ ] Process customer transactions
- [ ] Register new customers
- [ ] Issue loyalty cards
- [ ] Process point redemptions
- [ ] Handle voucher redemptions

### Closing (Cashier)
- [ ] Review today's sales
- [ ] Check total transactions
- [ ] Print daily report (optional)
- [ ] Logout

### Daily (Admin)
- [ ] Review sales dashboard
- [ ] Check inventory alerts
- [ ] Review activity logs
- [ ] Monitor cashier performance

### Weekly (Admin)
- [ ] Generate sales reports
- [ ] Review inventory levels
- [ ] Restock low items
- [ ] Review loyalty program usage

---

## 💡 Pro Tips

### For Cashiers
1. **Use barcode scanner** for faster checkout
2. **Ask for loyalty card** before checkout
3. **Print receipt** for every transaction
4. **Register customers** during slow periods
5. **Check stock** before promising items

### For Administrators
1. **Check dashboard daily** for insights
2. **Review activity logs** regularly
3. **Update prices** as needed
4. **Monitor low stock** proactively
5. **Backup database** weekly

### For Best Performance
1. **Close old tabs** to free memory
2. **Clear browser cache** monthly
3. **Use Chrome** for best experience
4. **Keep stock updated** daily
5. **Process voids** same day

---

## 🔧 Troubleshooting Quick Fixes

### Can't Login
✅ Check username and password
✅ Clear browser cookies
✅ Check MySQL is running

### Product Not Found in POS
✅ Check product is "Active"
✅ Check current stock > 0
✅ Refresh the page

### Receipt Not Printing
✅ Check printer is on
✅ Check browser print settings
✅ Try different browser
✅ Save as PDF first

### Slow Performance
✅ Close unused tabs
✅ Clear browser cache
✅ Restart Apache/MySQL
✅ Check database size

### Points Not Adding
✅ Check loyalty is enabled
✅ Check product earns points
✅ Check customer has loyalty card
✅ Verify earning rules in settings

---

## 📱 Keyboard Shortcuts

- `Ctrl + F` - Search on page
- `F5` - Refresh page
- `Ctrl + P` - Print receipt
- `Esc` - Close modal
- `Enter` - Submit form

---

## 🎓 Training Time Estimates

### Cashier Training
- Basic operations: **30 minutes**
- POS mastery: **2 hours**
- Advanced features: **4 hours**

### Administrator Training
- System overview: **1 hour**
- Full features: **4 hours**
- Reports & analytics: **2 hours**

---

## 📊 Sample Data Included

The system comes with:
- ✅ 2 users (admin, cashier)
- ✅ 7 product categories
- ✅ 4 fuel types with prices
- ✅ 6 sample products
- ✅ 1 sample customer with loyalty card
- ✅ Loyalty earning rule
- ✅ 4 redemption rewards
- ✅ All system settings configured

**You can start using immediately or add your own data!**

---

## 🎯 First Day Checklist

### Hour 1: Setup
- [ ] Install system
- [ ] Login as admin
- [ ] Review dashboard
- [ ] Update business info in settings

### Hour 2: Configuration
- [ ] Add product categories
- [ ] Add suppliers
- [ ] Update fuel prices
- [ ] Configure loyalty rules

### Hour 3: Data Entry
- [ ] Add 10-20 products
- [ ] Set minimum stock levels
- [ ] Add product images (optional)
- [ ] Create vouchers (optional)

### Hour 4: Testing
- [ ] Create test customer
- [ ] Issue loyalty card
- [ ] Process test sale
- [ ] Test point redemption
- [ ] Print test receipt

### Hour 5: Training
- [ ] Train cashiers on POS
- [ ] Train on customer registration
- [ ] Train on loyalty operations
- [ ] Review daily procedures

---

## 🎊 You're Ready!

After following this guide, you should be able to:
- ✅ Process sales transactions
- ✅ Manage customers
- ✅ Handle loyalty operations
- ✅ Manage inventory
- ✅ Generate reports
- ✅ Troubleshoot common issues

**Start selling and enjoy your new system! 🚀**

---

## 📞 Need Help?

1. Check **INSTALLATION.md** for setup issues
2. Check **FEATURES.md** for feature details
3. Check **README.md** for general info
4. Review code comments for technical details

---

**Happy Selling! ⛽💰**
