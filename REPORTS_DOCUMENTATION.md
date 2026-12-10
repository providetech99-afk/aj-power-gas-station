# Sales & Inventory Reports Documentation

## Overview
Two comprehensive reporting modules have been added to the AJ Power Gas Station Management System:
1. **Sales Reports** - Detailed sales analysis and performance metrics
2. **Inventory Reports** - Stock tracking and inventory valuation reports

---

## Sales Reports (`/admin/sales-reports.php`)

### Available Report Types

#### 1. Daily Summary Report
Provides day-by-day breakdown of sales with comprehensive metrics.

**Data Displayed:**
- Date
- Number of transactions
- Subtotal (before discounts & tax)
- Total discounts applied
- Tax amount
- Total sales
- Fuel sales amount
- Store sales amount

**Use Cases:**
- Track daily performance trends
- Compare sales across different days
- Identify peak sales days
- Monitor discount impact

#### 2. Top Products Report
Identifies best-selling products with profitability analysis.

**Data Displayed:**
- Product code
- Product name
- Category
- Quantity sold
- Total sales revenue
- Cost of goods sold (COGS)
- Profit amount
- Profit margin percentage

**Use Cases:**
- Identify bestsellers
- Analyze product profitability
- Determine which products drive revenue vs profit
- Make restocking decisions

#### 3. Fuel Performance Report
Analyzes fuel sales by type with detailed metrics.

**Data Displayed:**
- Fuel type (Unleaded 91, 95, 97, Diesel)
- Liters sold
- Total sales
- Cost of goods
- Profit
- Profit margin %
- Number of transactions

**Use Cases:**
- Track fuel sales trends
- Compare fuel type popularity
- Monitor fuel profitability
- Plan fuel inventory

#### 4. Category Performance Report
Groups sales by product category.

**Data Displayed:**
- Category name
- Number of items sold
- Total quantity
- Total sales
- Cost of goods
- Profit
- Profit margin %

**Use Cases:**
- Compare category performance
- Identify underperforming categories
- Plan category promotions
- Optimize shelf space

#### 5. Cashier Performance Report
Evaluates individual cashier metrics.

**Data Displayed:**
- Cashier name
- Transaction count
- Subtotal
- Discounts applied
- Total sales
- Average transaction value
- Cash sales
- Digital payment sales
- Loyalty points earned

**Use Cases:**
- Performance management
- Identify top performers
- Spot training opportunities
- Monitor cash handling
- Track payment method trends

#### 6. Payment Methods Report
Analyzes sales by payment method.

**Data Displayed:**
- Payment method (Cash, GCash, Maya, Cards)
- Transaction count
- Total amount
- Average amount
- Minimum amount
- Maximum amount

**Use Cases:**
- Understand payment preferences
- Plan payment infrastructure
- Monitor digital adoption
- Track cash flow

#### 7. Hourly Sales Report
Shows sales distribution throughout the day.

**Data Displayed:**
- Hour (time slot format)
- Number of transactions
- Total sales
- Average transaction value

**Use Cases:**
- Identify peak hours
- Plan staffing
- Determine slow periods
- Optimize operations

### Features

**Date Range Filtering**
- From Date: Select start date
- To Date: Select end date
- Quick shortcuts: Today, This Week, This Month

**Export & Print**
- Export to CSV format for Excel/Google Sheets
- Print-friendly layout
- Maintains formatting in PDF

**Summary Statistics**
- Total Sales
- Subtotal (before discounts)
- Total Discounts
- Fuel Sales %
- Store Sales %
- Average Transaction

---

## Inventory Reports (`/admin/inventory-reports.php`)

### Available Report Types

#### 1. Stock Status Report
Current inventory levels and valuation snapshot.

**Data Displayed:**
- Product code
- Product name
- Category
- Current stock quantity
- Minimum stock level
- Maximum stock level
- Unit of measurement
- Cost price per unit
- Total inventory value
- Stock status (Out of Stock, Low Stock, Overstocked, Normal)
- Supplier name

**Use Cases:**
- Get snapshot of current inventory
- Identify stock status at a glance
- Check inventory valuation
- Plan reordering

**Stock Status Indicators:**
- 🔴 Out of Stock: 0 units
- 🟠 Low Stock: Below minimum threshold
- 🟡 Overstocked: At or above maximum
- 🟢 Normal: Between minimum and maximum

#### 2. Stock Movements Report
Complete history of all inventory transactions.

**Data Displayed:**
- Date and time
- Product code
- Product name
- Movement type (Stock In, Stock Out, Adjustment, Damaged, Expired, Returned, Transfer, Sale)
- Previous quantity
- Movement quantity
- New quantity
- Reason
- User who processed

**Use Cases:**
- Audit inventory changes
- Track product movement history
- Investigate discrepancies
- Analyze stock turnover

#### 3. Category Summary Report
Inventory overview by product category.

**Data Displayed:**
- Category name
- Total products in category
- Total stock quantity
- Total inventory value (cost)
- Number of low stock items
- Number of out of stock items
- Minimum cost price
- Maximum cost price

**Use Cases:**
- Compare category performance
- Identify categories needing attention
- Plan category restocking
- Allocate inventory budget

#### 4. Supplier Performance Report
Shows supplier-wise inventory distribution.

**Data Displayed:**
- Supplier code
- Supplier name
- Contact person
- Contact number
- Total products supplied
- Total stock supplied (quantity)
- Inventory value from supplier
- Total stock received (in period)
- Number of movements

**Use Cases:**
- Evaluate supplier performance
- Assess inventory dependency
- Plan supplier relationships
- Track supply patterns

#### 5. Low Stock Alert Report
Identifies products needing reorder.

**Data Displayed:**
- Product code
- Product name
- Category
- Current stock (highlighted in red)
- Minimum stock threshold
- Shortage quantity (highlighted in orange)
- Unit of measurement
- Supplier name
- Supplier contact number
- Reorder value (shortage × cost price)

**Use Cases:**
- Quick reorder planning
- Priority purchasing
- Contact supplier directly
- Prevent stock-outs

**Sorted by:**
- Primary: Reorder value (highest first)
- Secondary: Current stock (lowest first)

#### 6. Cost Analysis Report
Detailed profitability analysis by product.

**Data Displayed:**
- Product code
- Product name
- Category
- Cost price per unit
- Selling price per unit
- Profit per unit
- Profit margin percentage
- Current stock quantity
- Total cost value (inventory valuation)
- Total retail value
- Potential profit from stock

**Use Cases:**
- Identify low-margin products
- Pricing optimization
- Product profitability analysis
- Inventory worth assessment
- Margin improvement

### Features

**Filtering Options**
- Date range (From Date to To Date) - applies to movement reports
- Category filter - available across relevant reports

**Summary Statistics**
- Total products (active and total)
- Total inventory value (cost basis)
- Total retail value
- Out of stock items
- Low stock items
- Total units in stock
- Potential profit from current inventory

**Export & Print**
- Export to CSV format
- Print-friendly layouts
- Maintains all calculations

---

## Common Features

### All Reports Include

**Header Information**
- Report title
- Date range selected
- Summary statistics cards

**Filter Controls**
- Date range pickers
- Report type selector
- Category filter (where applicable)
- Filter button
- Print button
- Export CSV button

**Data Tables**
- Sortable columns
- Professional formatting
- Currency formatting for monetary values
- Number formatting for quantities
- Status badges with color coding

**Export Functionality**
- CSV format (Excel compatible)
- Automatic file naming with date
- Downloads to user's device

**Print Functionality**
- Print dialog on click
- Print-friendly CSS
- Removes navigation elements
- Optimizes for paper

---

## Access Control

Both reports are **Administrator only** features.

**Access URLs:**
- Sales Reports: `/admin/sales-reports.php`
- Inventory Reports: `/admin/inventory-reports.php`

**Navigation:**
- Admin sidebar → Sales section → Sales Reports
- Admin sidebar → Inventory section → Inventory Reports

---

## Technical Details

### Database Queries

**Sales Reports** use queries from:
- `sales` table - transaction records
- `sale_items` table - line items
- `products` table - product information
- `product_categories` table - categorization
- `users` table - cashier information
- `fuel_types` table - fuel data

**Inventory Reports** use queries from:
- `products` table - product master
- `inventory_movements` table - stock history
- `product_categories` table - categorization
- `suppliers` table - supplier information
- `users` table - audit trail

### Performance Considerations

- Complex queries optimized with proper indexes
- Date range filtering to limit result sets
- Pagination not needed (reports typically under 1000 rows)
- Efficient GROUP BY operations
- Pre-calculated aggregations

### Currency & Formatting

- Currency: Philippine Peso (₱)
- Decimal places: 2 (prices, amounts)
- Numbers: 2 decimal places for quantities
- Dates: M d, Y format (Jan 01, 2024)
- Timestamps: M d, Y H:i format

---

## Usage Examples

### Example 1: Identify Bestselling Products
1. Go to Sales Reports
2. Select desired date range
3. Choose "Top Products" report type
4. Click Filter
5. Sort by "Total Sales" descending
6. Export for inventory planning

### Example 2: Plan Reordering
1. Go to Inventory Reports
2. Choose "Low Stock Alert" report type
3. Click Filter
4. Contact suppliers using supplier contact numbers shown
5. Use "Reorder Value" to plan purchase budget

### Example 3: Cashier Performance Review
1. Go to Sales Reports
2. Select period to review (month, week)
3. Choose "Cashier Performance" report
4. Analyze metrics for performance review
5. Print for documentation

### Example 4: Profit Analysis
1. Go to Inventory Reports
2. Choose "Cost Analysis" report
3. Sort by "Profit Margin %" to find low-margin products
4. Consider price adjustments or promotions
5. Export for management review

---

## Tips & Best Practices

1. **Regular Review**: Schedule monthly report reviews
2. **Date Ranges**: Use consistent periods for trend comparison
3. **Export Data**: Keep CSV exports for record keeping
4. **Trend Analysis**: Compare month-to-month or quarter-to-quarter
5. **Action Items**: Use low stock reports for timely reordering
6. **Performance**: Review cashier performance regularly
7. **Pricing**: Use cost analysis to optimize margins
8. **Category Focus**: Monitor underperforming categories

---

## Future Enhancements

Potential additions:
- Chart visualizations for reports
- Scheduled email reports
- Comparative analysis (this month vs last month)
- Pivot tables
- Advanced filtering options
- Custom report builder
- Real-time dashboard widgets
- Forecast predictions
- Multi-branch comparisons

---

## Support

For issues or feature requests related to reports:
1. Check database connectivity
2. Verify user has Administrator role
3. Ensure date ranges are valid
4. Check browser console for JavaScript errors
5. Review activity logs for related issues

---

**Version**: 1.0  
**Last Updated**: 2024  
**Status**: Production Ready
