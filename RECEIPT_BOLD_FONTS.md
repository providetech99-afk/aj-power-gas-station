# Receipt Bold Fonts Update

## Changes Made

All text in the receipt is now displayed in bold font for better readability and visibility when printed.

### CSS Updates (`api/receipt.php`)

1. **Body** - Added `font-weight: bold;` to base font
2. **Header P** - Added `font-weight: bold;` 
3. **Row** - Added `font-weight: bold;` to all transaction rows
4. **Table TH** - Added `font-weight: bold;` to table headers
5. **Table TD** - Added `font-weight: bold;` to table data cells
6. **Footer P** - Added `font-weight: bold;` to footer text

## Receipt Elements Made Bold

✅ Business Name
✅ Business Address
✅ Business Contact
✅ Receipt Number
✅ Transaction Number
✅ Date & Time
✅ Cashier Name
✅ Customer Name
✅ Item Names
✅ Pump Numbers
✅ Quantities
✅ Prices
✅ All Labels (Subtotal, Discount, Tax, Total, etc.)
✅ Payment Information
✅ Change Amount
✅ Points Earned
✅ Footer Text

## Visual Result

### Before:
```
Regular text with varying weights
some text lighter, some text darker
mixed readability
```

### After:
```
ALL TEXT IN BOLD WEIGHT
Consistent bold throughout receipt
Better visibility when printed
```

## Benefits

- ✅ Better print quality
- ✅ Easier to read on receipts
- ✅ Professional appearance
- ✅ Consistent font weight throughout
- ✅ Improved visibility in poor lighting
- ✅ Better for older/smaller printers

## Technical Implementation

Applied `font-weight: bold;` to:
- Base `<body>` element (applies to all)
- Specific element classes for consistency
- Table headers and cells
- All text containers

## Files Modified

- `/api/receipt.php` - CSS styling section (lines 60-170)

## Verification

Print a receipt and verify:
- ✅ All text appears bold
- ✅ Headers are prominent
- ✅ Item details are clear
- ✅ Totals are visible
- ✅ Footer text is readable
