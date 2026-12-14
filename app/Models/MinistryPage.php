<?php

namespace App\Models;

use App\Models\Concerns\PunyaTerjemahan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Pelayanan (tabel `ministry_pages`, admin: menu Pelayanan): daftar di /pelayanan, detail di /pelayanan/{slug}.
 * Teks di tabel ini = Bahasa Indonesia; bahasa lain di `ministry_page_translations` ($item->tr('name') dst.).
 * image/background/video = path di folder public (mis. images/pelayanan/x.jpg atau uploads/pelayanan/x.mp4).
 * video_url = link YouTube / Vimeo / file .mp4 (dipakai kalau tidak ada file video yang diunggah).
 */
class MinistryPage extends Model
{
    use PunyaTerjemahan;

    public const TERJEMAHAN = MinistryPageTranslation::class;

    protected $fillable = [
        'name', 'slug', 'tagline', 'excerpt', 'description', 'image', 'background',
        'video', 'video_url', 'button_text', 'link', 'sort_order', 'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function kolomTerjemahan(): array
    {
        return ['name', 'tagline', 'excerpt', 'description', 'button_text'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return Article::urlPublik($this->image);
    }

    public function getBackgroundUrlAttribute(): ?string
    {
        return Article::urlPublik($this->background ?: $this->image);
    }

    /** File video yang diunggah lewat admin (bisa diunduh). */
    public function getVideoFileUrlAttribute(): ?string
    {
        return Article::urlPublik($this->video);
    }

    /**
     * Video untuk diputar: ['type' => 'file'|'youtube'|'vimeo', 'src' => url] atau null.
     * File yang diunggah lebih diutamakan daripada link.
     */
    public function videoPutar(): ?array
    {
        if ($this->video_file_url) {
            return ['type' => 'file', 'src' => $this->video_file_url];
        }

        $link = trim((string) $this->video_url);
        if ($link === '') {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})~i', $link, $m)) {
            return ['type' => 'youtube', 'src' => 'https://www.youtube-nocookie.com/embed/'.$m[1].'?autoplay=1&rel=0&playsinline=1'];
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~i', $link, $m)) {
            return ['type' => 'vimeo', 'src' => 'https://player.vimeo.com/video/'.$m[1].'?autoplay=1'];
        }

        return ['type' => 'file', 'src' => Article::urlPublik($link)];
    }

    /** Tujuan tombol: kolom link kalau diisi, kalau tidak halaman daftar Pelayanan. */
    public function getUrlAttribute(): string
    {
        $link = trim((string) $this->link);

        if ($link === '') {
            return route('ministry').'#daftar-pelayanan';
        }

        return preg_match('#^(https?:)?//|^(mailto|tel):#i', $link) ? $link : url(ltrim($link, '/'));
    }

    public function tombol(): string
    {
        return $this->tr('button_text') ?: __('Jelajahi Pelayanan Kami');
    }

    /** Isi lengkap (HTML) dalam bahasa pengunjung; kalau kosong pakai teks singkat. */
    public function getIsiAttribute(): string
    {
        $isi = Article::bersihkanHtml($this->tr('description'));

        return filled(trim(strip_tags($isi))) ? $isi : '<p>'.e($this->tr('excerpt')).'</p>';
    }
}
