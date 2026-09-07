-- ═══════════════════════════════════════════════════════════
-- Flower Stock & Freshness Tracking System
-- Database: flower_stock_system
-- ═══════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS flower_stock_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE flower_stock_system;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS purchase_order_items;
DROP TABLE IF EXISTS purchase_orders;
DROP TABLE IF EXISTS wastage;
DROP TABLE IF EXISTS inventory_transactions;
DROP TABLE IF EXISTS batches;
DROP TABLE IF EXISTS flowers;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS settings;
SET FOREIGN_KEY_CHECKS = 1;

-- ── users ──
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── categories ──
CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL,
  description TEXT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── suppliers ──
CREATE TABLE suppliers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_name VARCHAR(150) NOT NULL,
  contact_person VARCHAR(100) NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  address TEXT NULL,
  lead_time_days INT UNSIGNED NOT NULL DEFAULT 2,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── flowers ──
CREATE TABLE flowers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  flower_name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  image VARCHAR(255) NULL,
  shelf_life_days INT UNSIGNED NOT NULL DEFAULT 7,
  recommended_temperature VARCHAR(50) NULL,
  minimum_stock INT UNSIGNED NOT NULL DEFAULT 20,
  maximum_stock INT UNSIGNED NOT NULL DEFAULT 200,
  purchase_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  selling_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_flowers_category FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- ── batches ──
CREATE TABLE batches (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  flower_id INT UNSIGNED NOT NULL,
  supplier_id INT UNSIGNED NOT NULL,
  batch_number VARCHAR(50) NOT NULL UNIQUE,
  received_date DATE NOT NULL,
  expiry_date DATE NOT NULL,
  quantity_received INT UNSIGNED NOT NULL,
  quantity_remaining INT NOT NULL DEFAULT 0,
  unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  status ENUM('active','expiring','critical','expired','depleted') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_batches_flower FOREIGN KEY (flower_id) REFERENCES flowers(id),
  CONSTRAINT fk_batches_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  INDEX idx_batches_expiry (expiry_date),
  INDEX idx_batches_status (status),
  INDEX idx_batches_flower (flower_id)
) ENGINE=InnoDB;

-- ── inventory_transactions ──
CREATE TABLE inventory_transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  flower_id INT UNSIGNED NOT NULL,
  batch_id INT UNSIGNED NULL,
  transaction_type ENUM('STOCK_IN','STOCK_OUT','ADJUSTMENT','WASTAGE') NOT NULL,
  quantity INT NOT NULL,
  reference VARCHAR(100) NULL,
  notes TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tx_flower FOREIGN KEY (flower_id) REFERENCES flowers(id),
  CONSTRAINT fk_tx_batch FOREIGN KEY (batch_id) REFERENCES batches(id),
  CONSTRAINT fk_tx_user FOREIGN KEY (created_by) REFERENCES users(id),
  INDEX idx_tx_type (transaction_type),
  INDEX idx_tx_date (created_at)
) ENGINE=InnoDB;

-- ── wastage ──
CREATE TABLE wastage (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  flower_id INT UNSIGNED NOT NULL,
  batch_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  reason ENUM('Expired','Wilted','Damaged','Over-stocked','Customer Return','Other') NOT NULL,
  unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  notes TEXT NULL,
  recorded_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_waste_flower FOREIGN KEY (flower_id) REFERENCES flowers(id),
  CONSTRAINT fk_waste_batch FOREIGN KEY (batch_id) REFERENCES batches(id),
  CONSTRAINT fk_waste_user FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ── purchase_orders ──
CREATE TABLE purchase_orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_id INT UNSIGNED NOT NULL,
  order_number VARCHAR(50) NOT NULL UNIQUE,
  order_date DATE NOT NULL,
  expected_date DATE NULL,
  status ENUM('Draft','Ordered','Partially Received','Received','Cancelled') NOT NULL DEFAULT 'Draft',
  total_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_po_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  CONSTRAINT fk_po_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ── purchase_order_items ──
CREATE TABLE purchase_order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_order_id INT UNSIGNED NOT NULL,
  flower_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT fk_poi_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_poi_flower FOREIGN KEY (flower_id) REFERENCES flowers(id)
) ENGINE=InnoDB;

-- ── settings ──
CREATE TABLE settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT NULL
) ENGINE=InnoDB;

-- ═══════════════════════════════════════════════════════════
-- DEMO DATA
-- ═══════════════════════════════════════════════════════════

-- Users (password: admin123 / staff123)
INSERT INTO users (name, email, password, role, status, created_at) VALUES
('Admin Manager', 'admin@flowerstock.com', '$2y$10$30Mpxf1QX91RHggQXZudIOGEIvY8mAQova6hFNn1DL.GlDDFD7Q9G', 'admin', 'active', '2026-01-15 09:00:00'),
('Sarah Chen', 'staff@flowerstock.com', '$2y$10$Piv5pmFjnOzZAyBikEywuOXrvvSU3GkC283lOpkZNiu8vvW4jzp8C', 'staff', 'active', '2026-02-01 10:00:00'),
('Ahmad Rahman', 'ahmad@flowerstock.com', '$2y$10$Piv5pmFjnOzZAyBikEywuOXrvvSU3GkC283lOpkZNiu8vvW4jzp8C', 'staff', 'active', '2026-03-10 11:00:00');

-- Categories
INSERT INTO categories (category_name, description, status) VALUES
('Roses', 'Classic rose varieties for bouquets and arrangements', 'active'),
('Tulips', 'Seasonal tulips in various colours', 'active'),
('Lilies', 'Oriental and Asiatic lilies', 'active'),
('Sunflowers', 'Bright sunflowers for cheerful arrangements', 'active'),
('Seasonal', 'Seasonal specialty flowers', 'active'),
('Filler Flowers', 'Baby''s breath, greenery and filler blooms', 'active');

-- Suppliers
INSERT INTO suppliers (supplier_name, contact_person, phone, email, address, lead_time_days, status, created_at) VALUES
('Cameron Highlands Farm', 'Lim Wei Ming', '012-3456789', 'orders@cameronfarm.my', 'Lot 12, Brinchang, Cameron Highlands, Pahang', 2, 'active', '2026-01-10 08:00:00'),
('KL Fresh Blooms', 'Priya Kumar', '013-9876543', 'priya@klfreshblooms.com', '45 Jalan Ampang, Kuala Lumpur', 1, 'active', '2026-01-12 09:00:00'),
('Johor Flora Supply', 'Tan Ah Kow', '016-5551234', 'sales@johorflora.my', '88 Jalan Tebrau, Johor Bahru', 3, 'active', '2026-01-20 10:00:00'),
('Penang Petal Co.', 'Nurul Hassan', '017-2223344', 'hello@penangpetal.com', '12 Lebuh Carnarvon, Georgetown, Penang', 2, 'active', '2026-02-05 08:30:00');

-- Flowers
INSERT INTO flowers (category_id, flower_name, description, shelf_life_days, recommended_temperature, minimum_stock, maximum_stock, purchase_price, selling_price, status, created_at) VALUES
(1, 'Rose', 'Premium red and mixed colour roses', 7, '2–5°C', 50, 300, 2.50, 5.00, 'active', '2026-01-15 10:00:00'),
(2, 'Tulip', 'Dutch-style tulips in assorted colours', 5, '1–4°C', 30, 200, 1.80, 4.50, 'active', '2026-01-15 10:05:00'),
(3, 'Lily', 'Oriental lilies with strong fragrance', 8, '2–5°C', 20, 150, 3.50, 8.00, 'active', '2026-01-15 10:10:00'),
(4, 'Sunflower', 'Large-head sunflowers', 6, '4–8°C', 25, 180, 2.00, 4.00, 'active', '2026-01-16 09:00:00'),
(1, 'Carnation', 'Long-lasting carnations for arrangements', 10, '2–5°C', 40, 250, 1.20, 2.80, 'active', '2026-01-16 09:15:00'),
(6, 'Baby''s Breath', 'Delicate filler flowers (Gypsophila)', 9, '2–6°C', 30, 200, 1.50, 3.50, 'active', '2026-01-17 10:00:00'),
(5, 'Orchid', 'Phalaenopsis and dendrobium orchids', 14, '15–25°C', 15, 80, 8.00, 18.00, 'active', '2026-01-18 11:00:00'),
(5, 'Chrysanthemum', 'Spray chrysanthemums for volume', 10, '2–5°C', 35, 220, 1.00, 2.50, 'active', '2026-01-18 11:30:00');

-- Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('shop_name', 'Bloom & Stem Florist'),
('shop_address', '28 Jalan Bukit Bintang, Kuala Lumpur'),
('shop_phone', '03-2142-8800'),
('shop_email', 'hello@bloomstem.my'),
('currency', 'RM'),
('freshness_fresh_days', '3'),
('freshness_expiring_days', '2'),
('freshness_critical_days', '1'),
('default_safety_stock_days', '1'),
('low_stock_notify', '1');

-- ── Batches (dates relative to 2026-09-04) ──
-- Fresh: expiry far out
-- Expiring: 2–3 days
-- Critical: 0–1 day
-- Expired: past

INSERT INTO batches (flower_id, supplier_id, batch_number, received_date, expiry_date, quantity_received, quantity_remaining, unit_cost, status, created_at) VALUES
-- Rose batches
(1, 1, 'R-2026-001', '2026-08-28', '2026-09-04', 80, 15, 2.50, 'critical', '2026-08-28 08:00:00'),
(1, 1, 'R-2026-002', '2026-08-30', '2026-09-06', 100, 55, 2.50, 'expiring', '2026-08-30 09:00:00'),
(1, 2, 'R-2026-003', '2026-09-01', '2026-09-08', 120, 100, 2.40, 'active', '2026-09-01 08:30:00'),
-- Tulip
(2, 2, 'T-2026-001', '2026-08-29', '2026-09-03', 60, 10, 1.80, 'expired', '2026-08-29 10:00:00'),
(2, 2, 'T-2026-002', '2026-09-01', '2026-09-06', 80, 60, 1.80, 'expiring', '2026-09-01 09:00:00'),
(2, 4, 'T-2026-003', '2026-09-03', '2026-09-08', 50, 50, 1.75, 'active', '2026-09-03 08:00:00'),
-- Lily
(3, 1, 'L-2026-001', '2026-08-27', '2026-09-04', 40, 8, 3.50, 'critical', '2026-08-27 11:00:00'),
(3, 3, 'L-2026-002', '2026-09-02', '2026-09-10', 50, 45, 3.40, 'active', '2026-09-02 10:00:00'),
-- Sunflower
(4, 3, 'S-2026-001', '2026-08-31', '2026-09-06', 70, 40, 2.00, 'expiring', '2026-08-31 09:00:00'),
(4, 3, 'S-2026-002', '2026-09-03', '2026-09-09', 60, 60, 2.00, 'active', '2026-09-03 10:00:00'),
-- Carnation
(5, 1, 'C-2026-001', '2026-08-26', '2026-09-05', 90, 30, 1.20, 'expiring', '2026-08-26 08:00:00'),
(5, 4, 'C-2026-002', '2026-09-01', '2026-09-11', 100, 90, 1.15, 'active', '2026-09-01 11:00:00'),
-- Baby's Breath
(6, 2, 'B-2026-001', '2026-08-28', '2026-09-06', 50, 20, 1.50, 'expiring', '2026-08-28 12:00:00'),
(6, 2, 'B-2026-002', '2026-09-02', '2026-09-11', 60, 55, 1.50, 'active', '2026-09-02 09:30:00'),
-- Orchid
(7, 4, 'O-2026-001', '2026-08-20', '2026-09-03', 25, 5, 8.00, 'expired', '2026-08-20 10:00:00'),
(7, 4, 'O-2026-002', '2026-09-01', '2026-09-15', 30, 28, 7.80, 'active', '2026-09-01 14:00:00'),
-- Chrysanthemum
(8, 3, 'H-2026-001', '2026-08-25', '2026-09-04', 80, 12, 1.00, 'critical', '2026-08-25 09:00:00'),
(8, 1, 'H-2026-002', '2026-09-02', '2026-09-12', 100, 85, 0.95, 'active', '2026-09-02 08:00:00'),
-- Depleted example
(1, 1, 'R-2026-000', '2026-08-20', '2026-08-27', 50, 0, 2.50, 'depleted', '2026-08-20 08:00:00');

-- Inventory transactions (stock in for each batch + some outs + wastage)
INSERT INTO inventory_transactions (flower_id, batch_id, transaction_type, quantity, reference, notes, created_by, created_at) VALUES
-- Stock Ins
(1, 1, 'STOCK_IN', 80, 'R-2026-001', 'Initial delivery', 1, '2026-08-28 08:00:00'),
(1, 2, 'STOCK_IN', 100, 'R-2026-002', 'Restock', 1, '2026-08-30 09:00:00'),
(1, 3, 'STOCK_IN', 120, 'R-2026-003', 'Weekly order', 1, '2026-09-01 08:30:00'),
(2, 4, 'STOCK_IN', 60, 'T-2026-001', 'Tulip delivery', 1, '2026-08-29 10:00:00'),
(2, 5, 'STOCK_IN', 80, 'T-2026-002', 'Restock', 2, '2026-09-01 09:00:00'),
(2, 6, 'STOCK_IN', 50, 'T-2026-003', 'Fresh arrival', 2, '2026-09-03 08:00:00'),
(3, 7, 'STOCK_IN', 40, 'L-2026-001', 'Lily batch', 1, '2026-08-27 11:00:00'),
(3, 8, 'STOCK_IN', 50, 'L-2026-002', 'Johor supply', 1, '2026-09-02 10:00:00'),
(4, 9, 'STOCK_IN', 70, 'S-2026-001', 'Sunflower order', 1, '2026-08-31 09:00:00'),
(4, 10, 'STOCK_IN', 60, 'S-2026-002', 'Restock', 2, '2026-09-03 10:00:00'),
(5, 11, 'STOCK_IN', 90, 'C-2026-001', 'Carnation delivery', 1, '2026-08-26 08:00:00'),
(5, 12, 'STOCK_IN', 100, 'C-2026-002', 'Penang supply', 1, '2026-09-01 11:00:00'),
(6, 13, 'STOCK_IN', 50, 'B-2026-001', 'Filler stock', 2, '2026-08-28 12:00:00'),
(6, 14, 'STOCK_IN', 60, 'B-2026-002', 'Restock', 2, '2026-09-02 09:30:00'),
(7, 15, 'STOCK_IN', 25, 'O-2026-001', 'Orchid premium', 1, '2026-08-20 10:00:00'),
(7, 16, 'STOCK_IN', 30, 'O-2026-002', 'Fresh orchids', 1, '2026-09-01 14:00:00'),
(8, 17, 'STOCK_IN', 80, 'H-2026-001', 'Chrysanthemum', 1, '2026-08-25 09:00:00'),
(8, 18, 'STOCK_IN', 100, 'H-2026-002', 'Restock', 1, '2026-09-02 08:00:00'),
(1, 19, 'STOCK_IN', 50, 'R-2026-000', 'Early batch', 1, '2026-08-20 08:00:00'),
-- Stock Outs (FEFO simulation)
(1, 1, 'STOCK_OUT', 40, 'OUT-R-2026-001', 'Wedding order', 2, '2026-08-29 14:00:00'),
(1, 1, 'STOCK_OUT', 20, 'OUT-R-2026-001', 'Retail sales', 2, '2026-09-01 16:00:00'),
(1, 2, 'STOCK_OUT', 30, 'OUT-R-2026-002', 'Corporate event', 2, '2026-09-02 11:00:00'),
(1, 2, 'STOCK_OUT', 15, 'OUT-R-2026-002', 'Walk-in sales', 3, '2026-09-03 15:00:00'),
(1, 3, 'STOCK_OUT', 20, 'OUT-R-2026-003', 'Bouquet orders', 2, '2026-09-03 17:00:00'),
(2, 4, 'STOCK_OUT', 35, 'OUT-T-2026-001', 'Retail', 2, '2026-08-30 12:00:00'),
(2, 4, 'STOCK_OUT', 10, 'OUT-T-2026-001', 'Arrangement', 2, '2026-09-01 10:00:00'),
(2, 5, 'STOCK_OUT', 20, 'OUT-T-2026-002', 'Event order', 3, '2026-09-02 14:00:00'),
(3, 7, 'STOCK_OUT', 25, 'OUT-L-2026-001', 'Funeral arrangement', 2, '2026-08-29 09:00:00'),
(3, 8, 'STOCK_OUT', 5, 'OUT-L-2026-002', 'Retail', 2, '2026-09-03 11:00:00'),
(4, 9, 'STOCK_OUT', 25, 'OUT-S-2026-001', 'Market stall', 3, '2026-09-01 08:00:00'),
(5, 11, 'STOCK_OUT', 40, 'OUT-C-2026-001', 'Bulk order', 2, '2026-08-28 13:00:00'),
(5, 11, 'STOCK_OUT', 15, 'OUT-C-2026-001', 'Retail', 2, '2026-09-01 15:00:00'),
(5, 12, 'STOCK_OUT', 10, 'OUT-C-2026-002', 'Arrangement', 3, '2026-09-02 16:00:00'),
(6, 13, 'STOCK_OUT', 25, 'OUT-B-2026-001', 'Filler for bouquets', 2, '2026-08-30 10:00:00'),
(6, 14, 'STOCK_OUT', 5, 'OUT-B-2026-002', 'Retail', 2, '2026-09-03 12:00:00'),
(7, 15, 'STOCK_OUT', 12, 'OUT-O-2026-001', 'Premium gift', 1, '2026-08-25 14:00:00'),
(7, 16, 'STOCK_OUT', 2, 'OUT-O-2026-002', 'Retail', 2, '2026-09-02 15:00:00'),
(8, 17, 'STOCK_OUT', 50, 'OUT-H-2026-001', 'Temple order', 2, '2026-08-28 08:00:00'),
(8, 18, 'STOCK_OUT', 15, 'OUT-H-2026-002', 'Retail', 3, '2026-09-03 09:00:00'),
(1, 19, 'STOCK_OUT', 45, 'OUT-R-2026-000', 'Sold out batch', 2, '2026-08-25 18:00:00'),
-- Wastage transactions
(1, 1, 'WASTAGE', 5, 'WASTE-R-2026-001', 'Wilted', 2, '2026-09-03 08:00:00'),
(2, 4, 'WASTAGE', 5, 'WASTE-T-2026-001', 'Expired', 2, '2026-09-03 09:00:00'),
(3, 7, 'WASTAGE', 7, 'WASTE-L-2026-001', 'Wilted', 1, '2026-09-02 10:00:00'),
(4, 9, 'WASTAGE', 5, 'WASTE-S-2026-001', 'Damaged', 2, '2026-09-02 11:00:00'),
(5, 11, 'WASTAGE', 5, 'WASTE-C-2026-001', 'Over-stocked', 1, '2026-09-01 12:00:00'),
(6, 13, 'WASTAGE', 5, 'WASTE-B-2026-001', 'Wilted', 2, '2026-09-03 08:30:00'),
(7, 15, 'WASTAGE', 8, 'WASTE-O-2026-001', 'Expired', 1, '2026-09-03 10:00:00'),
(8, 17, 'WASTAGE', 18, 'WASTE-H-2026-001', 'Wilted', 2, '2026-09-03 07:00:00'),
(1, 19, 'WASTAGE', 5, 'WASTE-R-2026-000', 'Expired', 1, '2026-08-27 08:00:00');

-- Wastage records
INSERT INTO wastage (flower_id, batch_id, quantity, reason, unit_cost, total_cost, notes, recorded_by, created_at) VALUES
(1, 1, 5, 'Wilted', 2.50, 12.50, 'Petals browning', 2, '2026-09-03 08:00:00'),
(2, 4, 5, 'Expired', 1.80, 9.00, 'Past expiry', 2, '2026-09-03 09:00:00'),
(3, 7, 7, 'Wilted', 3.50, 24.50, 'Stem soft', 1, '2026-09-02 10:00:00'),
(4, 9, 5, 'Damaged', 2.00, 10.00, 'Broken heads in transit', 2, '2026-09-02 11:00:00'),
(5, 11, 5, 'Over-stocked', 1.20, 6.00, 'Excess inventory cull', 1, '2026-09-01 12:00:00'),
(6, 13, 5, 'Wilted', 1.50, 7.50, 'Dried out', 2, '2026-09-03 08:30:00'),
(7, 15, 8, 'Expired', 8.00, 64.00, 'Past shelf life', 1, '2026-09-03 10:00:00'),
(8, 17, 18, 'Wilted', 1.00, 18.00, 'Bulk wilt', 2, '2026-09-03 07:00:00'),
(1, 19, 5, 'Expired', 2.50, 12.50, 'End of batch', 1, '2026-08-27 08:00:00'),
(2, 5, 3, 'Customer Return', 1.80, 5.40, 'Returned wilted', 3, '2026-09-02 16:00:00'),
(4, 9, 4, 'Other', 2.00, 8.00, 'Quality reject', 2, '2026-09-01 14:00:00');

-- Purchase Orders
INSERT INTO purchase_orders (supplier_id, order_number, order_date, expected_date, status, total_cost, created_by, created_at) VALUES
(1, 'PO-2026-0001', '2026-08-25', '2026-08-28', 'Received', 450.00, 1, '2026-08-25 09:00:00'),
(2, 'PO-2026-0002', '2026-08-28', '2026-08-30', 'Received', 288.00, 1, '2026-08-28 10:00:00'),
(3, 'PO-2026-0003', '2026-09-01', '2026-09-04', 'Ordered', 340.00, 1, '2026-09-01 11:00:00'),
(1, 'PO-2026-0004', '2026-09-03', '2026-09-05', 'Draft', 0.00, 1, '2026-09-03 15:00:00');

INSERT INTO purchase_order_items (purchase_order_id, flower_id, quantity, unit_cost, subtotal) VALUES
(1, 1, 100, 2.50, 250.00),
(1, 5, 100, 1.20, 120.00),
(1, 3, 20, 3.50, 70.00),
(1, 8, 10, 1.00, 10.00),
(2, 2, 80, 1.80, 144.00),
(2, 6, 60, 1.50, 90.00),
(2, 7, 7, 8.00, 56.00),
(3, 4, 70, 2.00, 140.00),
(3, 8, 100, 0.95, 95.00),
(3, 3, 30, 3.50, 105.00);

-- Done
SELECT 'Database flower_stock_system created successfully' AS message;
