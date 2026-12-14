-- Thumbnail & keterangan kategori artikel (sama dengan migration 2026_12_14_400000_add_category_thumbnail.php).
-- Jalankan sekali saja. Kalau kolom thumbnail/description sudah ada, lewati dua baris ALTER.

ALTER TABLE `categories` ADD COLUMN `thumbnail` VARCHAR(255) NULL;
ALTER TABLE `categories` ADD COLUMN `description` TEXT NULL;

UPDATE `categories` SET `description` = 'Langkah awal untuk mengenal Yesus dan memahami iman Kristen' WHERE `name` = 'Mengenal Yesus' AND (`description` IS NULL OR `description` = '');
UPDATE `categories` SET `description` = 'Berita dan liputan untuk mengikuti perkembangan kegiatan serta pelayanan gereja-gereja di bawah naungan GBI Gatsu' WHERE `name` = 'Gatsu News' AND (`description` IS NULL OR `description` = '');
UPDATE `categories` SET `description` = 'Bacaan harian untuk merenungkan firman Tuhan dan menemukan maknanya dalam keseharian' WHERE `name` = 'Renungan' AND (`description` IS NULL OR `description` = '');
UPDATE `categories` SET `description` = 'Pesan dan arahan gembala sidang untuk menuntun langkah iman kita' WHERE `name` = 'Pesan Gembala' AND (`description` IS NULL OR `description` = '');
UPDATE `categories` SET `description` = 'Kajian untuk mendalami Alkitab, teologi, dan doktrin Kristen' WHERE `name` = 'Teologi' AND (`description` IS NULL OR `description` = '');
UPDATE `categories` SET `description` = 'Panduan untuk menerapkan iman dalam keluarga, pekerjaan, relasi, dan pilihan sehari-hari' WHERE `name` = 'Kehidupan Kristen' AND (`description` IS NULL OR `description` = '');
UPDATE `categories` SET `description` = 'Kesaksian dan cerita kehidupan untuk menguatkan iman dan menumbuhkan pengharapan' WHERE `name` = 'Kisah Inspiratif' AND (`description` IS NULL OR `description` = '');
UPDATE `categories` SET `description` = 'Bahan belajar dan diskusi untuk bertumbuh bersama dalam komunitas' WHERE `name` = 'Komunitas' AND (`description` IS NULL OR `description` = '');

CREATE TABLE IF NOT EXISTS `category_translations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `locale` VARCHAR(10) NOT NULL,
  `name` VARCHAR(255) NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `category_translations_category_id_locale_unique` (`category_id`, `locale`),
  KEY `category_translations_category_id_index` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
