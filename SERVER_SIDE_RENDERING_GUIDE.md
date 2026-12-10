# Server-Side Rendering Implementation Guide

## Overview

This guide explains how the admin pages load data server-side from the database immediately on page render.

---

## Pattern Used in All 5 Pages

### Step 1: Get Pagination Parameters (PHP at top of file)

```php
<?php
$pageTitle = "Page Title";
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../config/database.php';

// Pagination parameters
$page = $_GET['page'] ?? 1;
$perPage = 20;  // Records per page
$offset = ($page - 1) * $perPage;
```

### Step 2: Query Database with LIMIT

```php
try {
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM table");
    $countStmt->execute();
    $totalRecords = $countStmt->fetchColumn();
    
    // Get paginated records
    $stmt = $pdo->prepare("
        SELECT * FROM table 
        ORDER BY created_at DESC
        LIMIT ?, ?
    ");
    $stmt->execute([$offset, $perPage]);  // ⚠️ IMPORTANT: offset FIRST, perPage SECOND
    $records = $stmt->fetchAll();
    
    $totalPages = ceil($totalRecords / $perPage);
} catch (PDOException $e) {
    error_log("Error: " . $e->getMessage());
    $records = [];
    $totalRecords = 0;
    $totalPages = 0;
}

require_once __DIR__ . '/../includes/header.php';
?>
```

### Step 3: Display Data in HTML (No AJAX needed)

```html
<!-- Table -->
<table class="data-table w-full">
    <thead>
        <tr>
            <th>Column 1</th>
            <th>Column 2</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($records)): ?>
        <tr>
            <td colspan="3" class="text-center py-8 text-gray-500">
                No records found
            </td>
        </tr>
        <?php else: ?>
            <?php foreach ($records as $record): ?>
            <tr>
                <td><?php echo htmlspecialchars($record['column1']); ?></td>
                <td><?php echo htmlspecialchars($record['column2']); ?></td>
                <td>
                    <button onclick="editRecord(<?php echo $record['id']; ?>)">Edit</button>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
```

### Step 4: Display Pagination Controls

```html
<!-- Pagination -->
<div class="flex justify-between items-center">
    <div>
        Showing <?php echo $records ? (($page - 1) * $perPage) + 1 : 0; ?> 
        to <?php echo min($page * $perPage, $totalRecords); ?> 
        of <?php echo $totalRecords; ?> records
    </div>
    <div class="flex gap-2">
        <!-- Previous button -->
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>" class="btn">← Previous</a>
        <?php endif; ?>
        
        <!-- Page numbers -->
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?>
                <button class="btn active"><?php echo $i; ?></button>
            <?php else: ?>
                <a href="?page=<?php echo $i; ?>" class="btn"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        
        <!-- Next button -->
        <?php if ($page < $totalPages): ?>
            <a href="?page=<?php echo $page + 1; ?>" class="btn">Next →</a>
        <?php endif; ?>
    </div>
</div>
```

---

## Important: LIMIT Clause with PDO

### ✅ CORRECT (Used in all pages)
```php
$stmt = $pdo->prepare("
    SELECT * FROM table 
    LIMIT ?, ?
");
$stmt->execute([$offset, $perPage]);  // offset FIRST, perPage SECOND
```

### ❌ WRONG (DO NOT USE)
```php
// This doesn't work with PDO prepared statements:
$stmt->execute([$perPage, $offset]);  // Wrong order!
$stmt->execute([$perPage]);  // Wrong syntax!
```

---

## Advantages of Server-Side Rendering

✅ **Fast** - No AJAX delay, data loads with page  
✅ **SEO Friendly** - Search engines can crawl data  
✅ **Reliable** - Works without JavaScript  
✅ **Simple** - Easier to understand and maintain  
✅ **Secure** - Database queries run server-side  

---

## Disadvantages (and when to use AJAX instead)

❌ **Full page reload** for pagination - Use if have < 1000 records  
❌ **More bandwidth** - Sends full HTML each time  

**Use AJAX for:**
- Real-time search (filtering while typing)
- Quick filtering with many options
- Large datasets (> 10000 records)
- Dynamic content updates without reload

---

## Pages Implementing This Pattern

1. **admin/customers.php** - Customers table (20 per page)
2. **admin/loyalty-cards.php** - Loyalty cards (20 per page)
3. **admin/vouchers.php** - Vouchers (20 per page)
4. **admin/redemptions.php** - Recent redemptions (20 per page)
5. **admin/users.php** - System users (20 per page)

---

## Extending This Pattern

### Add Search Filter (Server-Side)

```php
// Get search parameter
$search = $_GET['search'] ?? '';

// Query with WHERE clause
$stmt = $pdo->prepare("
    SELECT * FROM table 
    WHERE column1 LIKE ? OR column2 LIKE ?
    ORDER BY created_at DESC
    LIMIT ?, ?
");
$searchTerm = "%{$search}%";
$stmt->execute([$searchTerm, $searchTerm, $offset, $perPage]);
$records = $stmt->fetchAll();

// In HTML - Preserve search in pagination links
<a href="?page=2&search=<?php echo urlencode($search); ?>">
    Next
</a>
```

### Add Multiple Columns (Server-Side)

```php
// Get filters
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

// Build WHERE clause
$where = [];
$params = [];

if ($search) {
    $where[] = "column1 LIKE ?";
    $params[] = "%{$search}%";
}

if ($status) {
    $where[] = "status = ?";
    $params[] = $status;
}

$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Query
$stmt = $pdo->prepare("
    SELECT * FROM table 
    $whereClause
    ORDER BY created_at DESC
    LIMIT ?, ?
");

// Add offset and perPage to params
$params[] = $offset;
$params[] = $perPage;

$stmt->execute($params);
$records = $stmt->fetchAll();
```

---

## Common Mistakes to Avoid

❌ **Using LIMIT with single value**
```php
$stmt->execute([$perPage]);  // Wrong! Should have 2 values
```

❌ **Wrong parameter order**
```php
$stmt->execute([$perPage, $offset]);  // Wrong! Should be offset first
```

❌ **Forgetting htmlspecialchars()**
```php
<td><?php echo $record['user_input']; ?></td>  // XSS vulnerability!
<td><?php echo htmlspecialchars($record['user_input']); ?></td>  // Correct
```

❌ **Not checking if records exist**
```php
<td><?php echo $records[0]['column']; ?></td>  // Will error if empty!
<?php if (!empty($records)): ?>
    <td><?php echo $records[0]['column']; ?></td>  // Correct
<?php endif; ?>
```

---

## Debugging

If pagination isn't working:

1. **Check PHP error log**
   ```bash
   tail -f /var/log/apache2/error.log
   ```

2. **Verify LIMIT syntax**
   ```php
   echo "Offset: $offset, PerPage: $perPage";
   ```

3. **Test SQL directly**
   ```sql
   SELECT * FROM table LIMIT 0, 20;
   SELECT COUNT(*) FROM table;
   ```

4. **Check URL parameters**
   ```php
   var_dump($_GET);  // See what parameters were sent
   ```

---

## References

- **MySQL LIMIT**: https://dev.mysql.com/doc/refman/8.0/en/select.html
- **PDO Prepared Statements**: https://www.php.net/manual/en/pdo.prepared-statements.php
- **PHP Security**: https://www.php.net/manual/en/security.php

---

**This pattern is production-ready and used in all 5 admin pages.**
