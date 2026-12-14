<?php

namespace App\Models;

use App\Models\Concerns\PunyaTerjemahan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Kartu halaman Pengajaran (tabel `teaching_cards`, admin: menu Pengajaran), mis. ARTIKEL & KOM EVERYONE.
 * Teks = Bahasa Indonesia; bahasa lain di `teaching_card_translations` ($kartu->tr('title') dst.).
 * link: alamat di website ini (mis. pengajaran/artikel) atau link luar (https://...); link luar dibuka di tab baru.
 */
class TeachingCard extends Model
{
    use PunyaTerjemahan;

    public const TERJEMAHAN = TeachingCardTranslation::class;

    protected $fillable = ['title', 'description', 'button_text', 'link', 'sort_order', 'status'];

    protected $casts = [
        'status' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function kolomTerjemahan(): array
    {
        return ['title', 'description', 'button_text'];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function getUrlAttribute(): ?string
    {
        $link = trim((string) $this->link);

        if ($link === '') {
            return null;
        }

        return preg_match('#^(https?:)?//|^(mailto|tel):#i', $link) ? $link : url(ltrim($link, '/'));
    }

    /** Link ke situs lain (termasuk subdomain, mis. komeveryone.gbigatsu.id) -> dibuka di tab baru dengan ikon ↗. */
    public function linkLuar(): bool
    {
        $host = parse_url((string) $this->url, PHP_URL_HOST);

        return $host !== null && $host !== request()->getHost();
    }

    public function tombol(): string
    {
        return $this->tr('button_text') ?: __('Selengkapnya');
    }

    public function getIsiAttribute(): string
    {
        return Article::bersihkanHtml($this->tr('description'));
    }
}
