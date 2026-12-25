<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Event;
use App\Models\Highlight;
use App\Support\Situs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** Beranda (slider highlights) & detail highlight di /highlights/{slug}. Link lama /media/{id} dialihkan. */
class HighlightController extends Controller
{
    private const KOLOM_KARTU = ['id', 'title', 'image1', 'bghighlights', 'date_post'];

    public function home(): View
    {
        return view('frontend.home', [
            'highlights' => Highlight::tampil()->denganTerjemahan()->terbaru()->get(self::KOLOM_KARTU),
        ]);
    }

    /**
     * Halaman Kegiatan: event terdekat (Kegiatan Mendatang, admin Events), highlight terbaru (Kegiatan Sebelumnya)
     * + kotak Gatsu News = artikel terbaru di kategori "Gatsu News" saja.
     * Kategori belum ada / belum ada artikelnya -> kotak "Segera Hadir" (di view).
     */
    public function events(): View
    {
        // Gatsu News bisa disembunyikan admin (Events → switch); tersembunyi = halaman 2 kolom kiri-kanan.
        $tampilNews = Situs::gatsuNewsTampil();
        // Nama kategori dicocokkan tanpa beda huruf besar/kecil ("Gatsu News" = "gatsu news").
        $kategoriNews = $tampilNews ? Category::query()->whereRaw('LOWER(TRIM(name)) = ?', ['gatsu news'])->first() : null;

        return view('frontend.pages.kegiatan.index', [
            'mendatang' => Schema::hasTable('upcoming_events') ? Event::aktif()->mendatang()->denganTerjemahan()->first() : null,
            'highlight' => Highlight::tampil()->denganTerjemahan()->terbaru()->first([...self::KOLOM_KARTU, 'video']), // + video untuk popup putar
            'tampilNews' => $tampilNews,
            'kategoriNews' => $kategoriNews,
            'gatsuNews' => $kategoriNews
                ? $kategoriNews->articles()->terbit()->denganTerjemahan()->terbaru()->first(['id', 'category_id', 'slug', 'title', 'image', 'date_post'])
                : null,
        ]);
    }

    public function show(Highlight $highlight): View
    {
        return view('frontend.pages.highlight.show', ['highlight' => $this->siapkan($highlight)]);
    }

    /** Semua foto dokumentasi satu highlight (/highlights/{slug}/foto): grid panjang, "Tampilkan Lebih Banyak", popup slider. */
    public function photos(Highlight $highlight): View
    {
        $highlight = $this->siapkan($highlight);
        abort_if(empty($highlight->foto), 404);

        return view('frontend.pages.highlight.foto', compact('highlight'));
    }

    /** Hanya highlight aktif; muat terjemahan & foto tambahan sekaligus. */
    private function siapkan(Highlight $highlight): Highlight
    {
        abort_unless((int) $highlight->status === 1, 404);
        if (! Highlight::bahasaUtama() && Highlight::terjemahanSiap()) {
            $highlight->load('terjemahanAktif');
        }
        if (Highlight::fotoTambahanSiap()) {
            $highlight->load('photos');
        }

        return $highlight;
    }

    /** /media/{id} dari website lama -> 301 ke /highlights/{slug}. */
    public function legacy(int $id): RedirectResponse
    {
        $highlight = Highlight::tampil()->findOrFail($id, ['id', 'title']);

        return redirect()->route('highlights.show', $highlight, 301);
    }
}
