<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Video opsional untuk halaman detail Tentang Kami (/tentang/{slug}): tombol "Tonton Selengkapnya" -> popup video.
 *   video     = file video yang diunggah (path di public, mis. uploads/about/x.mp4)
 *   video_url = link YouTube / Vimeo / .mp4 (dipakai kalau tidak ada file)
 * Jalankan HANYA file ini:
 *   php artisan migrate --path=database/migrations/2026_12_21_200000_add_video_to_about_sections.php --force
 * Atau manual lewat phpMyAdmin: database/sql/about_video.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('about_sections')) {
            return;
        }

        Schema::table('about_sections', function (Blueprint $table) {
            if (! Schema::hasColumn('about_sections', 'video')) {
                $table->string('video')->nullable()->after('background');
            }
            if (! Schema::hasColumn('about_sections', 'video_url')) {
                $table->string('video_url')->nullable()->after('video');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('about_sections')) {
            return;
        }

        Schema::table('about_sections', function (Blueprint $table) {
            foreach (['video_url', 'video'] as $kolom) {
                if (Schema::hasColumn('about_sections', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
