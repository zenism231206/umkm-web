-- Migration 001: Safe Additive Upgrade for ZEN COFFEE
-- Preserves all existing tables, columns, users, categories, products, and orders.

USE `umkm_store`;

-- 1. Extend products with editorial & customization flags (safe IF NOT EXISTS)
ALTER TABLE `products`
  ADD COLUMN IF NOT EXISTS `is_signature` TINYINT(1) NOT NULL DEFAULT 0 AFTER `gambar`,
  ADD COLUMN IF NOT EXISTS `is_best_seller` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_signature`,
  ADD COLUMN IF NOT EXISTS `allow_customization` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_best_seller`;

-- 2. Extend orders with order type, delivery fee, and payment tracking
ALTER TABLE `orders`
  ADD COLUMN IF NOT EXISTS `order_type` ENUM('dine_in', 'take_away', 'delivery') NOT NULL DEFAULT 'delivery' AFTER `alamat_pengiriman`,
  ADD COLUMN IF NOT EXISTS `delivery_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `order_type`,
  ADD COLUMN IF NOT EXISTS `payment_method` ENUM('qris', 'va_bca', 'va_mandiri', 'va_bni', 'manual') NOT NULL DEFAULT 'manual' AFTER `total_harga`,
  ADD COLUMN IF NOT EXISTS `payment_status` ENUM('unpaid', 'paid', 'expired', 'failed') NOT NULL DEFAULT 'unpaid' AFTER `payment_method`;

-- 3. Extend order_details with beverage variant & topping snapshots
ALTER TABLE `order_details`
  ADD COLUMN IF NOT EXISTS `size_option` VARCHAR(80) NULL AFTER `product_id`,
  ADD COLUMN IF NOT EXISTS `sugar_option` VARCHAR(80) NULL AFTER `size_option`,
  ADD COLUMN IF NOT EXISTS `ice_option` VARCHAR(80) NULL AFTER `sugar_option`,
  ADD COLUMN IF NOT EXISTS `toppings_json` TEXT NULL AFTER `ice_option`,
  ADD COLUMN IF NOT EXISTS `extra_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `toppings_json`;

-- 4. Product variants (Size, Sugar, Ice)
CREATE TABLE IF NOT EXISTS `product_variants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_type` ENUM('size', 'sugar', 'ice') NOT NULL,
  `nama_opsi` VARCHAR(80) NOT NULL,
  `harga_tambahan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_variant_group_name` (`group_type`, `nama_opsi`),
  KEY `idx_variant_active` (`is_active`, `group_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Toppings / Add-ons
CREATE TABLE IF NOT EXISTS `toppings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_topping` VARCHAR(80) NOT NULL,
  `harga_tambahan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_toppings_nama` (`nama_topping`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Payments table for QRIS & Virtual Account
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `payment_reference` VARCHAR(64) NOT NULL,
  `method` ENUM('qris', 'va_bca', 'va_mandiri', 'va_bni') NOT NULL,
  `va_number` VARCHAR(32) NULL,
  `qris_payload` TEXT NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `status` ENUM('pending', 'paid', 'expired', 'failed') NOT NULL DEFAULT 'pending',
  `paid_at` DATETIME NULL,
  `expires_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_ref` (`payment_reference`),
  KEY `idx_payments_order` (`order_id`),
  KEY `idx_payments_status` (`status`),
  CONSTRAINT `fk_payments_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Store settings table
CREATE TABLE IF NOT EXISTS `store_settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed ZEN COFFEE categories safely without removing existing ones
INSERT IGNORE INTO `categories` (`nama_kategori`, `deskripsi`) VALUES
  ('Coffee', 'Espresso, manual brew, dan racikan kopi susu house blend pilihan barista ZEN COFFEE.'),
  ('Non Coffee', 'Minuman cokelat craft, matcha ceremonial, dan kreasi susu segar bebas kafein.'),
  ('Tea', 'Seduhan daun teh artisan Nusantara, hojicha panggang, dan teh buah segar.'),
  ('Signature', 'Menu kurasi khas ZEN COFFEE dengan karakter rasa modern retro yang ikonik.'),
  ('Best Seller', 'Pilihan favorit pelanggan yang paling sering dipesan setiap hari.');

-- Seed default variants safely
INSERT IGNORE INTO `product_variants` (`group_type`, `nama_opsi`, `harga_tambahan`, `is_active`, `sort_order`) VALUES
  ('size', 'Regular (12 oz)', 0.00, 1, 1),
  ('size', 'Large (16 oz)', 6000.00, 1, 2),
  ('sugar', 'Normal Sugar (100%)', 0.00, 1, 1),
  ('sugar', 'Less Sugar (50%)', 0.00, 1, 2),
  ('sugar', 'No Sugar (0%)', 0.00, 1, 3),
  ('sugar', 'Extra Sweet (125%)', 2000.00, 1, 4),
  ('ice', 'Normal Ice', 0.00, 1, 1),
  ('ice', 'Less Ice', 0.00, 1, 2),
  ('ice', 'No Ice', 0.00, 1, 3),
  ('ice', 'Hot / Panas', 0.00, 1, 4);

-- Seed default toppings safely
INSERT IGNORE INTO `toppings` (`nama_topping`, `harga_tambahan`, `is_active`) VALUES
  ('Extra Espresso Shot', 7000.00, 1),
  ('Oat Milk Upgrade', 8000.00, 1),
  ('Salted Caramel Foam', 6000.00, 1),
  ('Coffee Jelly', 5000.00, 1),
  ('Whipped Cream', 5000.00, 1);

-- Seed store settings safely
INSERT IGNORE INTO `store_settings` (`setting_key`, `setting_value`) VALUES
  ('brand_name', 'ZEN COFFEE'),
  ('tagline', 'Good Coffee. Better Mood.'),
  ('store_address', 'Jl. Kemang Raya No. 48, Jakarta Selatan 12730'),
  ('store_hours', 'Senin - Minggu, 07:00 - 22:00 WIB'),
  ('store_phone', '+62 812-9000-4848'),
  ('store_email', 'hello@zencoffee.id'),
  ('delivery_fee', '10000'),
  ('instagram_url', 'https://instagram.com/zencoffee.id'),
  ('tiktok_url', 'https://tiktok.com/@zencoffee.id');
