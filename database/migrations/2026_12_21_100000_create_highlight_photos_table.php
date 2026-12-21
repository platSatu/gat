<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto dokumentasi highlight tanpa batas jumlah (tabel BARU `highlight_photos`).
 * Kolom lama image1..image8 di tabel `highlights` tetap dipakai (image1 = foto sampul kartu), tidak diubah.
 * Jalankan HANYA file ini:
 *   php artisan migrate --path=database/migrations/2026_12_21_100000_create_highlight_photos_table.php
 * Atau manual lewat phpMyAdmin: database/sql/highlight_photos.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('highlight_photos')) {
            if (! Schema::hasColumn('highlight_photos', 'highlight_id')) {
                throw new RuntimeException('Tabel `highlight_photos` sudah ada dan bukan milik fitur Highlights. Tidak ada yang diubah.');
            }

            return;
        }

        // Tanpa foreign key: tipe kolom id di tabel lama `highlights` bisa berbeda.
        Schema::create('highlight_photos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('highlight_id')->index();
            $table->string('path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('highlight_photos');
    }
};
