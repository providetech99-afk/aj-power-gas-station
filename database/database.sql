-- AJ Power Gas Station Management System Database
-- MySQL Database Schema

CREATE DATABASE IF NOT EXISTS aj_power_gas_station;
USE aj_power_gas_station;

-- ============================================
-- AUTHENTICATION TABLES
-- ============================================

-- Roles table
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    contact_number VARCHAR(20),
    role_id INT NOT NULL,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
    INDEX idx_username (username),
    INDEX idx_role (role_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Login logs
CREATE TABLE login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    username VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    logout_time TIMESTAMP NULL,
    status ENUM('success', 'failed') DEFAULT 'success',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_login_time (login_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- CUSTOMER TABLES
-- ============================================

CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_code VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    date_of_birth DATE,
    status ENUM('active', 'inactive', 'blocked') DEFAULT 'active',
    total_points_earned DECIMAL(10,2) DEFAULT 0.00,
    total_points_redeemed DECIMAL(10,2) DEFAULT 0.00,
    available_points DECIMAL(10,2) DEFAULT 0.00,
    total_purchases DECIMAL(12,2) DEFAULT 0.00,
    total_transactions INT DEFAULT 0,
    registered_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (registered_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_customer_code (customer_code),
    INDEX idx_contact (contact_number),
    INDEX idx_email (email),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- PRODUCT AND INVENTORY TABLES
-- ============================================

CREATE TABLE product_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_code VARCHAR(20) NOT NULL UNIQUE,
    supplier_name VARCHAR(100) NOT NULL,
    contact_person VARCHAR(100),
    contact_number VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_code VARCHAR(50) NOT NULL UNIQUE,
    barcode VARCHAR(100) UNIQUE,
    product_name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT,
    brand VARCHAR(100),
    unit_of_measurement VARCHAR(20) DEFAULT 'pcs',
    cost_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    selling_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    current_stock DECIMAL(10,2) DEFAULT 0.00,
    minimum_stock DECIMAL(10,2) DEFAULT 0.00,
    maximum_stock DECIMAL(10,2) DEFAULT 0.00,
    supplier_id INT,
    image_path VARCHAR(255),
    is_fuel TINYINT(1) DEFAULT 0,
    earns_loyalty_points TINYINT(1) DEFAULT 1,
    status ENUM('active', 'inactive', 'discontinued') DEFAULT 'active',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_product_code (product_code),
    INDEX idx_barcode (barcode),
    INDEX idx_category (category_id),
    INDEX idx_status (status),
    INDEX idx_stock (current_stock)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE inventory_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    movement_type ENUM('stock_in', 'stock_out', 'adjustment', 'damaged', 'expired', 'returned', 'transfer', 'sale') NOT NULL,
    previous_quantity DECIMAL(10,2) NOT NULL,
    movement_quantity DECIMAL(10,2) NOT NULL,
    new_quantity DECIMAL(10,2) NOT NULL,
    reference_number VARCHAR(50),
    reason TEXT,
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_product (product_id),
    INDEX idx_movement_type (movement_type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- FUEL MANAGEMENT TABLES
-- ============================================

CREATE TABLE fuel_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fuel_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    current_price DECIMAL(10,2) NOT NULL,
    current_stock DECIMAL(10,2) DEFAULT 0.00,
    minimum_stock DECIMAL(10,2) DEFAULT 0.00,
    unit VARCHAR(20) DEFAULT 'liters',
    earns_loyalty_points TINYINT(1) DEFAULT 1,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fuel_price_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fuel_type_id INT NOT NULL,
    old_price DECIMAL(10,2) NOT NULL,
    new_price DECIMAL(10,2) NOT NULL,
    effective_date DATE NOT NULL,
    changed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fuel_type_id) REFERENCES fuel_types(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fuel_deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_number VARCHAR(50) NOT NULL UNIQUE,
    fuel_type_id INT NOT NULL,
    supplier_id INT,
    quantity_delivered DECIMAL(10,2) NOT NULL,
    cost_per_unit DECIMAL(10,2) NOT NULL,
    total_cost DECIMAL(12,2) NOT NULL,
    delivery_date DATE NOT NULL,
    delivery_time TIME,
    truck_plate VARCHAR(20),
    driver_name VARCHAR(100),
    received_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fuel_type_id) REFERENCES fuel_types(id) ON DELETE CASCADE,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_delivery_date (delivery_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fuel_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fuel_type_id INT NOT NULL,
    movement_type ENUM('delivery', 'sale', 'adjustment', 'loss') NOT NULL,
    previous_quantity DECIMAL(10,2) NOT NULL,
    movement_quantity DECIMAL(10,2) NOT NULL,
    new_quantity DECIMAL(10,2) NOT NULL,
    reference_number VARCHAR(50),
    pump_number VARCHAR(10),
    reason TEXT,
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fuel_type_id) REFERENCES fuel_types(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_fuel_type (fuel_type_id),
    INDEX idx_movement_type (movement_type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- SALES TABLES
-- ============================================

CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_number VARCHAR(50) NOT NULL UNIQUE,
    receipt_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT,
    cashier_id INT NOT NULL,
    transaction_date DATE NOT NULL,
    transaction_time TIME NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_percentage DECIMAL(5,2) DEFAULT 0.00,
    voucher_discount DECIMAL(10,2) DEFAULT 0.00,
    points_redeemed DECIMAL(10,2) DEFAULT 0.00,
    points_redeemed_value DECIMAL(10,2) DEFAULT 0.00,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    amount_received DECIMAL(12,2) NOT NULL,
    change_amount DECIMAL(12,2) DEFAULT 0.00,
    loyalty_points_earned DECIMAL(10,2) DEFAULT 0.00,
    has_fuel TINYINT(1) DEFAULT 0,
    transaction_type ENUM('regular', 'fuel', 'mixed') DEFAULT 'regular',
    status ENUM('completed', 'voided', 'returned', 'pending') DEFAULT 'completed',
    void_reason TEXT,
    voided_by INT,
    voided_at TIMESTAMP NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transaction_number (transaction_number),
    INDEX idx_receipt_number (receipt_number),
    INDEX idx_customer (customer_id),
    INDEX idx_cashier (cashier_id),
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT,
    fuel_type_id INT,
    item_type ENUM('product', 'fuel') NOT NULL DEFAULT 'product',
    item_name VARCHAR(200) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL,
    pump_number VARCHAR(10),
    cost_price DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    FOREIGN KEY (fuel_type_id) REFERENCES fuel_types(id) ON DELETE SET NULL,
    INDEX idx_sale (sale_id),
    INDEX idx_product (product_id),
    INDEX idx_fuel_type (fuel_type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sale_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    reference_number VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    INDEX idx_sale (sale_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- LOYALTY MANAGEMENT TABLES
-- ============================================

CREATE TABLE loyalty_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    card_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT NOT NULL,
    qr_code TEXT,
    barcode VARCHAR(100),
    issue_date DATE NOT NULL,
    expiry_date DATE,
    status ENUM('active', 'inactive', 'blocked', 'expired') DEFAULT 'active',
    issued_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_card_number (card_number),
    INDEX idx_customer (customer_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE loyalty_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rule_name VARCHAR(100) NOT NULL,
    rule_type ENUM('earning', 'redemption') NOT NULL,
    applies_to ENUM('all', 'products', 'fuel', 'categories') DEFAULT 'all',
    amount_spent DECIMAL(10,2) NOT NULL COMMENT 'Amount in PHP',
    points_value DECIMAL(10,2) NOT NULL COMMENT 'Points earned or required',
    multiplier DECIMAL(5,2) DEFAULT 1.00,
    minimum_purchase DECIMAL(10,2) DEFAULT 0.00,
    valid_from DATE,
    valid_until DATE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE loyalty_points_ledger (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    loyalty_card_id INT,
    transaction_type ENUM('earned', 'redeemed', 'expired', 'adjusted', 'reversed') NOT NULL,
    points DECIMAL(10,2) NOT NULL,
    balance_before DECIMAL(10,2) NOT NULL,
    balance_after DECIMAL(10,2) NOT NULL,
    reference_type VARCHAR(50) COMMENT 'sale, redemption, adjustment',
    reference_id INT,
    reference_number VARCHAR(50),
    description TEXT,
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (loyalty_card_id) REFERENCES loyalty_cards(id) ON DELETE SET NULL,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_customer (customer_id),
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE loyalty_rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reward_name VARCHAR(100) NOT NULL,
    reward_type ENUM('discount_fixed', 'discount_percentage', 'free_product', 'fuel_discount') NOT NULL,
    points_required DECIMAL(10,2) NOT NULL,
    reward_value DECIMAL(10,2) NOT NULL,
    product_id INT,
    minimum_purchase DECIMAL(10,2) DEFAULT 0.00,
    maximum_redemptions INT,
    valid_from DATE,
    valid_until DATE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE loyalty_redemptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    redemption_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT NOT NULL,
    loyalty_card_id INT,
    reward_id INT,
    points_deducted DECIMAL(10,2) NOT NULL,
    reward_value DECIMAL(10,2) NOT NULL,
    redemption_date DATE NOT NULL,
    redemption_time TIME NOT NULL,
    sale_id INT,
    status ENUM('pending', 'approved', 'rejected', 'completed', 'cancelled') DEFAULT 'completed',
    processed_by INT,
    approved_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (loyalty_card_id) REFERENCES loyalty_cards(id) ON DELETE SET NULL,
    FOREIGN KEY (reward_id) REFERENCES loyalty_rewards(id) ON DELETE SET NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE SET NULL,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_redemption_number (redemption_number),
    INDEX idx_customer (customer_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- VOUCHER MANAGEMENT TABLES
-- ============================================

CREATE TABLE vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voucher_code VARCHAR(50) NOT NULL UNIQUE,
    voucher_name VARCHAR(100) NOT NULL,
    voucher_type ENUM('fixed_amount', 'percentage', 'fuel_discount', 'store_discount', 'free_product') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    minimum_purchase DECIMAL(10,2) DEFAULT 0.00,
    maximum_discount DECIMAL(10,2),
    usage_limit INT,
    usage_per_customer INT DEFAULT 1,
    times_used INT DEFAULT 0,
    applies_to ENUM('all', 'products', 'fuel', 'specific_products', 'categories') DEFAULT 'all',
    qr_code TEXT,
    valid_from DATE NOT NULL,
    valid_until DATE NOT NULL,
    status ENUM('active', 'inactive', 'expired') DEFAULT 'active',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_voucher_code (voucher_code),
    INDEX idx_status (status),
    INDEX idx_valid_dates (valid_from, valid_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE voucher_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voucher_id INT NOT NULL,
    product_id INT NOT NULL,
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_voucher_product (voucher_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE voucher_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voucher_id INT NOT NULL,
    category_id INT NOT NULL,
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_voucher_category (voucher_id, category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE customer_vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    voucher_id INT NOT NULL,
    times_used INT DEFAULT 0,
    assigned_date DATE NOT NULL,
    assigned_by INT,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_customer_voucher (customer_id, voucher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE voucher_redemptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voucher_id INT NOT NULL,
    customer_id INT,
    sale_id INT,
    discount_applied DECIMAL(10,2) NOT NULL,
    redemption_date DATE NOT NULL,
    redemption_time TIME NOT NULL,
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE SET NULL,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_voucher (voucher_id),
    INDEX idx_customer (customer_id),
    INDEX idx_redemption_date (redemption_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- SYSTEM TABLES
-- ============================================

CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_group VARCHAR(50),
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    username VARCHAR(50),
    activity_type VARCHAR(50) NOT NULL,
    module VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_activity_type (activity_type),
    INDEX idx_module (module),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- INSERT DEFAULT DATA
-- ============================================

-- Insert default roles
INSERT INTO roles (role_name, description) VALUES
('Administrator', 'Full system access and control'),
('Cashier', 'POS and customer service operations');

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, full_name, email, contact_number, role_id, status) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@ajpower.com', '09123456789', 1, 'active');

-- Insert default cashier user (password: cashier123)
INSERT INTO users (username, password, full_name, email, contact_number, role_id, status) VALUES
('cashier', '$2y$10$8S6zj6KGqxpw3eI5R3VFKe4vLqHZxCqCqD3g8R2Lv5t.6bEuWxYyK', 'Cashier User', 'cashier@ajpower.com', '09123456788', 2, 'active');

-- Insert default product categories
INSERT INTO product_categories (category_name, description, status) VALUES
('Beverages', 'Soft drinks, water, juices', 'active'),
('Snacks', 'Chips, crackers, biscuits', 'active'),
('Cigarettes', 'Tobacco products', 'active'),
('Automotive', 'Engine oil, fluids, accessories', 'active'),
('Food', 'Ready to eat meals', 'active'),
('Personal Care', 'Toiletries and hygiene products', 'active'),
('Household', 'Cleaning and household items', 'active');

-- Insert default fuel types
INSERT INTO fuel_types (fuel_name, description, current_price, current_stock, minimum_stock, status) VALUES
('Unleaded 91', 'Regular unleaded gasoline', 56.50, 10000.00, 2000.00, 'active'),
('Unleaded 95', 'Premium unleaded gasoline', 62.00, 8000.00, 1500.00, 'active'),
('Unleaded 97', 'Super premium unleaded gasoline', 68.50, 5000.00, 1000.00, 'active'),
('Diesel', 'Diesel fuel', 48.00, 12000.00, 2500.00, 'active');

-- Insert default loyalty earning rule
INSERT INTO loyalty_rules (rule_name, rule_type, applies_to, amount_spent, points_value, status) VALUES
('Default Earning Rule', 'earning', 'all', 100.00, 1.00, 'active');

-- Insert default loyalty rewards
INSERT INTO loyalty_rewards (reward_name, reward_type, points_required, reward_value, status) VALUES
('₱50 Discount', 'discount_fixed', 50.00, 50.00, 'active'),
('₱100 Discount', 'discount_fixed', 100.00, 100.00, 'active'),
('₱200 Discount', 'discount_fixed', 200.00, 200.00, 'active'),
('₱500 Discount', 'discount_fixed', 500.00, 500.00, 'active');

-- Insert default system settings
INSERT INTO settings (setting_key, setting_value, setting_group, description) VALUES
('business_name', 'AJ Power Gas Station', 'general', 'Business name'),
('business_address', 'Sample Address, City, Philippines', 'general', 'Business address'),
('business_contact', '09123456789', 'general', 'Business contact number'),
('business_email', 'info@ajpower.com', 'general', 'Business email'),
('currency', 'PHP', 'general', 'Currency code'),
('timezone', 'Asia/Manila', 'general', 'System timezone'),
('tax_rate', '0', 'pos', 'Tax rate percentage'),
('tax_enabled', '0', 'pos', 'Enable tax calculation'),
('receipt_width', '80', 'pos', 'Receipt printer width (58 or 80mm)'),
('receipt_footer', 'Thank you for your business!', 'pos', 'Receipt footer text'),
('auto_print_receipt', '1', 'pos', 'Automatically print receipt after sale'),
('transaction_prefix', 'TXN', 'pos', 'Transaction number prefix'),
('receipt_prefix', 'RCT', 'pos', 'Receipt number prefix'),
('loyalty_points_per_amount', '100', 'loyalty', 'Amount spent to earn 1 point'),
('loyalty_points_enabled', '1', 'loyalty', 'Enable loyalty points system'),
('loyalty_card_expiry_days', '0', 'loyalty', 'Card expiry in days (0 = no expiry)'),
('min_redemption_points', '50', 'loyalty', 'Minimum points required for redemption'),
('redemption_requires_approval', '0', 'loyalty', 'Require admin approval for redemption'),
('low_stock_threshold', '10', 'inventory', 'Low stock alert threshold'),
('stock_costing_method', 'weighted_average', 'inventory', 'Inventory costing method');

-- ============================================
-- SAMPLE DATA (Optional - for testing)
-- ============================================

-- Sample supplier
INSERT INTO suppliers (supplier_code, supplier_name, contact_person, contact_number, email, address) VALUES
('SUP001', 'Metro Manila Distributors', 'Juan Dela Cruz', '09171234567', 'juan@mmd.com', 'Manila, Philippines');

-- Sample products
INSERT INTO products (product_code, barcode, product_name, description, category_id, brand, unit_of_measurement, cost_price, selling_price, current_stock, minimum_stock, supplier_id, status) VALUES
('PRD001', '8888001122334', 'Coca Cola 500ml', 'Coca Cola Regular 500ml bottle', 1, 'Coca Cola', 'pcs', 25.00, 35.00, 100, 20, 1, 'active'),
('PRD002', '8888001122335', 'Pepsi 500ml', 'Pepsi Regular 500ml bottle', 1, 'Pepsi', 'pcs', 24.00, 34.00, 80, 20, 1, 'active'),
('PRD003', '8888001122336', 'Mineral Water 500ml', 'Nature Spring 500ml', 1, 'Nature Spring', 'pcs', 10.00, 15.00, 200, 50, 1, 'active'),
('PRD004', '8888001122337', 'Chips Ahoy Original', 'Chips Ahoy Chocolate Chip Cookies', 2, 'Chips Ahoy', 'pcs', 25.00, 38.00, 50, 10, 1, 'active'),
('PRD005', '8888001122338', 'Marlboro Red', 'Marlboro Red Cigarettes', 3, 'Marlboro', 'pack', 120.00, 150.00, 100, 20, 1, 'active'),
('PRD006', '8888001122339', 'Shell Helix 1L', 'Shell Helix Engine Oil 1 Liter', 4, 'Shell', 'bottle', 350.00, 450.00, 30, 10, 1, 'active');

-- Sample customer
INSERT INTO customers (customer_code, full_name, contact_number, email, address, status, registered_by) VALUES
('CUST001', 'Maria Santos', '09181234567', 'maria@email.com', 'Quezon City, Philippines', 'active', 1);

-- Sample loyalty card
INSERT INTO loyalty_cards (card_number, customer_id, issue_date, status, issued_by) VALUES
('LC-00001', 1, CURDATE(), 'active', 1);
