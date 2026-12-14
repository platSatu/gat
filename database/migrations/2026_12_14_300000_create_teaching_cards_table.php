<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kartu halaman Pengajaran (/pengajaran, admin: menu Pengajaran) — tabel BARU milik v2.
 *
 *   teaching_cards              : judul, deskripsi, tulisan tombol, link (halaman website ini atau link luar), urutan, status
 *   teaching_card_translations  : versi bahasa lain
 *
 * Kalau nama tabel sudah dipakai tabel lain (mis. dari website lama), migration BERHENTI dengan pesan; tidak ada yang diubah.
 * Isi awal: kartu ARTIKEL (/pengajaran/artikel) dan KOM EVERYONE (https://komeveryone.gbigatsu.id).
 * Jalankan HANYA file ini:
 *   php artisan migrate --path=database/migrations/2026_12_14_300000_create_teaching_cards_table.php
 * Atau manual lewat phpMyAdmin: database/sql/teaching_cards.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['teaching_cards' => 'button_text', 'teaching_card_translations' => 'teaching_card_id'] as $tabel => $kolom) {
            if (Schema::hasTable($tabel) && ! Schema::hasColumn($tabel, $kolom)) {
                throw new RuntimeException("Tabel `$tabel` sudah ada dan bukan milik fitur Pengajaran. Tidak ada yang diubah.");
            }
        }

        $now = now();

        if (! Schema::hasTable('teaching_cards')) {
            Schema::create('teaching_cards', function (Blueprint $table) {
                $table->id();
                $table->string('title');                      // mis. "ARTIKEL"
                $table->text('description')->nullable();      // HTML sederhana (tebal/miring/link)
                $table->string('button_text')->nullable();    // kosong = "Selengkapnya"
                $table->string('link')->nullable();           // mis. pengajaran/artikel atau https://komeveryone.gbigatsu.id
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('status')->default(true);
                $table->timestamps();
            });

            DB::table('teaching_cards')->insert([
                [
                    'title' => 'ARTIKEL',
                    'description' => '<p><strong>Bacaan</strong> yang membahas iman, pesan gembala, isu sehari-hari, dan bahan pembelajaran untuk menolong Anda memahami serta menerapkan firman Tuhan.</p>',
                    'button_text' => 'Mulai Membaca', 'link' => 'pengajaran/artikel',
                    'sort_order' => 1, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'title' => 'KOM EVERYONE',
                    'description' => '<p><strong>Kelas Online</strong> dengan materi firman Tuhan yang tersusun secara bertahap untuk membangun dasar iman dan mendukung pertumbuhan rohani Anda.</p>',
                    'button_text' => 'Mulai Belajar', 'link' => 'https://komeveryone.gbigatsu.id',
                    'sort_order' => 2, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                ],
            ]);
        }

        if (! Schema::hasTable('teaching_card_translations')) {
            Schema::create('teaching_card_translations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teaching_card_id')->constrained('teaching_cards')->cascadeOnDelete();
                $table->string('locale', 10);
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->string('button_text')->nullable();
                $table->timestamps();
                $table->unique(['teaching_card_id', 'locale']);
            });

            $ids = DB::table('teaching_cards')->orderBy('sort_order')->pluck('id');
            $en = [
                ['title' => 'ARTICLES', 'description' => '<p><strong>Readings</strong> on faith, pastoral messages, everyday issues, and study materials to help you understand and apply God&#39;s word.</p>', 'button_text' => 'Start Reading'],
                ['title' => null, 'description' => '<p><strong>Online classes</strong> with step-by-step lessons from God&#39;s word to build a foundation of faith and support your spiritual growth.</p>', 'button_text' => 'Start Learning'],
            ];
            foreach ($ids->take(2)->values() as $i => $id) {
                DB::table('teaching_card_translations')->insert(['teaching_card_id' => $id, 'locale' => 'en', ...$en[$i], 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        if (Schema::hasTable('menus') && ! DB::table('menus')->where('name', 'Page-Pengajaran')->exists()) {
            DB::table('menus')->insert(['name' => 'Page-Pengajaran', 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_card_translations');
        Schema::dropIfExists('teaching_cards');
    }
};
