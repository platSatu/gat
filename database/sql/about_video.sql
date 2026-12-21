-- Video opsional halaman detail Tentang Kami (sama dengan migration 2026_12_21_200000_add_video_to_about_sections.php).
ALTER TABLE `about_sections`
    ADD COLUMN `video` VARCHAR(255) NULL AFTER `background`,
    ADD COLUMN `video_url` VARCHAR(255) NULL AFTER `video`;
