-- Loyalty System Setup SQL Script
-- Run this if loyalty points are not working

-- ==========================================
-- 1. CHECK CURRENT STATUS
-- ==========================================

-- Check if any loyalty earning rules exist
SELECT 'Active Earning Rules:' AS status;
SELECT * FROM loyalty_rules WHERE rule_type = 'earning' AND status = 'active';

-- Check total rules
SELECT 'All Loyalty Rules:' AS status;
SELECT * FROM loyalty_rules;

-- ==========================================
-- 2. CREATE DEFAULT EARNING RULE (if none exists)
-- ==========================================

-- Insert default earning rule (only if it doesn't already exist)
INSERT INTO loyalty_rules (rule_name, rule_type, applies_to, amount_spent, points_value, multiplier, status)
SELECT 'Default Earning Rule', 'earning', 'all', 100.00, 1.00, 1.00, 'active'
WHERE NOT EXISTS (
    SELECT 1 FROM loyalty_rules WHERE rule_type = 'earning' AND status = 'active'
);

-- ==========================================
-- 3. ALTERNATIVE EARNING RULES (Optional)
-- ==========================================

-- You can also create these alternative rules if desired:

-- Option A: 50 pesos = 1 point (more generous)
-- INSERT INTO loyalty_rules (rule_name, rule_type, applies_to, amount_spent, points_value, status)
-- VALUES ('Generous Earning', 'earning', 'all', 50.00, 1.00, 'active');

-- Option B: 200 pesos = 1 point (more restrictive)
-- INSERT INTO loyalty_rules (rule_name, rule_type, applies_to, amount_spent, points_value, status)
-- VALUES ('Standard Earning', 'earning', 'all', 200.00, 1.00, 'active');

-- Option C: 100 pesos = 2 points (rewards customers more)
-- INSERT INTO loyalty_rules (rule_name, rule_type, applies_to, amount_spent, points_value, status)
-- VALUES ('Premium Earning', 'earning', 'all', 100.00, 2.00, 'active');

-- ==========================================
-- 4. ACTIVATE EXISTING RULE
-- ==========================================

-- If you have a rule but it's inactive, activate it:
-- UPDATE loyalty_rules 
-- SET status = 'active' 
-- WHERE rule_type = 'earning' AND id = 1;

-- ==========================================
-- 5. VERIFY SETUP
-- ==========================================

-- Check if earning rule is now active
SELECT 'Verification - Active Earning Rule:' AS step;
SELECT 
    id,
    rule_name,
    rule_type,
    amount_spent,
    points_value,
    status
FROM loyalty_rules 
WHERE rule_type = 'earning' AND status = 'active'
LIMIT 1;

-- Check if customers exist
SELECT 'Verification - Customer Count:' AS step;
SELECT COUNT(*) as total_customers FROM customers;

-- Check recent sales
SELECT 'Verification - Recent Sales with Customers:' AS step;
SELECT 
    s.id,
    s.transaction_number,
    c.full_name,
    s.total_amount,
    s.loyalty_points_earned,
    s.created_at
FROM sales s
LEFT JOIN customers c ON s.customer_id = c.id
WHERE s.customer_id IS NOT NULL
ORDER BY s.created_at DESC
LIMIT 5;

-- ==========================================
-- 6. TROUBLESHOOTING QUERIES
-- ==========================================

-- Check loyalty ledger entries
SELECT 'Loyalty Ledger - Recent Entries:' AS step;
SELECT 
    lpl.id,
    c.full_name,
    lpl.transaction_type,
    lpl.points,
    lpl.balance_after,
    lpl.created_at
FROM loyalty_points_ledger lpl
LEFT JOIN customers c ON lpl.customer_id = c.id
ORDER BY lpl.created_at DESC
LIMIT 5;

-- Check customer points
SELECT 'Customer Points - Current Status:' AS step;
SELECT 
    id,
    customer_code,
    full_name,
    available_points,
    total_points_earned,
    total_transactions
FROM customers
ORDER BY available_points DESC
LIMIT 10;

-- ==========================================
-- 7. MANUAL POINT INSERT (if needed for testing)
-- ==========================================

-- Insert test points for a customer (replace customer_id with actual ID)
-- This is for testing purposes only
-- INSERT INTO loyalty_points_ledger (
--     customer_id, 
--     transaction_type, 
--     points, 
--     balance_before, 
--     balance_after,
--     reference_type, 
--     reference_id,
--     description, 
--     processed_by
-- ) VALUES (
--     1,  -- customer_id
--     'earned',
--     10,  -- points to add
--     0,   -- balance before
--     10,  -- balance after
--     'manual',
--     0,
--     'Manual test entry',
--     1    -- admin user_id
-- );

-- UPDATE customers SET available_points = 10 WHERE id = 1;

-- ==========================================
-- 8. COMMON FIXES
-- ==========================================

-- Fix 1: Ensure at least one earning rule is active
UPDATE loyalty_rules SET status = 'active' WHERE rule_type = 'earning' LIMIT 1;

-- Fix 2: Deactivate duplicate rules (keep only one earning rule active)
-- UPDATE loyalty_rules SET status = 'inactive' 
-- WHERE rule_type = 'earning' AND id NOT IN (
--     SELECT id FROM (
--         SELECT id FROM loyalty_rules 
--         WHERE rule_type = 'earning' 
--         ORDER BY id DESC LIMIT 1
--     ) AS latest
-- );

-- ==========================================
-- FINAL VERIFICATION
-- ==========================================

SELECT '===== LOYALTY SYSTEM STATUS =====' AS check;
SELECT 'Active Earning Rules:' AS item, COUNT(*) as count 
FROM loyalty_rules WHERE rule_type = 'earning' AND status = 'active'
UNION ALL
SELECT 'Total Customers:' AS item, COUNT(*) as count 
FROM customers
UNION ALL
SELECT 'Recent Sales (24h):' AS item, COUNT(*) as count 
FROM sales WHERE DATE(created_at) = CURDATE()
UNION ALL
SELECT 'Loyalty Ledger Entries:' AS item, COUNT(*) as count 
FROM loyalty_points_ledger;

SELECT '===== READY FOR TESTING =====' AS status;
