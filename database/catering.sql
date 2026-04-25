-- ============================================================
-- CATERING SERVICE MANAGEMENT SYSTEM - DATABASE SCHEMA
-- ============================================================
-- Version: 1.0
-- Description: Full schema with relationships, constraints, sample data
-- ============================================================

CREATE DATABASE IF NOT EXISTS catering_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE catering_system;

-- ============================================================
-- TABLE: users
-- Stores all users: admin, staff, customer
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    phone       VARCHAR(20),
    password    VARCHAR(255) NOT NULL,          -- bcrypt hashed
    role        ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
    avatar      VARCHAR(255) DEFAULT NULL,
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: categories
-- Menu categories (e.g., Starters, Main Course, Desserts)
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    description TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: menu_items
-- Individual food items available for ordering
-- ============================================================
CREATE TABLE IF NOT EXISTS menu_items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name        VARCHAR(150) NOT NULL,
    description TEXT,
    price       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image       VARCHAR(255) DEFAULT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,  -- 1=available, 0=unavailable
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_menu_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: packages
-- Pre-defined catering packages (e.g., Wedding Package)
-- ============================================================
CREATE TABLE IF NOT EXISTS packages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    description TEXT,
    price       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    min_guests  INT NOT NULL DEFAULT 10,
    max_guests  INT NOT NULL DEFAULT 100,
    image       VARCHAR(255) DEFAULT NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: package_items (Many-to-Many: packages ↔ menu_items)
-- Which menu items are included in each package
-- ============================================================
CREATE TABLE IF NOT EXISTS package_items (
    package_id  INT NOT NULL,
    item_id     INT NOT NULL,
    quantity    INT NOT NULL DEFAULT 1,
    PRIMARY KEY (package_id, item_id),
    CONSTRAINT fk_pi_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE,
    CONSTRAINT fk_pi_item    FOREIGN KEY (item_id)    REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: orders
-- Main bookings/orders made by customers
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    customer_id     INT NOT NULL,
    event_type      ENUM('Wedding','Birthday','Corporate','Anniversary','Graduation','Other') NOT NULL,
    event_date      DATE NOT NULL,
    event_time      TIME DEFAULT NULL,
    venue           VARCHAR(255),
    num_guests      INT NOT NULL DEFAULT 1,
    package_id      INT DEFAULT NULL,             -- NULL if custom (item-based) order
    special_notes   TEXT,
    total_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_status  ENUM('Pending','Partial','Paid','Refunded') NOT NULL DEFAULT 'Pending',
    booking_status  ENUM('Pending','Confirmed','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    assigned_staff  INT DEFAULT NULL,             -- Staff handling this order
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_customer FOREIGN KEY (customer_id)    REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_package  FOREIGN KEY (package_id)     REFERENCES packages(id) ON DELETE SET NULL,
    CONSTRAINT fk_order_staff    FOREIGN KEY (assigned_staff)  REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: order_details (Many-to-Many: orders ↔ menu_items)
-- Individual items selected in a custom order
-- ============================================================
CREATE TABLE IF NOT EXISTS order_details (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    order_id    INT NOT NULL,
    item_id     INT NOT NULL,
    quantity    INT NOT NULL DEFAULT 1,
    unit_price  DECIMAL(10,2) NOT NULL,           -- snapshot price at time of order
    subtotal    DECIMAL(10,2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
    CONSTRAINT fk_od_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_od_item  FOREIGN KEY (item_id)  REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: payments
-- Payment records per order
-- ============================================================
CREATE TABLE IF NOT EXISTS payments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT NOT NULL,
    amount          DECIMAL(12,2) NOT NULL,
    payment_method  ENUM('Cash','Bank Transfer','Card','Online') NOT NULL DEFAULT 'Cash',
    reference_no    VARCHAR(100),
    notes           TEXT,
    paid_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    recorded_by     INT DEFAULT NULL,             -- Staff/Admin who recorded payment
    CONSTRAINT fk_pay_order    FOREIGN KEY (order_id)     REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_recorder FOREIGN KEY (recorded_by)  REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: notifications
-- System notifications for users
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- INDEXES for performance
-- ============================================================
CREATE INDEX idx_orders_customer   ON orders(customer_id);
CREATE INDEX idx_orders_event_date ON orders(event_date);
CREATE INDEX idx_orders_status     ON orders(booking_status);
CREATE INDEX idx_payments_order    ON payments(order_id);
CREATE INDEX idx_menu_category     ON menu_items(category_id);

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- Admin user (password: admin123)
INSERT INTO users (full_name, email, phone, password, role) VALUES
('Admin User',    'admin@catering.com',  '+92-300-0000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Sarah Ahmed',   'staff@catering.com',  '+92-300-0000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff'),
('Ali Hassan',    'ali@example.com',     '+92-300-0000003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer'),
('Fatima Khan',   'fatima@example.com',  '+92-300-0000004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');
-- NOTE: All sample passwords = "password" (bcrypt hash above is for "password")

-- Categories
INSERT INTO categories (name, description) VALUES
('Starters',    'Appetizers and snacks served at beginning'),
('Main Course', 'Primary dishes and main meals'),
('BBQ',         'Grilled and barbecued items'),
('Desserts',    'Sweet dishes and desserts'),
('Beverages',   'Drinks, juices and refreshments'),
('Bread',       'Naan, roti and other breads');

-- Menu Items
INSERT INTO menu_items (category_id, name, description, price) VALUES
-- Starters
(1, 'Chicken Samosa',      'Crispy pastry filled with spiced chicken',   150.00),
(1, 'Vegetable Roll',      'Fresh veggie spring rolls',                   120.00),
(1, 'Dahi Bhalla',         'Lentil dumplings with yogurt and chutney',   100.00),
-- Main Course
(2, 'Chicken Biryani',     'Aromatic rice cooked with tender chicken',   450.00),
(2, 'Mutton Karahi',       'Slow-cooked mutton in tomato gravy',         650.00),
(2, 'Beef Nihari',         'Slow-cooked beef shank stew',                550.00),
(2, 'Daal Makhani',        'Creamy black lentil curry',                  250.00),
(2, 'White Chicken Handi', 'Chicken in creamy white sauce',              500.00),
-- BBQ
(3, 'Seekh Kebab',         'Spiced minced meat on skewers',              350.00),
(3, 'Chicken Tikka',       'Marinated grilled chicken pieces',           400.00),
(3, 'Mutton Chops',        'Grilled marinated mutton chops',             600.00),
-- Desserts
(4, 'Gulab Jamun',         'Soft milk dumplings in rose syrup',          150.00),
(4, 'Kheer',               'Rice pudding with cardamom',                 120.00),
(4, 'Shahi Tukray',        'Bread pudding with cream and saffron',       180.00),
-- Beverages
(5, 'Rooh Afza Sharbat',   'Chilled rose-based drink',                    80.00),
(5, 'Lemon Mint Drink',    'Refreshing lemon mint cooler',                90.00),
(5, 'Kashmiri Tea',        'Pink salty tea with cardamom',               100.00),
-- Bread
(6, 'Naan',                'Traditional tandoor-baked bread',             40.00),
(6, 'Tandoori Roti',       'Whole wheat tandoor bread',                   30.00),
(6, 'Paratha',             'Layered pan-fried flatbread',                 50.00);

-- Packages
INSERT INTO packages (name, description, price, min_guests, max_guests) VALUES
('Basic Package',    'Perfect for small gatherings. Includes starters, 2 main dishes, bread and 1 dessert.',      1500.00,  20,  50),
('Standard Package', 'Great for mid-size events. Includes starters, BBQ, 3 main dishes, bread and 2 desserts.',  2500.00,  50, 150),
('Premium Package',  'Luxury catering for large events. Full menu with live BBQ, 5 mains and full dessert table.',4500.00, 150, 500),
('Wedding Package',  'Complete wedding catering. All categories, unlimited bread, beverages & dedicated staff.',   6000.00, 200, 1000);

-- Package Items (linking packages to menu items)
-- Basic Package items
INSERT INTO package_items (package_id, item_id, quantity) VALUES
(1, 1, 2), (1, 2, 2), (1, 4, 1), (1, 7, 1), (1, 12, 2), (1, 18, 2);

-- Standard Package items
INSERT INTO package_items (package_id, item_id, quantity) VALUES
(2, 1, 2), (2, 2, 2), (2, 3, 1), (2, 4, 1), (2, 5, 1), (2, 7, 1),
(2, 9, 2), (2, 10, 2), (2, 12, 2), (2, 13, 2), (2, 15, 1), (2, 18, 2), (2, 19, 2);

-- Premium Package items
INSERT INTO package_items (package_id, item_id, quantity) VALUES
(3, 1,2),(3,2,2),(3,3,2),(3,4,1),(3,5,1),(3,6,1),(3,7,1),(3,8,1),
(3,9,2),(3,10,2),(3,11,2),(3,12,2),(3,13,2),(3,14,2),(3,15,1),(3,16,1),(3,17,1),(3,18,2),(3,19,2),(3,20,2);

-- Wedding Package items (all items)
INSERT INTO package_items (package_id, item_id, quantity) VALUES
(4,1,2),(4,2,2),(4,3,2),(4,4,1),(4,5,1),(4,6,1),(4,7,1),(4,8,1),
(4,9,2),(4,10,2),(4,11,2),(4,12,2),(4,13,2),(4,14,2),(4,15,2),(4,16,2),(4,17,2),(4,18,2),(4,19,2),(4,20,2);

-- Sample Orders
INSERT INTO orders (customer_id, event_type, event_date, event_time, venue, num_guests, package_id, total_amount, payment_status, booking_status, assigned_staff) VALUES
(3, 'Wedding',   '2026-05-15', '19:00:00', 'Grand Hall, Peshawar',   350, 4, 2100000.00, 'Partial',  'Confirmed',   2),
(4, 'Birthday',  '2026-04-25', '18:00:00', 'Home, Hayatabad',        50,  1,   75000.00, 'Paid',     'Confirmed',   2),
(3, 'Corporate', '2026-05-02', '12:00:00', 'Pearl Continental Hotel', 100, 2,  250000.00, 'Pending',  'Pending',     NULL);

-- Sample Payments
INSERT INTO payments (order_id, amount, payment_method, reference_no, recorded_by) VALUES
(1, 500000.00, 'Bank Transfer', 'TXN-2025-001', 2),
(2,  75000.00, 'Cash',          NULL,            2);
