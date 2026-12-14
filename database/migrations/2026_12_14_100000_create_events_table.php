<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Events (Kegiatan Mendatang) — tabel BARU milik v2; tabel website lama tidak disentuh.
 *
 *   events              : judul, deskripsi, gambar, tanggal acara, link (opsional), status aktif/nonaktif
 *   event_translations  : versi bahasa lain (judul & deskripsi)
 *
 * Menu "Page-Events" ditambahkan ke tabel menus (untuk Settings → Setting Menu).
 * Jalankan HANYA file ini:
 *   php artisan migrate --path=database/migrations/2026_12_14_100000_create_events_table.php
 * Atau manual lewat phpMyAdmin: database/sql/events.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (! Schema::hasTable('events')) {
            Schema::create('events', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('image')->nullable();       // path di folder public, mis. uploads/events/x.jpg
                $table->date('event_date');                 // tanggal acara
                $table->string('link')->nullable();         // opsional: pendaftaran / info lanjut
                $table->boolean('status')->default(true);   // aktif = tampil di website
                $table->timestamps();
                $table->index(['status', 'event_date']);
            });
        }

        if (! Schema::hasTable('event_translations')) {
            Schema::create('event_translations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
                $table->string('locale', 10);
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
                $table->unique(['event_id', 'locale']);
            });
        }

        if (Schema::hasTable('menus') && ! DB::table('menus')->where('name', 'Page-Events')->exists()) {
            DB::table('menus')->insert(['name' => 'Page-Events', 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event_translations');
        Schema::dropIfExists('events');
    }
};
