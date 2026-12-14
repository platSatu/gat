<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Events / Kegiatan Mendatang (admin: menu Events) — tabel BARU milik v2.
 * Nama tabel sengaja `upcoming_events` karena `events` sudah dipakai tabel website lama (tidak disentuh).
 *
 *   upcoming_events              : judul, deskripsi, gambar, tanggal acara, link (opsional), status
 *   upcoming_event_translations  : versi bahasa lain (judul & deskripsi)
 *
 * Juga membersihkan tabel `event_translations` yang sempat dibuat versi pertama, HANYA kalau tabel itu
 * masih kosong dan kolomnya persis buatan versi pertama. Menu "Page-Events" ditambahkan kalau belum ada.
 * Jalankan HANYA file ini:
 *   php artisan migrate --path=database/migrations/2026_12_14_110000_create_upcoming_events_table.php
 * Atau manual lewat phpMyAdmin: database/sql/events.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('event_translations')
            && Schema::hasColumns('event_translations', ['event_id', 'locale', 'title', 'description'])
            && count(Schema::getColumnListing('event_translations')) === 7
            && DB::table('event_translations')->count() === 0) {
            Schema::drop('event_translations');
        }

        if (! Schema::hasTable('upcoming_events')) {
            Schema::create('upcoming_events', function (Blueprint $table) {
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

        if (! Schema::hasTable('upcoming_event_translations')) {
            Schema::create('upcoming_event_translations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained('upcoming_events')->cascadeOnDelete();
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
        Schema::dropIfExists('upcoming_event_translations');
        Schema::dropIfExists('upcoming_events');
    }
};
