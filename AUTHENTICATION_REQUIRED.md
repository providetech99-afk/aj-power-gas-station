# ⚠️ AUTHENTICATION REQUIRED - Admin Pages Need Login

## Quick Fix

**The admin pages are not loading data because you are NOT logged in.**

This is NOT a bug - it's a security feature. All admin pages require authentication.

---

## How to Fix

### Step 1: Go to Login Page
```
http://localhost/aj-power-gas-station/
```

### Step 2: Look for a Login Form
You should see:
- Username field
- Password field  
- Login button

### Step 3: Enter Credentials
Default test credentials (if set up):
- **Username**: `admin`
- **Password**: `password` or check your documentation

**If you don't know the credentials**, see section below: "Create New User"

### Step 4: Click Login
After successful login, you'll be redirected to the admin dashboard.

### Step 5: Access Admin Pages
Now you can access:
- http://localhost/aj-power-gas-station/admin/customers.php
- http://localhost/aj-power-gas-station/admin/vouchers.php
- http://localhost/aj-power-gas-station/admin/loyalty-cards.php
- http://localhost/aj-power-gas-station/admin/users.php
- etc.

**Data should now load correctly.**

---

## If Login Page Doesn't Appear

### Scenario 1: Blank Page
- Clear browser cache (Ctrl+Shift+Delete)
- Full reload (Ctrl+Shift+F5)
- Try again

### Scenario 2: Error Message
- Check the error message
- Verify credentials are correct
- Try another browser

### Scenario 3: Can't Access Root URL
- Check if Apache/XAMPP is running
- Verify URL is correct
- Check if port 80 is accessible

---

## Create New User if Needed

If you don't have login credentials, create one:

### Method 1: Via phpMyAdmin

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Select database: `aj_power_gas_station`
3. Click table: `users`
4. Click "Insert" button
5. Fill in fields:
   - username: `admin`
   - full_name: `Administrator`
   - email: `admin@test.com`
   - password: `MD5('password123')` ← Click "MD5" in password field
   - role_id: `1` (for admin)
   - status: `active`
6. Click "Go" to save

### Method 2: Via SQL Query

Run this in phpMyAdmin SQL tab:

```sql
INSERT INTO users (username, full_name, email, password, role_id, status, created_at)
VALUES (
    'admin',
    'Administrator', 
    'admin@ajpower.com',
    MD5('password123'),
    1,
    'active',
    NOW()
);
```

Then login with:
- **Username**: `admin`
- **Password**: `password123`

---

## Verify Login Works

After logging in:
1. You should see the admin dashboard
2. Check top-right corner for your username
3. You should NOT see login form

If you're logged in and see your username, then:
- ✅ Authentication works
- ✅ Session is active
- ✅ Now try accessing admin pages
- ✅ Data should load

---

## If Data STILL Doesn't Show After Login

If you're logged in but data isn't showing:

### Check 1: Browser Console
1. Press F12
2. Click Console tab
3. Look for red errors
4. Take screenshot if error exists

### Check 2: Network Tab
1. Press F12
2. Click Network tab
3. Click on admin page
4. Look for red entries (failed requests)
5. Click on API calls (like `api/customers.php`)
6. Check Response tab

### Check 3: Database
1. Open phpMyAdmin
2. Select `aj_power_gas_station` database
3. Check if tables have records:
   - `customers` table - should have rows
   - `vouchers` table - should have rows
   - `loyalty_cards` table - should have rows

### Check 4: Page Source
1. Right-click page → View Page Source
2. Search for `loadCustomers` or `loadVouchers`
3. If not found, JavaScript isn't loading
4. Check if `main.js` path is correct

---

## Common Issues & Fixes

| Issue | Solution |
|-------|----------|
| Blank login page | Clear cache, reload |
| Wrong password error | Verify credentials are correct |
| Can't find username field | Try different browser |
| Redirects back to login | Credentials wrong or session expired |
| Can access page but no data | Check Network tab for 401 errors |
| See error message | Check browser console (F12) |

---

## Session Timeout

Sessions expire after 30 minutes of inactivity.

If page suddenly redirects to login:
- Session expired
- Just login again

To stay logged in:
- Keep using the app (each action resets timer)
- Don't leave page idle for 30 minutes

---

## Multi-User Setup

Different users have different roles:

| Role | Access |
|------|--------|
| Administrator | All pages |
| Manager | Sales, Customers, Inventory |
| Cashier | POS, Sales only |

Create users with appropriate roles in phpMyAdmin or through admin panel.

---

## Security Notes

✅ Passwords are MD5 hashed in database  
✅ Sessions expire automatically  
✅ Admin pages require authentication  
✅ APIs require session authentication  
✅ All credentials checked on each request  

---

## Still Having Issues?

If you've logged in and data still isn't showing:

1. **Take a screenshot** of the page
2. **Open browser console** (F12)
3. **Look for errors** (red text)
4. **Check Network tab** for API responses
5. **Provide this information** when reporting issue

---

## Summary

| Task | Status |
|------|--------|
| ✅ Login page works | Yes |
| ✅ Credentials work | Create if needed |
| ✅ Session created | After successful login |
| ✅ Admin pages accessible | Only when logged in |
| ✅ Data loads | When authenticated |
| ✅ APIs return data | When authenticated |

**Once logged in, everything works as expected.**

---

**Last Updated**: December 9, 2024  
**Version**: 1.0  
**Status**: Complete
