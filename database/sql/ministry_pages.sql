-- Tabel Pelayanan (halaman /pelayanan & /pelayanan/{slug}) + terjemahannya, isi awal, dan menu "Page-Pelayanan".
-- Sama dengan migration database/migrations/2026_12_14_200000_create_ministry_pages_table.php.
-- Boleh dijalankan manual di phpMyAdmin. Tabel lain tidak diubah.
-- Jalankan SEKALI saja (bagian INSERT pelayanan akan gagal kalau slug sudah ada).

CREATE TABLE IF NOT EXISTS `ministry_pages` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `excerpt` text DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `background` varchar(255) DEFAULT NULL,
  `video` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `button_text` varchar(255) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ministry_pages_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ministry_page_translations` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ministry_page_id` bigint(20) UNSIGNED NOT NULL,
  `locale` varchar(10) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `excerpt` text DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `button_text` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ministry_page_translations_ministry_page_id_locale_unique` (`ministry_page_id`,`locale`),
  CONSTRAINT `ministry_page_translations_ministry_page_id_foreign` FOREIGN KEY (`ministry_page_id`) REFERENCES `ministry_pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ministry_pages` (`name`,`slug`,`tagline`,`excerpt`,`description`,`image`,`background`,`sort_order`,`status`,`created_at`,`updated_at`) VALUES
('Panti Werda - Graha Bina Asuh','graha-bina-asuh','Rumah kedua yang penuh kasih.',
 'Ketika seseorang yang Anda kasihi membutuhkan tempat untuk merasa dicintai, pulih, dan hidup dengan tenang, Graha Bina Asuh hadir mendampingi orang tua dan anak-anak dengan lingkungan yang hangat dan pendampingan yang tulus.',
 '<p>Rumah Kedua yang Penuh Kasih. Ketika seseorang yang Anda kasihi membutuhkan tempat untuk merasa dicintai, tempat untuk pulih dan hidup dengan tenang, kami rindu Anda teringat satu nama: Graha Bina Asuh. Kami percaya bahwa kasih Tuhan nyata saat kita peduli pada sesama. Di Graha Bina Asuh, kami melayani:</p><ul><li>Orang tua yang membutuhkan pendampingan dan perhatian khusus</li><li>Anak-anak yang kehilangan orang tua dan butuh kasih sayang untuk bertumbuh</li></ul><p>Kami menghadirkan:</p><ul><li>Lingkungan yang hangat dan penuh pengertian</li><li>Pendampingan yang tulus dan menyeluruh</li><li>Suasana yang menumbuhkan damai dan harapan akan masa depan</li></ul><p>Mari bersama, kita hadirkan harapan baru, langkah baru, dan semangat baru bagi mereka yang membutuhkan.</p>',
 'images/pelayanan/graha-bina-asuh.jpg','images/about/berakar.jpg',1,1,NOW(),NOW()),
('Menara Doa SICC','menara-doa-sicc','Doa, pujian, dan penyembahan siang dan malam.',
 'Menara Doa menjadi tempat jemaat berkumpul untuk berdoa, memuji, dan menyembah Tuhan dalam kesatuan, sebagai bagian dari panggilan Merestorasi Pondok Daud.',
 NULL,'images/pelayanan/menara-doa-sicc.jpg','images/about/berakar.jpg',2,1,NOW(),NOW());

INSERT INTO `menus` (`name`,`created_at`,`updated_at`)
SELECT 'Page-Pelayanan', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `menus` WHERE `name` = 'Page-Pelayanan');
