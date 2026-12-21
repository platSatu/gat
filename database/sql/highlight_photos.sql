-- Foto dokumentasi highlight tanpa batas (sama dengan migration 2026_12_21_100000_create_highlight_photos_table.php).
CREATE TABLE IF NOT EXISTS `highlight_photos` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `highlight_id` BIGINT UNSIGNED NOT NULL,
  `path` VARCHAR(255) NOT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `highlight_photos_highlight_id_index` (`highlight_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
