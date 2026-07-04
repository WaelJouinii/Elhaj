-- ============================================================
-- Coffee Shop Management System — Database Schema
-- MySQL 8+ | UTF-8 | InnoDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS coffee_shop
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE coffee_shop;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. Categories
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  icon        VARCHAR(50)  DEFAULT '☕',
  color       VARCHAR(20)  DEFAULT '#c9a84c',
  sort_order  INT          DEFAULT 0,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- 2. Products
-- ============================================================
CREATE TABLE IF NOT EXISTS products (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id        INT UNSIGNED NOT NULL,
  name               VARCHAR(150) NOT NULL,
  purchase_price     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  selling_price      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  garage_qty         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  fridge_qty         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  min_qty_alert      DECIMAL(10,2) NOT NULL DEFAULT 5.00,
  unit               VARCHAR(30)  DEFAULT 'pcs',
  is_active          TINYINT(1)   DEFAULT 1,
  created_at         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 3. Tables (Physical coffee shop tables)
-- ============================================================
CREATE TABLE IF NOT EXISTS shop_tables (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(50)  NOT NULL,
  capacity    INT          DEFAULT 4,
  status      ENUM('empty','occupied','reserved') DEFAULT 'empty',
  location    VARCHAR(50)  DEFAULT 'main',
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- 4. Orders
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  table_id        INT UNSIGNED,
  order_type      ENUM('dine_in','takeaway') DEFAULT 'dine_in',
  status          ENUM('open','closed','cancelled') DEFAULT 'open',
  subtotal        DECIMAL(10,2) DEFAULT 0.00,
  discount        DECIMAL(10,2) DEFAULT 0.00,
  total           DECIMAL(10,2) DEFAULT 0.00,
  payment_method  ENUM('cash','card','other') DEFAULT 'cash',
  notes           TEXT,
  opened_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  closed_at       TIMESTAMP    NULL,
  FOREIGN KEY (table_id) REFERENCES shop_tables(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 5. Order Items
-- ============================================================
CREATE TABLE IF NOT EXISTS order_items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id    INT UNSIGNED NOT NULL,
  product_id  INT UNSIGNED NOT NULL,
  qty         DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  subtotal    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 6. Stock Movements
-- ============================================================
CREATE TABLE IF NOT EXISTS stock_movements (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id   INT UNSIGNED NOT NULL,
  movement_type ENUM('purchase','garage_to_fridge','sale','adjustment','waste') NOT NULL,
  from_location ENUM('garage','fridge','external') DEFAULT 'external',
  to_location   ENUM('garage','fridge','sold','waste') DEFAULT 'garage',
  qty          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  unit_cost    DECIMAL(10,2) DEFAULT 0.00,
  reference_id INT UNSIGNED DEFAULT NULL  COMMENT 'order_id or expense_id',
  notes        TEXT,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 7. Events
-- ============================================================
CREATE TABLE IF NOT EXISTS events (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(200) NOT NULL,
  event_date       DATE         NOT NULL,
  event_time       TIME         DEFAULT NULL,
  description      TEXT,
  participants     INT          DEFAULT 0,
  customer_name    VARCHAR(100) DEFAULT NULL,
  customer_phone   VARCHAR(30)  DEFAULT NULL,
  reserved_tables  VARCHAR(200) DEFAULT NULL COMMENT 'comma-separated table IDs',
  deposit          DECIMAL(10,2) DEFAULT 0.00,
  remaining        DECIMAL(10,2) DEFAULT 0.00,
  total_amount     DECIMAL(10,2) DEFAULT 0.00,
  status           ENUM('upcoming','completed','cancelled') DEFAULT 'upcoming',
  created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- 8. Staff
-- ============================================================
CREATE TABLE IF NOT EXISTS staff (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,
  phone        VARCHAR(30)  DEFAULT NULL,
  position     VARCHAR(100) DEFAULT NULL,
  daily_salary DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  is_active    TINYINT(1)   DEFAULT 1,
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- 9. Attendance
-- ============================================================
CREATE TABLE IF NOT EXISTS attendance (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id     INT UNSIGNED NOT NULL,
  work_date    DATE         NOT NULL,
  status       ENUM('present','absent','half_day') DEFAULT 'present',
  hours_worked DECIMAL(5,2) DEFAULT 8.00,
  notes        TEXT,
  UNIQUE KEY uq_staff_date (staff_id, work_date),
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 10. Salary Payments
-- ============================================================
CREATE TABLE IF NOT EXISTS salary_payments (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id     INT UNSIGNED NOT NULL,
  amount       DECIMAL(10,2) NOT NULL,
  paid_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  period_from  DATE         DEFAULT NULL,
  period_to    DATE         DEFAULT NULL,
  notes        TEXT,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 11. Expense Categories
-- ============================================================
CREATE TABLE IF NOT EXISTS expense_categories (
  id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(100) NOT NULL,
  icon  VARCHAR(50) DEFAULT '💰'
) ENGINE=InnoDB;

-- ============================================================
-- 12. Expenses
-- ============================================================
CREATE TABLE IF NOT EXISTS expenses (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id  INT UNSIGNED NOT NULL,
  amount       DECIMAL(10,2) NOT NULL,
  expense_date DATE         NOT NULL,
  description  TEXT,
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES expense_categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 13. Daily Sessions
-- ============================================================
CREATE TABLE IF NOT EXISTS daily_sessions (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_date   DATE         NOT NULL UNIQUE,
  opening_cash   DECIMAL(10,2) DEFAULT 0.00,
  closing_cash   DECIMAL(10,2) DEFAULT NULL,
  total_income   DECIMAL(10,2) DEFAULT 0.00,
  total_expenses DECIMAL(10,2) DEFAULT 0.00,
  profit         DECIMAL(10,2) DEFAULT 0.00,
  status         ENUM('open','closed') DEFAULT 'open',
  notes          TEXT,
  opened_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  closed_at      TIMESTAMP    NULL
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- INDEXES for performance
-- ============================================================
CREATE INDEX idx_products_category  ON products(category_id);
CREATE INDEX idx_orders_table       ON orders(table_id);
CREATE INDEX idx_orders_status      ON orders(status);
CREATE INDEX idx_orders_closed_at   ON orders(closed_at);
CREATE INDEX idx_order_items_order  ON order_items(order_id);
CREATE INDEX idx_stock_product      ON stock_movements(product_id);
CREATE INDEX idx_stock_created      ON stock_movements(created_at);
CREATE INDEX idx_attendance_date    ON attendance(work_date);
CREATE INDEX idx_expenses_date      ON expenses(expense_date);

-- ============================================================
-- SEED DATA
-- ============================================================

-- Categories
INSERT INTO categories (name, icon, color, sort_order) VALUES
('Coffee',      '☕', '#8B4513', 1),
('Tea',         '🍵', '#228B22', 2),
('Water',       '💧', '#1E90FF', 3),
('Soft Drinks', '🥤', '#FF6347', 4),
('Juices',      '🍊', '#FFA500', 5),
('Desserts',    '🍰', '#FFB6C1', 6),
('Snacks',      '🥜', '#D2691E', 7),
('Hookah',      '💨', '#9370DB', 8),
('Others',      '🔖', '#808080', 9);

-- Products (sample)
INSERT INTO products (category_id, name, purchase_price, selling_price, garage_qty, fridge_qty, min_qty_alert, unit) VALUES
-- Coffee
(1, 'Espresso',        2.00,  8.00, 100, 0,  20, 'shot'),
(1, 'Cappuccino',      3.00, 12.00, 100, 0,  20, 'cup'),
(1, 'Latte',           3.50, 14.00, 100, 0,  20, 'cup'),
(1, 'Americano',       2.50, 10.00, 100, 0,  20, 'cup'),
(1, 'Macchiato',       2.50, 10.00, 100, 0,  20, 'cup'),
-- Tea
(2, 'Moroccan Tea',    1.50,  8.00,  50, 0,  10, 'pot'),
(2, 'Green Tea',       1.00,  6.00,  50, 0,  10, 'cup'),
(2, 'Herbal Tea',      1.50,  8.00,  30, 0,  10, 'cup'),
-- Water
(3, 'Water 0.5L',      0.50,  3.00,  50,20,  10, 'bottle'),
(3, 'Water 1.5L',      0.80,  5.00,  30,10,   5, 'bottle'),
-- Soft Drinks
(4, 'Coca Cola',       2.00,  6.00,  24,12,   6, 'can'),
(4, 'Pepsi',           2.00,  6.00,  24,12,   6, 'can'),
(4, 'Sprite',          2.00,  6.00,  24,12,   6, 'can'),
(4, '7UP',             2.00,  6.00,  24,12,   6, 'can'),
-- Juices
(5, 'Orange Juice',    5.00, 18.00,  20,10,   5, 'glass'),
(5, 'Apple Juice',     4.00, 15.00,  20,10,   5, 'glass'),
(5, 'Avocado Juice',   8.00, 25.00,  10, 5,   3, 'glass'),
-- Desserts
(6, 'Cheesecake',      8.00, 25.00,  10, 5,   2, 'slice'),
(6, 'Croissant',       3.00, 10.00,  20,10,   5, 'pcs'),
(6, 'Tiramisu',       10.00, 30.00,   8, 4,   2, 'portion'),
-- Snacks
(7, 'Mixed Nuts',      5.00, 15.00,  30, 0,   5, 'plate'),
(7, 'Popcorn',         2.00,  8.00,  20, 0,   5, 'bag'),
-- Hookah
(8, 'Hookah Apple',   15.00, 60.00,  20, 0,   3, 'head'),
(8, 'Hookah Mint',    15.00, 60.00,  20, 0,   3, 'head'),
(8, 'Hookah Double',  20.00, 80.00,  15, 0,   3, 'head'),
-- Others
(9, 'Sugar',           0.10,  0.00, 100, 0,  20, 'sachet');

-- Tables (20 tables)
INSERT INTO shop_tables (name, capacity, location) VALUES
('Table 1',  4, 'main'),    ('Table 2',  4, 'main'),
('Table 3',  4, 'main'),    ('Table 4',  2, 'main'),
('Table 5',  2, 'main'),    ('Table 6',  6, 'main'),
('Table 7',  4, 'main'),    ('Table 8',  4, 'main'),
('Table 9',  4, 'main'),    ('Table 10', 4, 'main'),
('Table 11', 4, 'terrace'), ('Table 12', 4, 'terrace'),
('Table 13', 2, 'terrace'), ('Table 14', 2, 'terrace'),
('Table 15', 6, 'terrace'), ('Table 16', 4, 'terrace'),
('Table 17', 4, 'vip'),     ('Table 18', 6, 'vip'),
('Table 19', 8, 'private'), ('Table 20', 8, 'private');

-- Staff (sample)
INSERT INTO staff (name, phone, position, daily_salary) VALUES
('Ahmed Benali',   '0661234567', 'Manager',   200.00),
('Sara Mansouri',  '0662345678', 'Barista',   150.00),
('Khalid Idrissi', '0663456789', 'Waiter',    120.00),
('Fatima Zahra',   '0664567890', 'Cashier',   130.00);

-- Expense categories
INSERT INTO expense_categories (name, icon) VALUES
('Stock Purchases', '📦'),
('Staff Salaries',  '👥'),
('Electricity',     '⚡'),
('Water Bill',      '💧'),
('Internet',        '🌐'),
('Cleaning',        '🧹'),
('Maintenance',     '🔧'),
('Miscellaneous',   '📋');
