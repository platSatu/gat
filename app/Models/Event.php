<?php

namespace App\Models;

use App\Models\Concerns\PunyaTerjemahan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Events / Kegiatan Mendatang (tabel `events`, admin: menu Events).
 * Tampil di halaman /kegiatan (kotak "Kegiatan Mendatang"): event aktif dengan tanggal hari ini atau nanti, yang paling dekat.
 * title/description = Bahasa Indonesia; bahasa lain di `event_translations` ($event->tr('title')).
 */
class Event extends Model
{
    use PunyaTerjemahan;

    public const TERJEMAHAN = EventTranslation::class;

    protected $table = 'events';

    protected $fillable = ['title', 'description', 'image', 'event_date', 'link', 'status'];

    protected $casts = [
        'event_date' => 'date',
        'status' => 'boolean',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    /** Tanggal acara hari ini atau yang akan datang, terdekat dulu. */
    public function scopeMendatang(Builder $query): Builder
    {
        return $query->whereDate('event_date', '>=', today())->orderBy('event_date')->orderBy('id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return Article::urlPublik($this->image);
    }

    /** Link tombol (alamat di website ini atau https://...); null kalau kosong. */
    public function getUrlAttribute(): ?string
    {
        $link = trim((string) $this->link);

        if ($link === '') {
            return null;
        }

        return preg_match('#^(https?:)?//|^(mailto|tel):#i', $link) ? $link : url(ltrim($link, '/'));
    }

    public function ringkasan(int $panjang = 180): string
    {
        return Article::teksPolos($this->tr('description'), $panjang);
    }
}
