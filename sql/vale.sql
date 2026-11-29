
-- =====================================================
-- VALE E-COMMERCE DATABASE
-- MySQL 8
-- Normalized relational database (3NF-oriented)
-- Final category structure: Men and Women only; Sneakers belongs to Women.
-- =====================================================

CREATE DATABASE IF NOT EXISTS vale
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE vale;

-- =====================================================
-- 1. USER MANAGEMENT
-- =====================================================

CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(30) UNIQUE NOT NULL
);

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NULL,
    role_id INT NOT NULL,
    is_suspended TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (role_id)
        REFERENCES roles(role_id)
);

CREATE TABLE oauth_accounts (
    oauth_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    provider ENUM('google','apple') NOT NULL,
    provider_uid VARCHAR(150) NOT NULL,

    UNIQUE(provider, provider_uid),

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
);

CREATE TABLE newsletter_subscribers (
    subscriber_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) UNIQUE NOT NULL,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE addresses (
    address_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    full_name VARCHAR(100),
    phone VARCHAR(30),
    line1 VARCHAR(200),
    city VARCHAR(80),
    postal_code VARCHAR(20),
    country VARCHAR(60),

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
);

-- =====================================================
-- 2. ROLE PERMISSIONS
-- =====================================================

CREATE TABLE role_permissions (
    role_id INT NOT NULL,
    permission VARCHAR(30) NOT NULL,

    PRIMARY KEY (role_id, permission),

    FOREIGN KEY (role_id)
        REFERENCES roles(role_id)
        ON DELETE CASCADE
);

-- =====================================================
-- 3. PRODUCT CATEGORIES
-- =====================================================

CREATE TABLE sections (
    section_id INT AUTO_INCREMENT PRIMARY KEY,
    section_name VARCHAR(30) UNIQUE NOT NULL
);

CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    category_name VARCHAR(80) NOT NULL,

    UNIQUE(section_id, category_name),

    FOREIGN KEY (section_id)
        REFERENCES sections(section_id)
);

-- =====================================================
-- 4. PRODUCTS
-- =====================================================

CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    sale_price DECIMAL(10,2) NULL,
    badge ENUM('New','Sale','Best Seller') NULL,
    is_archived TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (category_id)
        REFERENCES categories(category_id),

    CHECK (price >= 0),
    CHECK (sale_price IS NULL OR sale_price >= 0)
);

CREATE TABLE product_images (
    image_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    url VARCHAR(255) NOT NULL,
    sort_order INT DEFAULT 0,

    FOREIGN KEY (product_id)
        REFERENCES products(product_id)
        ON DELETE CASCADE
);

-- =====================================================
-- 5. PRODUCT VARIATIONS
-- =====================================================

CREATE TABLE colors (
    color_id INT AUTO_INCREMENT PRIMARY KEY,
    color_name VARCHAR(30) UNIQUE,
    hex_code CHAR(7)
);

CREATE TABLE sizes (
    size_id INT AUTO_INCREMENT PRIMARY KEY,
    size_label VARCHAR(10) UNIQUE
);

CREATE TABLE product_variants (
    variant_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    color_id INT NOT NULL,
    size_id INT NOT NULL,
    sku VARCHAR(40) UNIQUE NOT NULL,
    stock_qty INT NOT NULL DEFAULT 0,
    low_stock_threshold INT DEFAULT 5,

    UNIQUE(product_id, color_id, size_id),

    FOREIGN KEY (product_id)
        REFERENCES products(product_id)
        ON DELETE CASCADE,

    FOREIGN KEY (color_id)
        REFERENCES colors(color_id),

    FOREIGN KEY (size_id)
        REFERENCES sizes(size_id),

    CHECK (stock_qty >= 0),
    CHECK (low_stock_threshold >= 0)
);

-- =====================================================
-- 6. CUSTOMER FEATURES
-- =====================================================

CREATE TABLE reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL,
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (product_id)
        REFERENCES products(product_id),

    FOREIGN KEY (user_id)
        REFERENCES users(user_id),

    CHECK (rating BETWEEN 1 AND 5)
);

CREATE TABLE wishlists (
    user_id INT NOT NULL,
    product_id INT NOT NULL,

    PRIMARY KEY (user_id, product_id),

    FOREIGN KEY (user_id)
        REFERENCES users(user_id),

    FOREIGN KEY (product_id)
        REFERENCES products(product_id)
);

-- =====================================================
-- 7. COUPONS
-- =====================================================

CREATE TABLE coupons (
    coupon_id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) UNIQUE,
    type ENUM('percent','fixed','free_shipping'),
    value DECIMAL(10,2) DEFAULT 0,
    expires_at DATE NULL,
    is_active TINYINT(1) DEFAULT 1,

    CHECK (value >= 0)
);

-- =====================================================
-- 8. ORDER STATUSES
-- =====================================================

CREATE TABLE order_statuses (
    status_id INT AUTO_INCREMENT PRIMARY KEY,
    status_name VARCHAR(30) UNIQUE
);

-- =====================================================
-- 9. PAYMENT METHODS
-- =====================================================

CREATE TABLE payment_methods (
    method_id INT AUTO_INCREMENT PRIMARY KEY,
    method_name VARCHAR(40) UNIQUE,
    is_enabled TINYINT(1) DEFAULT 1
);

-- =====================================================
-- 10. SHIPPING ZONES
-- =====================================================

CREATE TABLE shipping_zones (
    zone_id INT AUTO_INCREMENT PRIMARY KEY,
    country VARCHAR(60) UNIQUE NOT NULL,
    flat_rate DECIMAL(10,2) NOT NULL,
    free_over DECIMAL(10,2) NOT NULL,

    CHECK (flat_rate >= 0),
    CHECK (free_over >= 0)
);

-- =====================================================
-- 11. TAX RATES
-- =====================================================

CREATE TABLE tax_rates (
    country VARCHAR(60) PRIMARY KEY,
    rate_percent DECIMAL(5,2) NOT NULL,

    CHECK (rate_percent >= 0 AND rate_percent <= 100)
);

-- =====================================================
-- 12. ORDERS
-- =====================================================

CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    guest_email VARCHAR(150) NULL,
    address_id INT NOT NULL,
    status_id INT NOT NULL DEFAULT 1,
    coupon_id INT NULL,

    tracking_no VARCHAR(60) NULL,

    shipping_fee DECIMAL(10,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(user_id),

    FOREIGN KEY (address_id)
        REFERENCES addresses(address_id),

    FOREIGN KEY (status_id)
        REFERENCES order_statuses(status_id),

    FOREIGN KEY (coupon_id)
        REFERENCES coupons(coupon_id),

    CHECK (shipping_fee >= 0),
    CHECK (tax_amount >= 0),
    CHECK (discount_amount >= 0)
);

-- =====================================================
-- 13. ORDER ITEMS
-- =====================================================

CREATE TABLE order_items (
    order_id INT NOT NULL,
    variant_id INT NOT NULL,
    qty INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,

    PRIMARY KEY (order_id, variant_id),

    FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON DELETE CASCADE,

    FOREIGN KEY (variant_id)
        REFERENCES product_variants(variant_id),

    CHECK (qty > 0),
    CHECK (unit_price >= 0)
);

-- =====================================================
-- 14. PAYMENTS
-- =====================================================

CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNIQUE NOT NULL,
    method_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,

    payment_status ENUM(
        'pending',
        'paid',
        'refunded',
        'partial_refund'
    ) DEFAULT 'pending',

    gateway_ref VARCHAR(100),

    FOREIGN KEY (order_id)
        REFERENCES orders(order_id),

    FOREIGN KEY (method_id)
        REFERENCES payment_methods(method_id),

    CHECK (amount >= 0)
);

-- =====================================================
-- 15. REFUNDS
-- =====================================================

CREATE TABLE refunds (
    refund_id INT AUTO_INCREMENT PRIMARY KEY,
    payment_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    reason VARCHAR(200),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (payment_id)
        REFERENCES payments(payment_id),

    CHECK (amount > 0)
);

-- =====================================================
-- 16. WEBSITE BANNERS
-- =====================================================

CREATE TABLE banners (
    banner_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120),
    image_url VARCHAR(255),
    link_url VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1
);

-- =====================================================
-- 17. WEBSITE CMS PAGES
-- =====================================================

CREATE TABLE pages (
    page_id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(60) UNIQUE NOT NULL,
    title VARCHAR(150) NOT NULL,
    body TEXT
);

-- =====================================================
-- 18. AUDIT LOGS
-- =====================================================

CREATE TABLE audit_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100),
    entity VARCHAR(50),
    entity_id INT,
    logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
);

-- =====================================================
-- 19. INDEXES
-- =====================================================

CREATE INDEX idx_users_role
ON users(role_id);

CREATE INDEX idx_products_category
ON products(category_id);

CREATE INDEX idx_orders_user
ON orders(user_id);

CREATE INDEX idx_orders_status
ON orders(status_id);

CREATE INDEX idx_orders_created
ON orders(created_at);

CREATE INDEX idx_orders_tracking
ON orders(tracking_no);

CREATE INDEX idx_order_items_variant
ON order_items(variant_id);

CREATE INDEX idx_payments_method
ON payments(method_id);

CREATE INDEX idx_refunds_payment
ON refunds(payment_id);

CREATE INDEX idx_reviews_product
ON reviews(product_id);

CREATE INDEX idx_audit_user_date
ON audit_logs(user_id, logged_at);

-- =====================================================
-- 20. INITIAL DATA
-- =====================================================

INSERT INTO roles(role_name)
VALUES
('customer'),
('admin'),
('packer');

INSERT INTO sections(section_name)
VALUES
('Men'),
('Women');

-- Use section names rather than assumed AUTO_INCREMENT IDs.
INSERT INTO categories(section_id, category_name)
SELECT s.section_id, c.category_name
FROM sections s
JOIN (
    SELECT 'Men' AS section_name, 'Casual Wear' AS category_name
    UNION ALL SELECT 'Men', 'Formal Wear'
    UNION ALL SELECT 'Men', 'Sportswear & Activewear'
    UNION ALL SELECT 'Women', 'Tops'
    UNION ALL SELECT 'Women', 'Work & Formal'
    UNION ALL SELECT 'Women', 'Casual Wear'
    UNION ALL SELECT 'Women', 'Sneakers'
) AS c ON c.section_name = s.section_name;

INSERT INTO order_statuses(status_name)
VALUES
('Pending'),
('Processing'),
('Shipped'),
('Delivered'),
('Returned'),
('Cancelled');

INSERT INTO payment_methods(method_name)
VALUES
('Card (Stripe)'),
('PayPal'),
('Cash on Delivery');

INSERT INTO colors(color_name, hex_code)
VALUES
('Black','#111111'),
('White','#f5f5f5'),
('Navy','#1f2a44');

INSERT INTO sizes(size_label)
VALUES
('S'),
('M'),
('L'),
('XL');

-- Default shipping zone
INSERT INTO shipping_zones(country, flat_rate, free_over)
VALUES
('*', 7.50, 100);

-- Default tax rate
INSERT INTO tax_rates(country, rate_percent)
VALUES
('*', 8);

-- Packer permissions
INSERT INTO role_permissions(role_id, permission)
SELECT role_id, 'orders'
FROM roles
WHERE role_name = 'packer';

-- Default CMS pages
INSERT INTO pages(slug, title, body)
VALUES
('privacy-policy', 'Privacy Policy', 'Edit me in Admin > CMS.'),
('return-policy', 'Return Policy', 'Edit me in Admin > CMS.'),
('faq', 'FAQ', 'Edit me in Admin > CMS.');

-- =====================================================
-- DATABASE CREATION COMPLETED
-- =====================================================
