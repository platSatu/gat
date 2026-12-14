<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pelayanan (halaman /pelayanan dan /pelayanan/{slug}, admin: menu Pelayanan) — tabel BARU milik v2.
 *
 *   ministry_pages              : nama, slug, slogan, teks singkat, isi lengkap, foto, latar, video, tombol, urutan, status
 *   ministry_page_translations  : versi bahasa lain
 *
 * Kalau nama tabel ternyata sudah dipakai tabel lain (mis. dari website lama), migration BERHENTI dengan pesan,
 * tabel itu tidak diubah. Isi awal: Graha Bina Asuh & Menara Doa SICC (teks yang sebelumnya tertulis di kode).
 * Jalankan HANYA file ini:
 *   php artisan migrate --path=database/migrations/2026_12_14_200000_create_ministry_pages_table.php
 * Atau manual lewat phpMyAdmin: database/sql/ministry_pages.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['ministry_pages' => 'slug', 'ministry_page_translations' => 'ministry_page_id'] as $tabel => $kolom) {
            if (Schema::hasTable($tabel) && ! Schema::hasColumn($tabel, $kolom)) {
                throw new RuntimeException("Tabel `$tabel` sudah ada dan bukan milik fitur Pelayanan. Tidak ada yang diubah.");
            }
        }

        $now = now();

        if (! Schema::hasTable('ministry_pages')) {
            Schema::create('ministry_pages', function (Blueprint $table) {
                $table->id();
                $table->string('name');                        // judul, mis. "Panti Werda - Graha Bina Asuh"
                $table->string('slug')->unique();             // alamat /pelayanan/{slug}
                $table->string('tagline')->nullable();         // slogan besar di halaman daftar Pelayanan
                $table->text('excerpt')->nullable();           // teks singkat di halaman daftar
                $table->longText('description')->nullable();   // isi lengkap halaman detail (HTML editor)
                $table->string('image')->nullable();           // foto / poster video
                $table->string('background')->nullable();      // foto latar halaman detail
                $table->string('video')->nullable();           // file video yang diunggah (uploads/pelayanan/...)
                $table->string('video_url')->nullable();       // atau link YouTube / Vimeo / .mp4
                $table->string('button_text')->nullable();     // kosong = "Jelajahi Pelayanan Kami"
                $table->string('link')->nullable();            // kosong = halaman daftar Pelayanan
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('status')->default(true);
                $table->timestamps();
            });

            $graha = <<<'HTML'
<p>Rumah Kedua yang Penuh Kasih. Ketika seseorang yang Anda kasihi membutuhkan tempat untuk merasa dicintai, tempat untuk pulih dan hidup dengan tenang, kami rindu Anda teringat satu nama: Graha Bina Asuh. Kami percaya bahwa kasih Tuhan nyata saat kita peduli pada sesama. Di Graha Bina Asuh, kami melayani:</p>
<ul><li>Orang tua yang membutuhkan pendampingan dan perhatian khusus</li><li>Anak-anak yang kehilangan orang tua dan butuh kasih sayang untuk bertumbuh</li></ul>
<p>Kami menghadirkan:</p>
<ul><li>Lingkungan yang hangat dan penuh pengertian</li><li>Pendampingan yang tulus dan menyeluruh</li><li>Suasana yang menumbuhkan damai dan harapan akan masa depan</li></ul>
<p>Mari bersama, kita hadirkan harapan baru, langkah baru, dan semangat baru bagi mereka yang membutuhkan.</p>
HTML;

            DB::table('ministry_pages')->insert([
                [
                    'name' => 'Panti Werda - Graha Bina Asuh', 'slug' => 'graha-bina-asuh',
                    'tagline' => 'Rumah kedua yang penuh kasih.',
                    'excerpt' => 'Ketika seseorang yang Anda kasihi membutuhkan tempat untuk merasa dicintai, pulih, dan hidup dengan tenang, Graha Bina Asuh hadir mendampingi orang tua dan anak-anak dengan lingkungan yang hangat dan pendampingan yang tulus.',
                    'description' => $graha, 'image' => 'images/pelayanan/graha-bina-asuh.jpg', 'background' => 'images/about/berakar.jpg',
                    'video' => null, 'video_url' => null, 'button_text' => null, 'link' => null,
                    'sort_order' => 1, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'name' => 'Menara Doa SICC', 'slug' => 'menara-doa-sicc',
                    'tagline' => 'Doa, pujian, dan penyembahan siang dan malam.',
                    'excerpt' => 'Menara Doa menjadi tempat jemaat berkumpul untuk berdoa, memuji, dan menyembah Tuhan dalam kesatuan, sebagai bagian dari panggilan Merestorasi Pondok Daud.',
                    'description' => null, 'image' => 'images/pelayanan/menara-doa-sicc.jpg', 'background' => 'images/about/berakar.jpg',
                    'video' => null, 'video_url' => null, 'button_text' => null, 'link' => null,
                    'sort_order' => 2, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                ],
            ]);
        }

        if (! Schema::hasTable('ministry_page_translations')) {
            Schema::create('ministry_page_translations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ministry_page_id')->constrained('ministry_pages')->cascadeOnDelete();
                $table->string('locale', 10);
                $table->string('name')->nullable();
                $table->string('tagline')->nullable();
                $table->text('excerpt')->nullable();
                $table->longText('description')->nullable();
                $table->string('button_text')->nullable();
                $table->timestamps();
                $table->unique(['ministry_page_id', 'locale']);
            });
        }

        if (Schema::hasTable('menus') && ! DB::table('menus')->where('name', 'Page-Pelayanan')->exists()) {
            DB::table('menus')->insert(['name' => 'Page-Pelayanan', 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ministry_page_translations');
        Schema::dropIfExists('ministry_pages');
    }
};
