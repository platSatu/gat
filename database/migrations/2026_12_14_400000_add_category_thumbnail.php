<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Thumbnail & keterangan kategori artikel (halaman "Semua Kategori" dan slider Kategori di /pengajaran/artikel).
 *
 *   categories             : + kolom `thumbnail` (gambar dari admin) dan `description` (teks singkat di kartu), keduanya boleh kosong
 *   category_translations  : nama & keterangan kategori dalam bahasa lain (tabel BARU)
 *
 * Tabel `categories` dari database lama hanya DITAMBAH kolom (tidak ada yang diubah/dihapus).
 * Keterangan 8 kategori dari desain Figma langsung diisi kalau namanya sama dan keterangannya masih kosong.
 * Jalankan HANYA file ini:
 *   php artisan migrate --path=database/migrations/2026_12_14_400000_add_category_thumbnail.php
 * Atau manual lewat phpMyAdmin: database/sql/category_thumbnail.sql
 */
return new class extends Migration
{
    private const DESKRIPSI = [
        'Mengenal Yesus' => 'Langkah awal untuk mengenal Yesus dan memahami iman Kristen',
        'Gatsu News' => 'Berita dan liputan untuk mengikuti perkembangan kegiatan serta pelayanan gereja-gereja di bawah naungan GBI Gatsu',
        'Renungan' => 'Bacaan harian untuk merenungkan firman Tuhan dan menemukan maknanya dalam keseharian',
        'Pesan Gembala' => 'Pesan dan arahan gembala sidang untuk menuntun langkah iman kita',
        'Teologi' => 'Kajian untuk mendalami Alkitab, teologi, dan doktrin Kristen',
        'Kehidupan Kristen' => 'Panduan untuk menerapkan iman dalam keluarga, pekerjaan, relasi, dan pilihan sehari-hari',
        'Kisah Inspiratif' => 'Kesaksian dan cerita kehidupan untuk menguatkan iman dan menumbuhkan pengharapan',
        'Komunitas' => 'Bahan belajar dan diskusi untuk bertumbuh bersama dalam komunitas',
    ];

    public function up(): void
    {
        if (Schema::hasTable('category_translations') && ! Schema::hasColumn('category_translations', 'category_id')) {
            throw new RuntimeException('Tabel `category_translations` sudah ada dan bukan milik fitur Kategori. Tidak ada yang diubah.');
        }

        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'thumbnail')) {
                $table->string('thumbnail')->nullable();
            }
            if (! Schema::hasColumn('categories', 'description')) {
                $table->text('description')->nullable();
            }
        });

        foreach (self::DESKRIPSI as $nama => $teks) {
            DB::table('categories')->where('name', $nama)
                ->where(fn ($q) => $q->whereNull('description')->orWhere('description', ''))
                ->update(['description' => $teks]);
        }

        if (! Schema::hasTable('category_translations')) {
            // Tanpa foreign key: tipe kolom id di tabel lama `categories` bisa berbeda.
            Schema::create('category_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id')->index();
                $table->string('locale', 10);
                $table->string('name')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
                $table->unique(['category_id', 'locale']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('category_translations');
        Schema::table('categories', function (Blueprint $table) {
            foreach (['thumbnail', 'description'] as $kolom) {
                if (Schema::hasColumn('categories', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
