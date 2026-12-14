<?php

use Illuminate\Database\Migrations\Migration;

/**
 * DIBATALKAN: versi pertama tabel Events memakai nama `events`, padahal nama itu sudah dipakai tabel website lama.
 * File ini sengaja dibiarkan kosong (sudah tercatat di tabel migrations). Tabel yang benar dibuat oleh
 * 2026_12_14_110000_create_upcoming_events_table.php (upcoming_events + upcoming_event_translations).
 */
return new class extends Migration
{
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};
