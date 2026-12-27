-- ZEN COFFEE Database Schema
-- Engine: InnoDB | Charset: utf8mb4
-- Note: Admin account is initialized safely via setup.php using password_hash().

CREATE DATABASE IF NOT EXISTS `umkm_store`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `umkm_store`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_nama` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kategori_id` INT UNSIGNED NOT NULL,
  `nama_produk` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL,
  `stok` INT UNSIGNED NOT NULL DEFAULT 0,
  `gambar` VARCHAR(255) NULL,
  `is_signature` TINYINT(1) NOT NULL DEFAULT 0,
  `is_best_seller` TINYINT(1) NOT NULL DEFAULT 0,
  `allow_customization` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_kategori` (`kategori_id`),
  KEY `idx_products_nama` (`nama_produk`),
  KEY `idx_products_created` (`created_at`),
  CONSTRAINT `fk_products_kategori`
    FOREIGN KEY (`kategori_id`) REFERENCES `categories` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `toppings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_topping` VARCHAR(80) NOT NULL,
  `harga_tambahan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_toppings_nama` (`nama_topping`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `kode_pesanan` VARCHAR(32) NOT NULL,
  `nama_penerima` VARCHAR(120) NOT NULL,
  `no_telepon` VARCHAR(30) NOT NULL,
  `alamat_pengiriman` TEXT NOT NULL,
  `order_type` ENUM('dine_in', 'take_away', 'delivery') NOT NULL DEFAULT 'delivery',
  `delivery_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `catatan` TEXT NULL,
  `total_harga` DECIMAL(14,2) NOT NULL,
  `payment_method` ENUM('qris', 'va_bca', 'va_mandiri', 'va_bni', 'manual') NOT NULL DEFAULT 'manual',
  `payment_status` ENUM('unpaid', 'paid', 'expired', 'failed') NOT NULL DEFAULT 'unpaid',
  `status` ENUM('pending', 'diproses', 'dikirim', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_kode` (`kode_pesanan`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_created` (`created_at`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_details` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `size_option` VARCHAR(80) NULL,
  `sugar_option` VARCHAR(80) NULL,
  `ice_option` VARCHAR(80) NULL,
  `toppings_json` TEXT NULL,
  `extra_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `jumlah` INT UNSIGNED NOT NULL,
  `harga_satuan` DECIMAL(12,2) NOT NULL,
  `subtotal` DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_details_order` (`order_id`),
  KEY `idx_order_details_product` (`product_id`),
  CONSTRAINT `fk_order_details_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_order_details_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `store_settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `categories` (`nama_kategori`, `deskripsi`) VALUES
  ('Coffee', 'Espresso, manual brew, dan racikan kopi susu house blend pilihan barista ZEN COFFEE.'),
  ('Non Coffee', 'Minuman cokelat craft, matcha ceremonial, dan kreasi susu segar bebas kafein.'),
  ('Tea', 'Seduhan daun teh artisan Nusantara, hojicha panggang, dan teh buah segar.'),
  ('Signature', 'Menu kurasi khas ZEN COFFEE dengan karakter rasa modern retro yang ikonik.'),
  ('Best Seller', 'Pilihan favorit pelanggan yang paling sering dipesan setiap hari.');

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

INSERT IGNORE INTO `toppings` (`nama_topping`, `harga_tambahan`, `is_active`) VALUES
  ('Extra Espresso Shot', 7000.00, 1),
  ('Oat Milk Upgrade', 8000.00, 1),
  ('Salted Caramel Foam', 6000.00, 1),
  ('Coffee Jelly', 5000.00, 1),
  ('Whipped Cream', 5000.00, 1);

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
