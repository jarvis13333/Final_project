-- Migration: online customer orders + FEFO allocations
-- Safe to run on an existing flower_stock_system database.

USE flower_stock_system;

CREATE TABLE IF NOT EXISTS customer_orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(50) NOT NULL UNIQUE,
  customer_name VARCHAR(120) NOT NULL,
  customer_phone VARCHAR(40) NOT NULL,
  customer_email VARCHAR(150) NULL,
  recipient_name VARCHAR(120) NOT NULL,
  recipient_phone VARCHAR(40) NULL,
  recipient_address TEXT NOT NULL,
  gift_message TEXT NULL,
  status ENUM('pending','confirmed','preparing','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'pending',
  delivery_status ENUM('unscheduled','scheduled','assigned','in_transit','delivered') NOT NULL DEFAULT 'unscheduled',
  delivery_notes TEXT NULL,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  stock_allocated TINYINT(1) NOT NULL DEFAULT 0,
  confirmed_at DATETIME NULL,
  confirmed_by INT UNSIGNED NULL,
  cancelled_at DATETIME NULL,
  cancelled_by INT UNSIGNED NULL,
  cancel_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_co_confirmed_by FOREIGN KEY (confirmed_by) REFERENCES users(id),
  CONSTRAINT fk_co_cancelled_by FOREIGN KEY (cancelled_by) REFERENCES users(id),
  INDEX idx_co_status (status),
  INDEX idx_co_created (created_at),
  INDEX idx_co_phone (customer_phone)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  flower_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  batch_id INT UNSIGNED NULL,
  CONSTRAINT fk_coi_order FOREIGN KEY (order_id) REFERENCES customer_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_coi_flower FOREIGN KEY (flower_id) REFERENCES flowers(id),
  CONSTRAINT fk_coi_batch FOREIGN KEY (batch_id) REFERENCES batches(id),
  INDEX idx_coi_order (order_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_order_allocations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_item_id INT UNSIGNED NOT NULL,
  batch_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  inventory_transaction_id INT UNSIGNED NULL,
  CONSTRAINT fk_coa_item FOREIGN KEY (order_item_id) REFERENCES customer_order_items(id) ON DELETE CASCADE,
  CONSTRAINT fk_coa_batch FOREIGN KEY (batch_id) REFERENCES batches(id),
  CONSTRAINT fk_coa_tx FOREIGN KEY (inventory_transaction_id) REFERENCES inventory_transactions(id),
  INDEX idx_coa_item (order_item_id)
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES
  ('storefront_highlight_expiring', '1')
ON DUPLICATE KEY UPDATE setting_key = setting_key;
