-- Tabel Events (Kegiatan Mendatang) + terjemahannya, dan menu "Page-Events" untuk hak akses.
-- Sama dengan migration database/migrations/2026_12_14_110000_create_upcoming_events_table.php.
-- Nama tabel upcoming_events karena `events` sudah dipakai tabel website lama (jangan diubah).
-- Boleh dijalankan manual di phpMyAdmin. Tabel lain tidak diubah. Aman dijalankan ulang.

CREATE TABLE IF NOT EXISTS `upcoming_events` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `event_date` date NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `upcoming_events_status_event_date_index` (`status`,`event_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `upcoming_event_translations` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id` bigint(20) UNSIGNED NOT NULL,
  `locale` varchar(10) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `upcoming_event_translations_event_id_locale_unique` (`event_id`,`locale`),
  CONSTRAINT `upcoming_event_translations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `upcoming_events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `menus` (`name`,`created_at`,`updated_at`)
SELECT 'Page-Events', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `menus` WHERE `name` = 'Page-Events');
