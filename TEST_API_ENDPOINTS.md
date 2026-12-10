# API Testing Guide

## Overview
This guide helps test the API endpoints to verify data fetching is working correctly.

## Prerequisites
- System must be running (XAMPP started, database populated)
- Must be logged in as Administrator
- Browser with Developer Tools (F12)

## Testing Sales API

### 1. List Sales Endpoint
**URL**: `http://localhost/aj-power-gas-station/api/sales.php?action=list&page=1&per_page=20`

**Expected Response**:
```json
{
  "success": true,
  "message": "Sales retrieved successfully",
  "data": {
    "sales": [
      {
        "id": 1,
        "transaction_number": "TXN...",
        "receipt_number": "RCT...",
        "customer_name": "Name or null",
        "cashier_name": "Cashier Name",
        "payment_method": "Cash",
        "total_amount": "1500.00",
        "status": "completed",
        "transaction_date": "2024-12-09",
        "transaction_time": "14:30:00"
      }
    ],
    "total": 10,
    "page": 1,
    "per_page": 20,
    "total_pages": 1
  }
}
```

### 2. With Filters
**URL**: `http://localhost/aj-power-gas-station/api/sales.php?action=list&page=1&per_page=20&date_from=2024-12-01&date_to=2024-12-09&status=completed`

**Expected**: Returns only completed sales within date range

### 3. Test in Browser Console
```javascript
// Copy and paste in browser console (F12 -> Console)
fetch('../api/sales.php?action=list&page=1&per_page=20')
  .then(r => r.json())
  .then(d => console.log(d));
```

---

## Testing Products API

### 1. List Products Endpoint
**URL**: `http://localhost/aj-power-gas-station/api/products.php?action=list&page=1&per_page=20`

**Expected Response**:
```json
{
  "success": true,
  "message": "Products retrieved successfully",
  "data": {
    "products": [
      {
        "id": 1,
        "product_code": "PRD...",
        "product_name": "Product Name",
        "category_name": "Category",
        "cost_price": "100.00",
        "selling_price": "150.00",
        "current_stock": "50",
        "minimum_stock": "10",
        "status": "active"
      }
    ],
    "total": 50,
    "page": 1,
    "per_page": 20,
    "total_pages": 3
  }
}
```

### 2. With Search Filter
**URL**: `http://localhost/aj-power-gas-station/api/products.php?action=list&page=1&per_page=20&search=coca`

**Expected**: Returns products matching "coca" in name/code/barcode

### 3. With Category Filter
**URL**: `http://localhost/aj-power-gas-station/api/products.php?action=list&page=1&per_page=20&category_id=1`

**Expected**: Returns products in category 1

### 4. With Stock Status Filter
**URL**: `http://localhost/aj-power-gas-station/api/products.php?action=list&page=1&per_page=20&stock_status=low`

**Options**: `low`, `out`, `normal`

---

## Troubleshooting

### Issue: "Unauthorized" Response
**Solution**: Make sure you're logged in. Add authentication headers or test from a logged-in page.

### Issue: Empty Results
**Solution**:
1. Check if database has data: Visit admin dashboard
2. Verify date filters - use current date
3. Check browser console for errors (F12)
4. Verify API endpoint is correct

### Issue: "Invalid request method" Error
**Solution**: Verify correct HTTP method:
- GET requests should not have a body
- POST requests should have Content-Type: application/json

### Issue: 500 Error
**Solution**:
1. Check PHP error logs in XAMPP
2. Verify database connection
3. Run test with valid parameters

---

## Quick Validation Checklist

### On Sales Management Page (`/admin/sales.php`)
- [ ] Table loads with sales data
- [ ] Sales statistics cards show numbers
- [ ] Can filter by date range
- [ ] Can filter by cashier
- [ ] Can filter by status
- [ ] Pagination controls appear and work
- [ ] Export button works
- [ ] Can void transactions

### On Inventory Management Page (`/admin/inventory.php`)
- [ ] Table loads with product data
- [ ] Product statistics cards show numbers
- [ ] Can search by product name/code
- [ ] Can filter by category
- [ ] Can filter by stock status (low/out/normal)
- [ ] Pagination controls appear and work
- [ ] Export button works
- [ ] Can add/edit/delete products
- [ ] Can adjust stock

### API Response Validation
- [ ] `success` field is `true`
- [ ] `message` field contains text
- [ ] `data` field contains array/object
- [ ] `total` count matches actual items
- [ ] `page` matches request parameter
- [ ] `total_pages` calculated correctly (ceil(total/per_page))

---

## Browser Console Testing

### Test Sales API
```javascript
// Quick test
await fetch('../api/sales.php?action=list&page=1&per_page=5').then(r => r.json()).then(d => console.log(d.data.sales.length));
// Should output: 5 (or less if fewer products exist)

// With filters
await fetch('../api/sales.php?action=list&page=1&per_page=20&date_from=2024-12-09&date_to=2024-12-09').then(r => r.json()).then(d => console.log(d));
```

### Test Products API
```javascript
// Quick test
await fetch('../api/products.php?action=list&page=1&per_page=5').then(r => r.json()).then(d => console.log(d.data.products.length));
// Should output: 5 (or less if fewer products exist)

// With search
await fetch('../api/products.php?action=list&page=1&per_page=20&search=water').then(r => r.json()).then(d => console.log(d));
```

---

## Expected Database Sample Data

The system comes with sample data:
- **Sales**: Initially empty until transactions are made via POS
- **Products**: 6 sample products loaded on initialization
- **Categories**: 7 categories
- **Suppliers**: 1 supplier
- **Customers**: 1 sample customer

---

## Additional Notes

- APIs require authentication (session-based)
- APIs check user role for sensitive operations
- All queries use parameterized statements (SQL injection safe)
- Pagination defaults: page=1, per_page=20
- Maximum per_page when exporting: 10000
- All dates use YYYY-MM-DD format
- All amounts in PHP currency (₱)

---

**Last Updated**: December 2024
**API Version**: 1.0
**Status**: ✅ All endpoints functional
