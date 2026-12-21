<?php

namespace App\Models;

use App\Models\Concerns\PunyaTerjemahan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Blok halaman "Tentang Kami" (tabel `about_sections`): tampil berurutan di /tentang, detail di /tentang/{slug}.
 * Teks di tabel ini = Bahasa Indonesia; versi Inggris di `about_section_translations` (pakai $blok->tr('name') dst.).
 * background = path di folder public (mis. images/about/x.jpg atau uploads/about/x.jpg).
 * tint = 1 -> gambar diwarnai biru oleh website; 0 -> gambar dipakai apa adanya (sudah biru dari desain).
 * video / video_url (opsional) = video di popup tombol "Tonton Selengkapnya" halaman detail.
 */
class AboutSection extends Model
{
    use PunyaTerjemahan;

    public const TERJEMAHAN = AboutSectionTranslation::class;

    protected $fillable = [
        'name', 'slug', 'subtitle', 'excerpt', 'description', 'background', 'video', 'video_url',
        'tint', 'button_text', 'link', 'sort_order', 'status',
    ];

    protected $casts = [
        'tint' => 'boolean',
        'status' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function kolomTerjemahan(): array
    {
        return ['name', 'subtitle', 'excerpt', 'description', 'button_text'];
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

    public function getBackgroundUrlAttribute(): ?string
    {
        return Article::urlPublik($this->background);
    }

    /** File video yang diunggah lewat admin. */
    public function getVideoFileUrlAttribute(): ?string
    {
        return Article::urlPublik($this->video);
    }

    /**
     * Video untuk popup: ['type' => 'file'|'youtube'|'vimeo', 'src' => url] atau null (tombol tidak ditampilkan).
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

    /** Tujuan tombol: kolom link kalau diisi, kalau tidak halaman detail /tentang/{slug}. */
    public function getUrlAttribute(): string
    {
        $link = trim((string) $this->link);

        if ($link === '') {
            return route('about.show', $this);
        }

        return preg_match('#^(https?:)?//|^(mailto|tel):#i', $link) ? $link : url(ltrim($link, '/'));
    }

    public function tombol(): string
    {
        return $this->tr('button_text') ?: __('Lihat Selengkapnya');
    }

    /** Isi halaman detail (HTML) dalam bahasa pengunjung; kalau kosong pakai teks singkat. */
    public function getIsiAttribute(): string
    {
        $isi = Article::bersihkanHtml($this->tr('description'));

        return filled(trim(strip_tags($isi))) ? $isi : '<p>'.e($this->tr('excerpt')).'</p>';
    }
}
