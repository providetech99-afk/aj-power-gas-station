# PDO Prepared Statements - LIMIT Clause Reference

## Quick Fix Guide

If you see tabs not loading data or pagination not working, check the LIMIT clause.

### ❌ WRONG (What breaks pagination)
```php
$stmt = $pdo->prepare("SELECT * FROM table LIMIT ? OFFSET ?");
$stmt->execute([$perPage, $offset]);  // Wrong parameter order too!
```

### ✅ CORRECT (What actually works)
```php
$stmt = $pdo->prepare("SELECT * FROM table LIMIT ?, ?");
$stmt->execute([$offset, $perPage]);  // offset FIRST, perPage SECOND
```

## The Three Rules

1. **Syntax**: Use `LIMIT ?, ?` (comma-separated placeholders)
   - NOT `LIMIT ? OFFSET ?` (this doesn't work with bound parameters)

2. **Parameter Order**: `[offset, perPage]`
   - First `?` = OFFSET (how many rows to skip)
   - Second `?` = LIMIT (how many rows to return)

3. **Calculation**: 
   ```php
   $offset = ($page - 1) * $perPage;
   ```

## Real Example

### Pagination Setup
```php
$page = $_GET['page'] ?? 1;
$perPage = $_GET['per_page'] ?? 20;
$offset = ($page - 1) * $perPage;

// For page=1, perPage=20: offset = 0
// For page=2, perPage=20: offset = 20
// For page=3, perPage=20: offset = 40
```

### Complete Function Template
```php
function getPaginatedData($page = 1, $perPage = 20) {
    global $pdo;
    
    $offset = ($page - 1) * $perPage;
    
    // Count total records
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM my_table");
    $countStmt->execute();
    $total = $countStmt->fetchColumn();
    
    // Fetch paginated records
    $params = [$offset, $perPage];
    $stmt = $pdo->prepare("
        SELECT * FROM my_table
        ORDER BY id DESC
        LIMIT ?, ?
    ");
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    
    return [
        'records' => $records,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => ceil($total / $perPage)
    ];
}
```

## With WHERE Conditions

### Template with Filters
```php
function getFilteredData($status = null, $page = 1, $perPage = 20) {
    global $pdo;
    
    $offset = ($page - 1) * $perPage;
    
    // Build WHERE clause
    $where = ["1=1"];
    $params = [];
    
    if ($status) {
        $where[] = "status = ?";
        $params[] = $status;
    }
    
    $whereClause = implode(' AND ', $where);
    
    // Count total
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM my_table WHERE {$whereClause}");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();
    
    // Fetch paginated records
    $params[] = $offset;      // Add offset
    $params[] = $perPage;     // Add limit
    
    $stmt = $pdo->prepare("
        SELECT * FROM my_table
        WHERE {$whereClause}
        ORDER BY id DESC
        LIMIT ?, ?              // Note: Comma-separated
    ");
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    
    return [
        'records' => $records,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => ceil($total / $perPage)
    ];
}
```

## Common Mistakes & Fixes

### Mistake 1: Using OFFSET Keyword
```php
// ❌ WRONG
$stmt->prepare("SELECT * FROM table LIMIT ? OFFSET ?");

// ✅ CORRECT
$stmt->prepare("SELECT * FROM table LIMIT ?, ?");
```

### Mistake 2: Wrong Parameter Order
```php
// ❌ WRONG - perPage first
$stmt->execute([$perPage, $offset]);

// ✅ CORRECT - offset first
$stmt->execute([$offset, $perPage]);
```

### Mistake 3: Not Building Params Array Correctly
```php
// ❌ WRONG - Adding limit params in wrong place
$countParams = $params;
$countParams[] = $perPage;    // Wrong position
$countParams[] = $offset;     // Wrong position
$stmt->prepare("... LIMIT ? OFFSET ?");

// ✅ CORRECT
$countParams = $params;        // All WHERE conditions first
$countParams[] = $offset;      // OFFSET value
$countParams[] = $perPage;     // LIMIT value
$stmt->prepare("... LIMIT ?, ?");
```

## Why This Happens

PDO prepares statements by:
1. Sending query template to database
2. Sending parameter values separately
3. Database executes with values bound

The LIMIT clause has special rules in MySQL:
- `LIMIT offset, count` - comma-separated form
- `LIMIT count OFFSET offset` - keyword form

**PDO Only Supports**: `LIMIT ?, ?` (comma-separated form)

**PDO Does NOT Support**: `LIMIT ? OFFSET ?` (keyword form with bound parameters)

This is a PDO limitation, not MySQL's fault.

## Debugging Checklist

If your pagination isn't working:

1. ✅ Check LIMIT syntax
   ```php
   // Should be: LIMIT ?, ?
   // NOT: LIMIT ? OFFSET ?
   ```

2. ✅ Check parameter order
   ```php
   // Should be: execute([$offset, $perPage])
   // NOT: execute([$perPage, $offset])
   ```

3. ✅ Check WHERE clause params
   ```php
   // All WHERE params should come BEFORE offset/perPage
   $params[] = "where_value_1";
   $params[] = "where_value_2";
   $params[] = $offset;      // Then offset
   $params[] = $perPage;     // Then perPage
   ```

4. ✅ Check offset calculation
   ```php
   // For page=1: offset should be 0
   // For page=2: offset should be perPage
   $offset = ($page - 1) * $perPage;
   ```

5. ✅ Verify COUNT query params
   ```php
   // COUNT query should use same WHERE params
   // WITHOUT the offset/perPage values
   $countStmt->execute($params_without_pagination);
   ```

## Testing

### Test Query Directly
```bash
# Get first 10 records (page 1, 20 per page)
curl "http://localhost/app/api/endpoint.php?page=1&per_page=20"

# Expected response has items 0-9

# Get second 10 records (page 2, 20 per page)
curl "http://localhost/app/api/endpoint.php?page=2&per_page=20"

# Expected response has items 20-39
```

### Check JSON Response
```json
{
  "success": true,
  "data": {
    "records": [...],     // Should have 20 items
    "total": 150,         // Total records
    "page": 1,
    "per_page": 20,
    "total_pages": 8      // 150 ÷ 20 = 7.5 → 8 pages
  }
}
```

## Reference: Affected Files in AJ Power

All these files were fixed in December 2024:

1. `/api/vouchers.php` - `listVouchers()`, `getRedemptions()`
2. `/api/customers.php` - `listCustomers()`, `getPurchaseHistory()`, `getPointsHistory()`
3. `/api/loyalty.php` - `listLoyaltyCards()`
4. `/api/products.php` - `getMovements()`

Pattern: Always use `LIMIT ?, ?` with `[$offset, $perPage]`

---

**Remember**: When in doubt, use `LIMIT ?, ?` with `[$offset, $perPage]`. This is the only form that works reliably with PDO prepared statements.
