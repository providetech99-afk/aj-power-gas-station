-- PostgreSQL Migration Script for AJ Power Gas Station
-- Run this in Supabase SQL Editor to convert from MySQL to PostgreSQL
-- This script creates all necessary tables and types for PostgreSQL

-- Create ENUM types
CREATE TYPE user_status AS ENUM ('active', 'inactive', 'suspended');
CREATE TYPE customer_status AS ENUM ('active', 'inactive', 'blocked');
CREATE TYPE product_status AS ENUM ('active', 'inactive', 'discontinued');
CREATE TYPE fuel_status AS ENUM ('active', 'inactive');
CREATE TYPE login_status AS ENUM ('success', 'failed');
CREATE TYPE sales_status AS ENUM ('completed', 'voided', 'returned', 'pending');
CREATE TYPE item_type AS ENUM ('product', 'fuel');
CREATE TYPE movement_type AS ENUM ('stock_in', 'stock_out', 'adjustment', 'damaged', 'expired', 'returned', 'transfer', 'sale', 'delivery', 'loss');
CREATE TYPE loyalty_transaction_type AS ENUM ('earned', 'redeemed', 'expired', 'adjusted', 'reversed');
CREATE TYPE redemption_status AS ENUM ('pending', 'approved', 'rejected', 'completed', 'cancelled');
CREATE TYPE voucher_status AS ENUM ('active', 'inactive', 'expired');
CREATE TYPE voucher_type AS ENUM ('fixed_amount', 'percentage', 'fuel_discount', 'store_discount', 'free_product');
CREATE TYPE applies_to_type AS ENUM ('all', 'products', 'fuel', 'specific_products', 'categories');
CREATE TYPE loyalty_card_status AS ENUM ('active', 'inactive', 'blocked', 'expired');

-- Roles table
CREATE TABLE roles (
    id SERIAL PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Users table
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    contact_number VARCHAR(20),
    role_id INT NOT NULL REFERENCES roles(id) ON DELETE RESTRICT,
    status user_status DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_role ON users(role_id);
CREATE INDEX idx_users_status ON users(status);

-- Login logs
CREATE TABLE login_logs (
    id SERIAL PRIMARY KEY,
    user_id INT,
    username VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    logout_time TIMESTAMP NULL,
    status login_status DEFAULT 'success',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX idx_login_logs_user ON login_logs(user_id);
CREATE INDEX idx_login_logs_time ON login_logs(login_time);

-- Customers table
CREATE TABLE customers (
    id SERIAL PRIMARY KEY,
    customer_code VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    date_of_birth DATE,
    status customer_status DEFAULT 'active',
    total_points_earned DECIMAL(10,2) DEFAULT 0.00,
    total_points_redeemed DECIMAL(10,2) DEFAULT 0.00,
    available_points DECIMAL(10,2) DEFAULT 0.00,
    total_purchases DECIMAL(12,2) DEFAULT 0.00,
    total_transactions INT DEFAULT 0,
    registered_by INT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_customers_code ON customers(customer_code);
CREATE INDEX idx_customers_contact ON customers(contact_number);
CREATE INDEX idx_customers_email ON customers(email);
CREATE INDEX idx_customers_status ON customers(status);

-- Product categories
CREATE TABLE product_categories (
    id SERIAL PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    status product_status DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Suppliers
CREATE TABLE suppliers (
    id SERIAL PRIMARY KEY,
    supplier_code VARCHAR(20) NOT NULL UNIQUE,
    supplier_name VARCHAR(100) NOT NULL,
    contact_person VARCHAR(100),
    contact_number VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products
CREATE TABLE products (
    id SERIAL PRIMARY KEY,
    product_code VARCHAR(50) NOT NULL UNIQUE,
    barcode VARCHAR(100) UNIQUE,
    product_name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT REFERENCES product_categories(id) ON DELETE SET NULL,
    brand VARCHAR(100),
    unit_of_measurement VARCHAR(20) DEFAULT 'pcs',
    cost_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    selling_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    current_stock DECIMAL(10,2) DEFAULT 0.00,
    minimum_stock DECIMAL(10,2) DEFAULT 0.00,
    maximum_stock DECIMAL(10,2) DEFAULT 0.00,
    supplier_id INT REFERENCES suppliers(id) ON DELETE SET NULL,
    image_path VARCHAR(255),
    is_fuel BOOLEAN DEFAULT false,
    earns_loyalty_points BOOLEAN DEFAULT true,
    status product_status DEFAULT 'active',
    created_by INT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_products_code ON products(product_code);
CREATE INDEX idx_products_barcode ON products(barcode);
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_status ON products(status);
CREATE INDEX idx_products_stock ON products(current_stock);

-- Inventory movements
CREATE TABLE inventory_movements (
    id SERIAL PRIMARY KEY,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    movement_type movement_type NOT NULL,
    previous_quantity DECIMAL(10,2) NOT NULL,
    movement_quantity DECIMAL(10,2) NOT NULL,
    new_quantity DECIMAL(10,2) NOT NULL,
    reference_number VARCHAR(50),
    reason TEXT,
    processed_by INT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_inventory_movements_product ON inventory_movements(product_id);
CREATE INDEX idx_inventory_movements_type ON inventory_movements(movement_type);
CREATE INDEX idx_inventory_movements_created ON inventory_movements(created_at);

-- Fuel types
CREATE TABLE fuel_types (
    id SERIAL PRIMARY KEY,
    fuel_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    current_price DECIMAL(10,2) NOT NULL,
    current_stock DECIMAL(10,2) DEFAULT 0.00,
    minimum_stock DECIMAL(10,2) DEFAULT 0.00,
    unit VARCHAR(20) DEFAULT 'liters',
    earns_loyalty_points BOOLEAN DEFAULT true,
    status fuel_status DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Fuel price history
CREATE TABLE fuel_price_history (
    id SERIAL PRIMARY KEY,
    fuel_type_id INT NOT NULL REFERENCES fuel_types(id) ON DELETE CASCADE,
    old_price DECIMAL(10,2) NOT NULL,
    new_price DECIMAL(10,2) NOT NULL,
    effective_date DATE NOT NULL,
    changed_by INT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Fuel deliveries
CREATE TABLE fuel_deliveries (
    id SERIAL PRIMARY KEY,
    delivery_number VARCHAR(50) NOT NULL UNIQUE,
    fuel_type_id INT NOT NULL REFERENCES fuel_types(id) ON DELETE CASCADE,
    supplier_id INT REFERENCES suppliers(id) ON DELETE SET NULL,
    quantity_delivered DECIMAL(10,2) NOT NULL,
    cost_per_unit DECIMAL(10,2) NOT NULL,
    total_cost DECIMAL(12,2) NOT NULL,
    delivery_date DATE NOT NULL,
    delivery_time TIME,
    truck_plate VARCHAR(20),
    driver_name VARCHAR(100),
    received_by INT REFERENCES users(id) ON DELETE SET NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_fuel_deliveries_date ON fuel_deliveries(delivery_date);

-- Fuel movements
CREATE TABLE fuel_movements (
    id SERIAL PRIMARY KEY,
    fuel_type_id INT NOT NULL REFERENCES fuel_types(id) ON DELETE CASCADE,
    movement_type movement_type NOT NULL,
    previous_quantity DECIMAL(10,2) NOT NULL,
    movement_quantity DECIMAL(10,2) NOT NULL,
    new_quantity DECIMAL(10,2) NOT NULL,
    reference_number VARCHAR(50),
    pump_number VARCHAR(10),
    reason TEXT,
    processed_by INT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_fuel_movements_type ON fuel_movements(fuel_type_id);
CREATE INDEX idx_fuel_movements_category ON fuel_movements(movement_type);
CREATE INDEX idx_fuel_movements_created ON fuel_movements(created_at);

-- Sales
CREATE TABLE sales (
    id SERIAL PRIMARY KEY,
    transaction_number VARCHAR(50) NOT NULL UNIQUE,
    receipt_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT REFERENCES customers(id) ON DELETE SET NULL,
    cashier_id INT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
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
    has_fuel BOOLEAN DEFAULT false,
    transaction_type VARCHAR(20) DEFAULT 'regular',
    status sales_status DEFAULT 'completed',
    void_reason TEXT,
    voided_by INT REFERENCES users(id) ON DELETE SET NULL,
    voided_at TIMESTAMP NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_sales_transaction ON sales(transaction_number);
CREATE INDEX idx_sales_receipt ON sales(receipt_number);
CREATE INDEX idx_sales_customer ON sales(customer_id);
CREATE INDEX idx_sales_cashier ON sales(cashier_id);
CREATE INDEX idx_sales_date ON sales(transaction_date);
CREATE INDEX idx_sales_status ON sales(status);

-- Sale items
CREATE TABLE sale_items (
    id SERIAL PRIMARY KEY,
    sale_id INT NOT NULL REFERENCES sales(id) ON DELETE CASCADE,
    product_id INT REFERENCES products(id) ON DELETE SET NULL,
    fuel_type_id INT REFERENCES fuel_types(id) ON DELETE SET NULL,
    item_type item_type NOT NULL DEFAULT 'product',
    item_name VARCHAR(200) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL,
    pump_number VARCHAR(10),
    cost_price DECIMAL(10,2) DEFAULT 0.00
);

CREATE INDEX idx_sale_items_sale ON sale_items(sale_id);
CREATE INDEX idx_sale_items_product ON sale_items(product_id);
CREATE INDEX idx_sale_items_fuel ON sale_items(fuel_type_id);

-- Sale payments
CREATE TABLE sale_payments (
    id SERIAL PRIMARY KEY,
    sale_id INT NOT NULL REFERENCES sales(id) ON DELETE CASCADE,
    payment_method VARCHAR(50) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    reference_number VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_sale_payments_sale ON sale_payments(sale_id);

-- Loyalty cards
CREATE TABLE loyalty_cards (
    id SERIAL PRIMARY KEY,
    card_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    qr_code TEXT,
    barcode VARCHAR(100),
    issue_date DATE NOT NULL,
    expiry_date DATE,
    status loyalty_card_status DEFAULT 'active',
    issued_by INT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_loyalty_cards_number ON loyalty_cards(card_number);
CREATE INDEX idx_loyalty_cards_customer ON loyalty_cards(customer_id);
CREATE INDEX idx_loyalty_cards_status ON loyalty_cards(status);

-- Loyalty rules
CREATE TABLE loyalty_rules (
    id SERIAL PRIMARY KEY,
    rule_name VARCHAR(100) NOT NULL,
    rule_type VARCHAR(50) NOT NULL,
    applies_to applies_to_type DEFAULT 'all',
    amount_spent DECIMAL(10,2) NOT NULL,
    points_value DECIMAL(10,2) NOT NULL,
    multiplier DECIMAL(5,2) DEFAULT 1.00,
    minimum_purchase DECIMAL(10,2) DEFAULT 0.00,
    valid_from DATE,
    valid_until DATE,
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Loyalty points ledger
CREATE TABLE loyalty_points_ledger (
    id SERIAL PRIMARY KEY,
    customer_id INT NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    loyalty_card_id INT REFERENCES loyalty_cards(id) ON DELETE SET NULL,
    transaction_type loyalty_transaction_type NOT NULL,
    points DECIMAL(10,2) NOT NULL,
    balance_before DECIMAL(10,2) NOT NULL,
    balance_after DECIMAL(10,2) NOT NULL,
    reference_type VARCHAR(50),
    reference_id INT,
    reference_number VARCHAR(50),
    description TEXT,
    processed_by INT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_loyalty_points_customer ON loyalty_points_ledger(customer_id);
CREATE INDEX idx_loyalty_points_type ON loyalty_points_ledger(transaction_type);
CREATE INDEX idx_loyalty_points_created ON loyalty_points_ledger(created_at);

-- Loyalty rewards
CREATE TABLE loyalty_rewards (
    id SERIAL PRIMARY KEY,
    reward_name VARCHAR(100) NOT NULL,
    reward_type VARCHAR(50) NOT NULL,
    points_required DECIMAL(10,2) NOT NULL,
    reward_value DECIMAL(10,2) NOT NULL,
    product_id INT REFERENCES products(id) ON DELETE SET NULL,
    minimum_purchase DECIMAL(10,2) DEFAULT 0.00,
    maximum_redemptions INT,
    valid_from DATE,
    valid_until DATE,
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Loyalty redemptions
CREATE TABLE loyalty_redemptions (
    id SERIAL PRIMARY KEY,
    redemption_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    loyalty_card_id INT REFERENCES loyalty_cards(id) ON DELETE SET NULL,
    reward_id INT REFERENCES loyalty_rewards(id) ON DELETE SET NULL,
    points_deducted DECIMAL(10,2) NOT NULL,
    reward_value DECIMAL(10,2) NOT NULL,
    redemption_date DATE NOT NULL,
    redemption_time TIME NOT NULL,
    sale_id INT REFERENCES sales(id) ON DELETE SET NULL,
    status redemption_status DEFAULT 'completed',
    processed_by INT REFERENCES users(id) ON DELETE SET NULL,
    approved_by INT REFERENCES users(id) ON DELETE SET NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_loyalty_redemptions_number ON loyalty_redemptions(redemption_number);
CREATE INDEX idx_loyalty_redemptions_customer ON loyalty_redemptions(customer_id);
CREATE INDEX idx_loyalty_redemptions_status ON loyalty_redemptions(status);

-- Vouchers
CREATE TABLE vouchers (
    id SERIAL PRIMARY KEY,
    voucher_code VARCHAR(50) NOT NULL UNIQUE,
    voucher_name VARCHAR(100) NOT NULL,
    voucher_type voucher_type NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    minimum_purchase DECIMAL(10,2) DEFAULT 0.00,
    maximum_discount DECIMAL(10,2),
    usage_limit INT,
    usage_per_customer INT DEFAULT 1,
    times_used INT DEFAULT 0,
    applies_to applies_to_type DEFAULT 'all',
    qr_code TEXT,
    valid_from DATE NOT NULL,
    valid_until DATE NOT NULL,
    status voucher_status DEFAULT 'active',
    created_by INT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_vouchers_code ON vouchers(voucher_code);
CREATE INDEX idx_vouchers_status ON vouchers(status);
CREATE INDEX idx_vouchers_dates ON vouchers(valid_from, valid_until);

-- Voucher products
CREATE TABLE voucher_products (
    id SERIAL PRIMARY KEY,
    voucher_id INT NOT NULL REFERENCES vouchers(id) ON DELETE CASCADE,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE(voucher_id, product_id)
);

-- Voucher categories
CREATE TABLE voucher_categories (
    id SERIAL PRIMARY KEY,
    voucher_id INT NOT NULL REFERENCES vouchers(id) ON DELETE CASCADE,
    category_id INT NOT NULL REFERENCES product_categories(id) ON DELETE CASCADE,
    UNIQUE(voucher_id, category_id)
);

-- Customer vouchers
CREATE TABLE customer_vouchers (
    id SERIAL PRIMARY KEY,
    customer_id INT NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    voucher_id INT NOT NULL REFERENCES vouchers(id) ON DELETE CASCADE,
    times_used INT DEFAULT 0,
    assigned_date DATE NOT NULL,
    assigned_by INT REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE(customer_id, voucher_id)
);

-- Voucher redemptions
CREATE TABLE voucher_redemptions (
    id SERIAL PRIMARY KEY,
    voucher_id INT NOT NULL REFERENCES vouchers(id) ON DELETE CASCADE,
    customer_id INT REFERENCES customers(id) ON DELETE SET NULL,
    sale_id INT REFERENCES sales(id) ON DELETE SET NULL,
    discount_applied DECIMAL(10,2) NOT NULL,
    redemption_date DATE NOT NULL,
    redemption_time TIME NOT NULL,
    processed_by INT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_voucher_redemptions_voucher ON voucher_redemptions(voucher_id);
CREATE INDEX idx_voucher_redemptions_customer ON voucher_redemptions(customer_id);
CREATE INDEX idx_voucher_redemptions_date ON voucher_redemptions(redemption_date);

-- Settings
CREATE TABLE settings (
    id SERIAL PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_group VARCHAR(50),
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Activity logs
CREATE TABLE activity_logs (
    id SERIAL PRIMARY KEY,
    user_id INT,
    username VARCHAR(50),
    activity_type VARCHAR(50) NOT NULL,
    module VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_activity_logs_user ON activity_logs(user_id);
CREATE INDEX idx_activity_logs_type ON activity_logs(activity_type);
CREATE INDEX idx_activity_logs_module ON activity_logs(module);
CREATE INDEX idx_activity_logs_created ON activity_logs(created_at);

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
INSERT INTO product_categories (category_name, description) VALUES
('Beverages', 'Soft drinks, water, juices'),
('Snacks', 'Chips, crackers, biscuits'),
('Cigarettes', 'Tobacco products'),
('Automotive', 'Engine oil, fluids, accessories'),
('Food', 'Ready to eat meals'),
('Personal Care', 'Toiletries and hygiene products'),
('Household', 'Cleaning and household items');

-- Insert default fuel types
INSERT INTO fuel_types (fuel_name, description, current_price, current_stock, minimum_stock) VALUES
('Unleaded 91', 'Regular unleaded gasoline', 56.50, 10000.00, 2000.00),
('Unleaded 95', 'Premium unleaded gasoline', 62.00, 8000.00, 1500.00),
('Unleaded 97', 'Super premium unleaded gasoline', 68.50, 5000.00, 1000.00),
('Diesel', 'Diesel fuel', 48.00, 12000.00, 2500.00);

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
