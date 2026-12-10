# AJ Power Gas Station Management System - Installation Guide

## System Requirements

### Server Requirements
- **PHP**: 8.0 or higher
- **MySQL**: 5.7 or higher (or MariaDB 10.2+)
- **Web Server**: Apache 2.4+ or Nginx
- **PHP Extensions**:
  - PDO
  - PDO_MySQL
  - mbstring
  - openssl
  - json
  - fileinfo

### Local Development (XAMPP)
- XAMPP 8.0 or higher
- Minimum 2GB RAM
- 500MB free disk space

## Installation Steps

### Step 1: Download and Extract Files

1. Download the project files
2. Extract to your web server directory:
   - **XAMPP**: `C:\xampp\htdocs\aj-power-gas-station\`
   - **Linux/Mac**: `/var/www/html/aj-power-gas-station/`

### Step 2: Database Setup

1. **Start Apache and MySQL** in XAMPP Control Panel

2. **Open phpMyAdmin**:
   - Navigate to: `http://localhost/phpmyadmin`

3. **Create Database**:
   - Click "New" in the left sidebar
   - Database name: `aj_power_gas_station`
   - Collation: `utf8mb4_general_ci`
   - Click "Create"

4. **Import Database**:
   - Select the `aj_power_gas_station` database
   - Click "Import" tab
   - Click "Choose File"
   - Select: `database/database.sql`
   - Click "Go" at the bottom
   - Wait for success message

### Step 3: Configure Database Connection

1. Open `config/database.php`
2. Verify/update database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Empty for XAMPP default
   define('DB_NAME', 'aj_power_gas_station');
   ```

### Step 4: Set Permissions (Linux/Mac only)

```bash
chmod -R 755 /var/www/html/aj-power-gas-station
chmod -R 777 /var/www/html/aj-power-gas-station/uploads
```

### Step 5: Access the Application

1. Open your web browser
2. Navigate to: `http://localhost/aj-power-gas-station`
3. You'll be redirected to the login page

## Default Login Credentials

### Administrator Account
- **Username**: `admin`
- **Password**: `admin123`
- **Access**: Full system access

### Cashier Account
- **Username**: `cashier`
- **Password**: `cashier123`
- **Access**: POS, Sales, Customers, Loyalty

**⚠️ IMPORTANT**: Change these passwords immediately after first login!

## Post-Installation Configuration

### 1. Update Business Information

1. Login as Administrator
2. Navigate to: **Settings** → **General Settings**
3. Update:
   - Business Name
   - Business Address
   - Contact Information
   - Email

### 2. Configure POS Settings

1. Go to: **Settings** → **POS Settings**
2. Configure:
   - Tax Rate (if applicable)
   - Receipt Printer Width
   - Transaction Number Format
   - Receipt Footer Text

### 3. Configure Loyalty Program

1. Go to: **Settings** → **Loyalty Program Settings**
2. Set:
   - Points per amount spent (e.g., ₱100 = 1 point)
   - Minimum redemption points
   - Card expiry settings

### 4. Add Product Categories

1. Navigate to: **Inventory Management**
2. Add categories before adding products
3. Default categories are pre-loaded

### 5. Add Products

1. Go to: **Inventory Management**
2. Click "Add Product"
3. Fill in product details:
   - Product Name
   - Barcode (optional)
   - Category
   - Prices (Cost & Selling)
   - Initial Stock
   - Minimum Stock Alert Level

### 6. Update Fuel Prices

The system comes with default fuel types:
- Unleaded 91
- Unleaded 95
- Unleaded 97
- Diesel

Update prices in the database directly or through fuel management.

## Troubleshooting

### Database Connection Error

**Problem**: "Database connection failed"

**Solutions**:
1. Verify MySQL is running in XAMPP
2. Check database credentials in `config/database.php`
3. Ensure database `aj_power_gas_station` exists
4. Check if database user has proper permissions

### Page Not Found (404)

**Problem**: Can't access any pages

**Solutions**:
1. Verify files are in correct directory
2. Check Apache is running
3. Verify URL: `http://localhost/aj-power-gas-station`
4. Clear browser cache

### Session Issues

**Problem**: Getting logged out immediately

**Solutions**:
1. Check PHP session configuration
2. Verify `session_start()` is working
3. Check folder permissions (Linux/Mac)
4. Clear browser cookies

### Receipt Not Printing

**Problem**: Receipt window opens but doesn't print

**Solutions**:
1. Check browser print settings
2. Verify thermal printer is configured
3. Test with regular printer first
4. Check receipt width setting matches your printer

## Security Recommendations

### Production Deployment

1. **Change Database Password**:
   ```php
   define('DB_PASS', 'your-strong-password');
   ```

2. **Disable Error Display** in `config/app.php`:
   ```php
   error_reporting(0);
   ini_set('display_errors', 0);
   ```

3. **Enable HTTPS**:
   - Obtain SSL certificate
   - Configure web server for HTTPS
   - Update APP_URL to use https://

4. **Change Default Passwords**:
   - Admin password
   - Cashier password
   - Database password

5. **Regular Backups**:
   - Backup database daily
   - Backup uploaded files
   - Store backups securely off-site

6. **Update PHP and MySQL**:
   - Keep server software updated
   - Apply security patches

## File Structure

```
aj-power-gas-station/
├── admin/              # Administrator modules
│   ├── dashboard.php
│   ├── pos.php
│   ├── inventory.php
│   ├── customers.php
│   ├── loyalty-cards.php
│   ├── redemptions.php
│   ├── sales.php
│   ├── sales-tracker.php
│   ├── users.php
│   ├── activity-logs.php
│   └── settings.php
├── cashier/            # Cashier modules
│   ├── dashboard.php
│   ├── pos.php
│   ├── customers.php
│   └── ...
├── auth/               # Authentication
│   ├── login.php
│   ├── authenticate.php
│   └── logout.php
├── api/                # API endpoints
│   ├── sales.php
│   ├── products.php
│   ├── customers.php
│   ├── loyalty.php
│   ├── receipt.php
│   └── settings.php
├── config/             # Configuration
│   ├── database.php
│   └── app.php
├── includes/           # Reusable components
│   ├── header.php
│   ├── footer.php
│   ├── sidebar.php
│   ├── topbar.php
│   └── auth-check.php
├── assets/             # Static assets
│   ├── css/
│   ├── js/
│   └── images/
├── database/           # Database files
│   └── database.sql
├── uploads/            # Uploaded files
│   └── products/
└── index.php           # Entry point
```

## Support

For technical support or questions:
- Check the README.md file
- Review the documentation
- Contact: AJ Power Gas Station IT Department

## License

Proprietary - AJ Power Gas Station Management System
All rights reserved.
