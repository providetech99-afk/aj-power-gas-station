# Inventory Value Calculation - Fixed to Exclude Inactive Fuel Types

## What Changed

The inventory summary statistics (shown at the top of the Fuel Inventory page) now **exclude inactive fuel types** from all calculations.

---

## The Problem

**Before:** When a fuel type was deactivated (marked as inactive), its stock and price were still included in:
- Total Fuel Types count
- Total Inventory quantity
- Total Inventory Value
- Low Stock Count

This was misleading because inactive fuel types are no longer in use.

---

## The Solution

**After:** Summary statistics now **ALWAYS** only include ACTIVE fuel types, regardless of filters:

### Summary Cards Show Only Active Fuel Types:
- **Total Fuel Types:** Count of active fuel types only
- **Total Inventory:** Sum of active fuel types' stock only
- **Low Stock Alert:** Count of active fuel types with low stock only
- **Inventory Value:** Sum of (active fuel type stock × price) only

### Individual Fuel Type Display Still Works:
- When filtering by "All Status" → shows all fuel types
- When filtering by "Active" → shows active fuel types
- When filtering by "Inactive" → shows inactive fuel types
- When filtering by "Low Stock" → shows low stock items

---

## Examples

### Scenario 1: Initial State (All Active)
```
Fuel Types in Database:
- Diesel (active, 10000L @ ₱48)
- Gasoline 91 (active, 5000L @ ₱56)
- Gasoline 95 (active, 3000L @ ₱62)

Summary Stats:
✓ Total Fuel Types: 3
✓ Total Inventory: 18,000L
✓ Total Inventory Value: ₱480,000 + ₱280,000 + ₱186,000 = ₱946,000
✓ Low Stock Alert: 0
```

### Scenario 2: One Fuel Type Deactivated
```
After Deactivating "Gasoline 95":

Fuel Types in Database:
- Diesel (active, 10000L @ ₱48)
- Gasoline 91 (active, 5000L @ ₱56)
- Gasoline 95 (INACTIVE, 3000L @ ₱62)

Summary Stats:
✓ Total Fuel Types: 2 (excludes inactive)
✓ Total Inventory: 15,000L (excludes inactive)
✓ Total Inventory Value: ₱480,000 + ₱280,000 = ₱760,000 (excludes inactive)
✓ Low Stock Alert: 0

Grid Display:
- When filtering "All Status": Shows all 3 fuel types
- When filtering "Active": Shows 2 fuel types (Diesel, Gasoline 91)
- When filtering "Inactive": Shows 1 fuel type (Gasoline 95)
```

### Scenario 3: Filtering Active Shows Same Stats
```
When viewing only Active fuel types:

Grid Shows: Diesel, Gasoline 91 (2 items)

Summary Stats (unchanged):
✓ Total Fuel Types: 2
✓ Total Inventory: 15,000L
✓ Total Inventory Value: ₱760,000
✓ Low Stock Alert: 0

(Summary is NOT affected by filters - always shows active only)
```

---

## Technical Implementation

### Database Query Change:

**Before:**
```php
// Summary based on filtered results
foreach ($fuels as $fuel) {
    $totalQuantity += $fuel['current_stock'];
    $totalValue += ($fuel['current_stock'] * $fuel['current_price']);
    // etc...
}
```

**After:**
```php
// Summary query that ALWAYS excludes inactive
SELECT 
    COUNT(*) as total_fuel_types,
    SUM(current_stock) as total_quantity,
    SUM(current_stock * current_price) as total_inventory_value,
    SUM(CASE WHEN current_stock <= minimum_stock THEN 1 ELSE 0 END) as low_stock_count
FROM fuel_types
WHERE status = 'active'
```

### Key Points:

1. **Filter is ignored for summary:** Summary calculation has its own WHERE clause (`WHERE status = 'active'`)
2. **Display filter is respected:** Grid display still respects the filter (All/Active/Inactive/Low Stock)
3. **Accurate reporting:** Summary now reflects only active inventory

---

## User Impact

### What Users See Now:

#### Top Summary Cards (always show active fuel types):
```
┌─────────────────────┐
│ Total Fuel Types: 2 │
│ Total Inventory: 15,000L │
│ Low Stock Alert: 0 │
│ Inventory Value: ₱760,000 │
└─────────────────────┘
```

#### Filter Options (shows selected category):
```
Status Filter: [All Status ▼]
- All Status → shows all fuel types
- Active → shows only active
- Inactive → shows only inactive
- Low Stock → shows low stock active items
```

#### Grid Display (respects filter):
When "All Status" selected:
- Diesel (Active)
- Gasoline 91 (Active)
- Gasoline 95 (Inactive) ← marked with gray badge

---

## SQL Query Details

### New Summary Query:
```sql
SELECT 
    COUNT(*) as total_fuel_types,
    COALESCE(SUM(current_stock), 0) as total_quantity,
    COALESCE(SUM(current_stock * current_price), 0) as total_inventory_value,
    COALESCE(SUM(CASE WHEN current_stock <= minimum_stock THEN 1 ELSE 0 END), 0) as low_stock_count
FROM fuel_types
WHERE status = 'active'
```

### Benefits of This Approach:
- ✓ Single efficient query instead of PHP loop
- ✓ Database handles aggregation (better performance)
- ✓ Always accurate regardless of data size
- ✓ Automatic NULL handling with COALESCE

---

## Verification Checklist

- [ ] Add a new active fuel type with stock value
- [ ] Verify it appears in summary statistics
- [ ] Deactivate that fuel type (delete it)
- [ ] Verify it disappears from summary statistics
- [ ] Verify it still appears in grid with "Inactive" badge
- [ ] Verify "Total Inventory Value" decreased
- [ ] Verify "Total Fuel Types" count decreased
- [ ] Verify "Total Inventory" quantity decreased
- [ ] Switch filter to "Inactive" - should see deactivated fuel type
- [ ] Switch filter to "Active" - should NOT see deactivated fuel type
- [ ] Switch filter to "All Status" - should see all fuel types including deactivated

---

## Real-World Examples

### Example 1: Fuel Type Replacement
```
Situation: Need to replace "Gasoline 95" with "Gasoline 97"

Before (Old System):
1. Delete Gasoline 95
2. Summary incorrectly still included it temporarily

After (New System):
1. Click Delete on Gasoline 95
2. It becomes inactive
3. Summary immediately excludes it
4. Can still view historical data for Gasoline 95
```

### Example 2: Seasonal Product
```
Situation: Winter diesel blend only available in cold months

Before:
- Summary would include it even when inactive/out of season

After:
- Deactivate in off-season
- Summary excludes it automatically
- Reactivate when back in season
- Summary includes it again
```

### Example 3: Product Discontinued
```
Situation: Stop selling a fuel type permanently

Before:
- Would have to delete and lose historical data

After:
- Deactivate fuel type
- Summary excludes it
- Historical transactions preserved
- Can still view sales reports for discontinued fuel
```

---

## Impact on Other Features

| Feature | Impact |
|---------|--------|
| Sales | Inactive fuel types won't appear in POS |
| Deliveries | Inactive fuel types won't appear in forms |
| Reports | Historical data still included |
| Dashboard | Summary shows only active |
| Inventory | Accurate value shown |
| Analytics | Historical data available |

---

## Files Modified

1. **api/fuel.php**
   - `listInventory()` function updated
   - Summary calculation now uses SQL query instead of PHP loop
   - Always excludes inactive fuel types

---

## Performance Notes

### Before:
- PHP loop through filtered results
- Variable accumulation
- O(n) where n = filtered fuel types

### After:
- Single SQL aggregation query
- Database handles calculation
- More efficient for large datasets
- Consistent performance regardless of data

---

## Backward Compatibility

- ✓ API response format unchanged
- ✓ No breaking changes
- ✓ Existing code continues to work
- ✓ Only calculation logic changed

---

## Testing Commands

To verify the fix works:

1. **Add Active Fuel Type:**
   - Value should appear in Inventory Value

2. **Deactivate It:**
   - Value should disappear from Inventory Value

3. **SQL Verification:**
   ```sql
   SELECT status, SUM(current_stock * current_price) as value
   FROM fuel_types
   GROUP BY status;
   ```
   Active total should match "Inventory Value" on page

---

## Summary

✅ Inactive fuel types excluded from summary statistics
✅ Grid display still respects filters
✅ Historical data preserved
✅ More accurate reporting
✅ Better performance
✅ No breaking changes

The inventory value calculation is now accurate and reflects only active fuel types!

