<?php

namespace App\Models;

use App\Models\Concerns\PunyaTerjemahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori artikel (tabel `categories` dari database lama).
 * Kolom tambahan v2: thumbnail (gambar kartu, diunggah dari admin) & description (teks singkat di kartu).
 * Nama & keterangan bahasa lain di `category_translations` ($kategori->nama / ->deskripsi di halaman publik).
 */
class Category extends Model
{
    use PunyaTerjemahan;

    public const TERJEMAHAN = CategoryTranslation::class;

    /** Folder unggahan thumbnail (public/uploads/kategori). */
    public const FOLDER = 'uploads/kategori';

    protected $table = 'categories';

    protected $fillable = ['name', 'slug', 'thumbnail', 'description'];

    /** Keterangan bawaan (desain Figma) selama kolom description belum diisi / migration belum dijalankan. */
    public const DESKRIPSI = [
        'Mengenal Yesus' => 'Langkah awal untuk mengenal Yesus dan memahami iman Kristen',
        'Gatsu News' => 'Berita dan liputan untuk mengikuti perkembangan kegiatan serta pelayanan gereja-gereja di bawah naungan GBI Gatsu',
        'Renungan' => 'Bacaan harian untuk merenungkan firman Tuhan dan menemukan maknanya dalam keseharian',
        'Pesan Gembala' => 'Pesan dan arahan gembala sidang untuk menuntun langkah iman kita',
        'Teologi' => 'Kajian untuk mendalami Alkitab, teologi, dan doktrin Kristen',
        'Kehidupan Kristen' => 'Panduan untuk menerapkan iman dalam keluarga, pekerjaan, relasi, dan pilihan sehari-hari',
        'Kisah Inspiratif' => 'Kesaksian dan cerita kehidupan untuk menguatkan iman dan menumbuhkan pengharapan',
        'Komunitas' => 'Bahan belajar dan diskusi untuk bertumbuh bersama dalam komunitas',
    ];

    public static function kolomTerjemahan(): array
    {
        return ['name', 'description'];
    }

    /** Kolom thumbnail/description sudah ada (migration 2026_12_14_400000 sudah dijalankan). */
    public static function kolomV2Siap(): bool
    {
        static $siap;

        return $siap ??= Schema::hasColumn('categories', 'thumbnail') && Schema::hasColumn('categories', 'description');
    }

    /** Nama di halaman publik (bahasa aktif, cadangan Indonesia). */
    public function getNamaAttribute(): string
    {
        return (string) $this->tr('name');
    }

    /** Keterangan di halaman publik: versi bahasa aktif -> versi Indonesia (diterjemahkan lang/*.json kalau ada) -> bawaan Figma. */
    public function getDeskripsiAttribute(): ?string
    {
        $asli = trim((string) $this->getAttribute('description')) ?: (self::deskripsiBawaan($this->name) ?? '');
        $teks = trim((string) $this->tr('description'));

        if ($teks === '' || $teks === trim((string) $this->getAttribute('description'))) {
            $teks = $asli !== '' ? __($asli) : '';
        }

        return $teks !== '' ? $teks : null;
    }

    /** Keterangan bawaan Figma untuk nama kategori ini (huruf besar/kecil tidak dibedakan, mis. "gatsu news"). */
    public static function deskripsiBawaan(?string $nama): ?string
    {
        $kunci = mb_strtolower(trim((string) $nama));

        foreach (self::DESKRIPSI as $n => $teks) {
            if (mb_strtolower($n) === $kunci) {
                return $teks;
            }
        }

        return null;
    }

    /** URL thumbnail dari admin (null kalau belum diunggah). */
    public function getThumbnailUrlAttribute(): ?string
    {
        $path = trim((string) $this->getAttribute('thumbnail'));

        if ($path === '') {
            return null;
        }

        return preg_match('#^https?://#i', $path) ? $path : asset(ltrim($path, '/'));
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    /** Kategori yang punya artikel terbit, beserta jumlahnya (artikel_count), urut nama. */
    public static function untukArtikel()
    {
        $kolom = static::kolomV2Siap() ? ['id', 'name', 'thumbnail', 'description'] : ['id', 'name'];

        return static::query()
            ->withCount(['articles as artikel_count' => fn ($q) => $q->terbit()])
            ->denganTerjemahan()
            ->orderBy('name')
            ->get($kolom)
            ->where('artikel_count', '>', 0)
            ->values();
    }
}
