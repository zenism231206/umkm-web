-- Migration 002: ZEN COFFEE Premium Retro Redesign (Additive & Safe)
-- Does NOT drop or rename existing tables/columns. Does NOT touch existing users, products, or orders data.

USE `umkm_store`;

-- 1. Promo codes (real discounts, validated at checkout)
CREATE TABLE IF NOT EXISTS `promos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(32) NOT NULL,
  `judul` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NULL,
  `tipe_diskon` ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
  `nilai_diskon` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `min_pembelian` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `maks_diskon` DECIMAL(12,2) NULL,
  `berlaku_sampai` DATETIME NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_promos_kode` (`kode`),
  KEY `idx_promos_active` (`is_active`, `berlaku_sampai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Newsletter subscribers
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_newsletter_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Promo snapshot on orders
ALTER TABLE `orders`
  ADD COLUMN IF NOT EXISTS `promo_code` VARCHAR(32) NULL AFTER `payment_status`,
  ADD COLUMN IF NOT EXISTS `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `promo_code`;

-- 4. Seed real, active promos (idempotent)
INSERT IGNORE INTO `promos` (`kode`, `judul`, `deskripsi`, `tipe_diskon`, `nilai_diskon`, `min_pembelian`, `maks_diskon`, `berlaku_sampai`, `is_active`) VALUES
  ('ZEN10', 'Ngopi Lebih Hemat', 'Diskon 10% untuk semua menu ZEN COFFEE. Berlaku untuk transaksi minimal Rp 50.000 sebelum ongkos kirim.', 'percent', 10.00, 50000.00, 25000.00, '2027-12-31 23:59:59', 1),
  ('FIRSTBREW', 'Coba Racikan Pertama', 'Potongan langsung Rp 10.000 untuk pesanan pertamamu. Berlaku untuk transaksi minimal Rp 40.000 sebelum ongkos kirim.', 'fixed', 10000.00, 40000.00, NULL, '2027-12-31 23:59:59', 1);

-- 5. Sync tagline (non-destructive)
UPDATE `store_settings`
SET `setting_value` = 'Good Coffee. Good Mood.'
WHERE `setting_key` = 'tagline' AND `setting_value` = 'Good Coffee. Better Mood.';
