<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\VisitorHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Halaman Artikel publik, data dari tabel `articles` & `categories` (database lama). Hanya artikel terbit (status 1).
 * denganTerjemahan(): judul/isi Inggris ikut dimuat kalau pengunjung memilih English (cadangan: Indonesia).
 */
class ArticleController extends Controller
{
    /** Kolom yang cukup untuk kartu daftar (isi lengkap tidak perlu). */
    private const KOLOM_KARTU = ['id', 'category_id', 'slug', 'title', 'description', 'image', 'date_post', 'read_count'];

    private const PER_HALAMAN = 10;

    public function index(): View
    {
        return view('frontend.pages.artikel.index', [
            'kategoriArtikel' => Category::untukArtikel(),
            'unggulan' => Article::terbit()->denganTerjemahan()->terbaru()->first(self::KOLOM_KARTU),
            'terbaru' => Article::terbit()->denganTerjemahan()->terbaru()->skip(1)->first(self::KOLOM_KARTU),
            'terpopuler' => Article::terbit()->denganTerjemahan()->terpopuler()->first(self::KOLOM_KARTU),
        ]);
    }

    /** Halaman Pengajaran (Figma "Artikel"): cari, KOM Everyone, kategori, artikel terpopuler. */
    public function teaching(): View
    {
        return view('frontend.pages.pengajaran', [
            'kategori' => $this->kategoriDenganSampul(),
            'terpopuler' => Article::terbit()->denganTerjemahan()->terpopuler()->with('category:id,name')->limit(4)->get(self::KOLOM_KARTU),
        ]);
    }

    /** Semua artikel (terbaru, atau ?urut=populer). */
    public function all(Request $request): View
    {
        $populer = $request->query('urut') === 'populer';
        $query = Article::terbit()->denganTerjemahan()->with('category:id,name');

        return view('frontend.pages.artikel.daftar', [
            'judul' => $populer ? __('Artikel Terpopuler') : __('Artikel Terbaru'),
            'kategori' => null,
            'kategoriArtikel' => Category::untukArtikel(),
            'artikel' => ($populer ? $query->terpopuler() : $query->terbaru())
                ->simplePaginate(self::PER_HALAMAN, self::KOLOM_KARTU)->withQueryString(),
        ]);
    }

    /**
     * Cari artikel (/artikel/cari?q=...) di judul & isi artikel terbit.
     * Ketemu -> daftar hasil (10 per halaman). Tidak ketemu -> saran ejaan dari kata di judul artikel,
     * kategori dengan artikel terbanyak, dan artikel terpopuler.
     */
    public function search(Request $request): View|RedirectResponse
    {
        $q = Str::limit(trim(preg_replace('/\s+/u', ' ', (string) $request->query('q'))), 100, '');
        if ($q === '') {
            return redirect()->route('teaching');
        }

        $like = '%'.addcslashes($q, '\\%_').'%';
        $cocok = fn () => Article::terbit()->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like));

        // Hasil diurutkan dari yang paling banyak dibaca (bagian "Artikel Terpopuler" di Figma).
        $hasil = $cocok()->denganTerjemahan()->with('category:id,name')->terpopuler()
            ->paginate(self::PER_HALAMAN, self::KOLOM_KARTU)->withQueryString();

        // Topik relevan: kategori yang paling banyak muncul di hasil; tidak ada hasil -> kategori dengan artikel terbanyak.
        $kategori = Category::untukArtikel();
        $idTopik = $hasil->total() > 0
            ? $cocok()->whereNotNull('category_id')->selectRaw('category_id, COUNT(*) AS n')->groupBy('category_id')->orderByDesc('n')->limit(3)->pluck('category_id')->all()
            : $kategori->sortByDesc('artikel_count')->take(3)->pluck('id')->all();

        return view('frontend.pages.artikel.cari', [
            'q' => $q,
            'hasil' => $hasil,
            'saran' => $this->saranKata($q),
            'topik' => collect($idTopik)->map(fn ($id) => $kategori->firstWhere('id', $id))->filter()->values(),
            'terpopuler' => $hasil->total() === 0
                ? Article::terbit()->denganTerjemahan()->terpopuler()->with('category:id,name')->limit(2)->get(self::KOLOM_KARTU)
                : collect(),
        ]);
    }

    /** "Mungkin yang anda maksud": kata di judul artikel yang ejaannya mirip kata yang dicari (salah ketik 1-2 huruf). */
    private function saranKata(string $q): array
    {
        $dicari = array_filter(preg_split('/\s+/u', mb_strtolower($q)), fn ($k) => mb_strlen($k) >= 3);
        if (! $dicari) {
            return [];
        }

        $kata = Article::terbit()->latest('id')->limit(1500)->pluck('title')
            ->flatMap(fn ($t) => preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(strip_tags((string) $t)), -1, PREG_SPLIT_NO_EMPTY))
            ->filter(fn ($k) => mb_strlen($k) >= 3 && ! in_array($k, ['dan', 'yang', 'dari', 'untuk', 'dengan', 'ini', 'itu', 'atau', 'the', 'and'], true))
            ->countBy();

        $huruf = function (string $k) { $a = mb_str_split($k); sort($a); return implode('', $a); };
        $saran = [];
        foreach ($dicari as $k) {
            foreach ($kata as $calon => $jumlah) {
                // huruf tertukar (mis. "dao" -> "doa") dihitung 1 kesalahan
                $jarak = $huruf($k) === $huruf((string) $calon) ? 1 : levenshtein($k, (string) $calon);
                if ($calon !== $k && $jarak <= (mb_strlen($k) > 5 ? 2 : 1)) {
                    $saran[$calon] = [$jarak, -$jumlah];
                }
            }
        }
        asort($saran);

        return array_map(fn ($k) => Str::ucfirst($k), array_slice(array_keys($saran), 0, 4));
    }

    /** Halaman "Semua Kategori" (Figma "Kategori"): kartu 2 kolom, dibuka dari tombol di bawah slider Kategori. */
    public function categories(): View
    {
        return view('frontend.pages.artikel.kategori', ['kategori' => $this->kategoriDenganSampul()]);
    }

    /**
     * Kategori yang punya artikel terbit + gambar kartu ($c->gambar):
     * thumbnail dari admin, kalau belum ada -> gambar artikel terbaru di kategori itu, kalau tidak ada juga -> null (gambar cadangan di view).
     */
    private function kategoriDenganSampul()
    {
        return Category::untukArtikel()->each(function (Category $c) {
            $c->gambar = $c->thumbnail_url
                ?? $c->articles()->terbit()->whereNotNull('image')->terbaru()->first(['id', 'category_id', 'image'])?->image_url;
        });
    }

    /** Artikel dalam satu kategori. */
    public function category(?Category $category = null): View|RedirectResponse
    {
        if (! $category) {
            return redirect()->route('articles.categories');
        }

        return view('frontend.pages.artikel.daftar', [
            'judul' => $category->name,
            'kategori' => $category,
            'kategoriArtikel' => Category::untukArtikel(),
            'artikel' => $category->articles()->terbit()->denganTerjemahan()->terbaru()->with('category:id,name')
                ->simplePaginate(self::PER_HALAMAN, self::KOLOM_KARTU),
        ]);
    }

    public function show(?Article $article = null): View|RedirectResponse
    {
        $article ??= Article::terbit()->denganTerjemahan()->terbaru()->first();
        if (! $article) {
            return redirect()->route('articles');
        }
        abort_unless((int) $article->status === 1, 404);

        // Belum ada versi bahasa pengunjung (mis. English belum diisi) -> kembali ke halaman Artikel.
        if (! $article->tersediaDiBahasaAktif()) {
            return redirect()->route('articles');
        }
        $article->loadMissing('category:id,name');
        $this->hitungDibaca($article);
        if (! Article::bahasaUtama() && Article::terjemahanSiap()) {
            $article->loadMissing('terjemahanAktif');
        }

        $bacaJuga = Article::terbit()
            ->whereKeyNot($article->getKey())
            ->when($article->category_id, fn ($q) => $q->where('category_id', $article->category_id))
            ->terbaru()
            ->limit(2)
            ->get(['id', 'slug', 'title', 'description', 'image']);

        return view('frontend.pages.artikel.show', compact('article', 'bacaJuga'));
    }

    /**
     * Tambah read_count (sama seperti website lama) satu kali per pengunjung per sesi, robot tidak dihitung.
     * Lewat query langsung supaya kolom updated_at artikel tidak ikut berubah.
     */
    private function hitungDibaca(Article $article): void
    {
        $sudah = (array) session('artikel_dibaca', []);

        if (in_array($article->getKey(), $sudah, true) || VisitorHistory::bot(request()->userAgent())) {
            return;
        }

        DB::table('articles')->where('id', $article->getKey())->increment('read_count');
        $article->read_count = (int) $article->read_count + 1;
        session(['artikel_dibaca' => array_slice([...$sudah, $article->getKey()], -200)]);
    }
}
