<?php

use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\AboutSectionController as AdminAboutSectionController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\CallingController as AdminCallingController;
use App\Http\Controllers\Admin\ContactController as AdminContactController;
use App\Http\Controllers\Admin\GivingController as AdminGivingController;
use App\Http\Controllers\Admin\HeroController as AdminHeroController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\HighlightController as AdminHighlightController;
use App\Http\Controllers\Admin\MinistryController as AdminMinistryController;
use App\Http\Controllers\Admin\PartnerController as AdminPartnerController;
use App\Http\Controllers\Admin\Settings\BahasaController as AdminBahasaController;
use App\Http\Controllers\Admin\Settings\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\Settings\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\Settings\SettingMenuController as AdminSettingMenuController;
use App\Http\Controllers\Admin\Settings\SitusController as AdminSitusController;
use App\Http\Controllers\Admin\Settings\TerjemahanController as AdminTerjemahanController;
use App\Http\Controllers\Admin\Settings\UserController as AdminUserController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Frontend\AboutController;
use App\Http\Controllers\Frontend\GerejaController;
use App\Http\Controllers\Frontend\HighlightController;
use App\Http\Controllers\Frontend\MinistryController;
use Illuminate\Support\Facades\Route;

// Website publik. Beranda: slider highlights diambil dari tabel `highlights`.
Route::get('/', [HighlightController::class, 'home'])->name('home');

// Detail highlight: /highlights/{slug-judul}, mis. /highlights/everyone-asia-2024.
Route::get('highlights/{highlight}', [HighlightController::class, 'show'])->name('highlights.show');
// Semua foto dokumentasi highlight (tombol "Tampilkan Lebih Banyak" di halaman detail).
Route::get('highlights/{highlight}/foto', [HighlightController::class, 'photos'])->name('highlights.photos');
// Link lama /media/{id} (website lama) dialihkan permanen ke /highlights/{slug}.
Route::get('media/{id}', [HighlightController::class, 'legacy'])->whereNumber('id')->name('highlights.legacy');

// Cari gereja & jadwal ibadah (bagian "Gereja Terdekat" di beranda). Data dari HMMinistry, lihat Frontend\GerejaController.
Route::get('gereja/cari', [GerejaController::class, 'cari'])->middleware('throttle:60,1')->name('gereja.cari');

// Ganti bahasa (tombol bahasa di header): /bahasa/id, /bahasa/en, ... lalu kembali ke halaman sebelumnya.
// Daftar bahasa dari tabel `bahasa` (admin Settings → Bahasa).
Route::get('bahasa/{locale}', function (string $locale) {
    abort_unless(in_array($locale, \App\Models\Bahasa::kodeAktif(), true), 404);
    session(['locale' => $locale]);

    return redirect()->back(fallback: route('home'));
})->where('locale', '[A-Za-z]{2,3}(-[A-Za-z0-9]{2,4})?')->name('locale');

Route::prefix('tentang')->name('about')->group(function () {
    Route::get('/', [AboutController::class, 'index']);   // blok dari tabel about_sections (admin: Tentang Kami)
    Route::view('sejarah', 'frontend.pages.tentang.sejarah')->name('.history');
    Route::view('dna-kami', 'frontend.pages.tentang.dna')->name('.dna');
    Route::get('{slug}', [AboutController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('.show');
});

// Pelayanan: isi dari admin Pelayanan (tabel ministry_pages).
Route::get('pelayanan', [MinistryController::class, 'index'])->name('ministry');
Route::get('pelayanan/{slug}', [MinistryController::class, 'show'])->where('slug', '[A-Za-z0-9\-]+')->name('ministry.show');

Route::prefix('kegiatan')->name('events')->group(function () {
    Route::get('/', [HighlightController::class, 'events']);   // highlight terbaru + Gatsu News dari database
    Route::view('galeri', 'frontend.pages.kegiatan.galeri')->name('.gallery');
    Route::view('galeri/foto', 'frontend.pages.kegiatan.foto')->name('.photo');
    Route::view('penghapusan-foto', 'frontend.pages.kegiatan.penghapusan')->name('.photo-request');
});

// Pengajaran: langsung halaman artikel (slider kategori, artikel terpopuler, KOM EVERYONE).
// Alamat lama /pengajaran/artikel dialihkan ke sini supaya link yang sudah dibagikan tetap jalan.
Route::get('pengajaran', [ArticleController::class, 'teaching'])->name('teaching');
Route::permanentRedirect('pengajaran/artikel', '/pengajaran')->name('teaching.articles');

Route::prefix('artikel')->name('articles')->group(function () {
    Route::get('/', [ArticleController::class, 'index']);                // data dari database
    Route::get('cari', [ArticleController::class, 'search'])->middleware('throttle:60,1')->name('.search'); // data dari database
    Route::get('semua', [ArticleController::class, 'all'])->name('.all');                 // ?urut=populer
    Route::get('kategori', [ArticleController::class, 'categories'])->name('.categories');
    // /artikel/kategori/{id}: artikel dikelompokkan per kategori. Tanpa id = halaman semua kategori.
    Route::get('kategori/{category?}', [ArticleController::class, 'category'])->whereNumber('category')->name('.category');
    // Detail: /artikel/{slug}. Tanpa slug (link lama yang belum diganti) = artikel terbaru. Harus paling bawah.
    Route::get('{article?}', [ArticleController::class, 'show'])->name('.show');
});

Route::view('komunitas', 'frontend.pages.komunitas')->name('community');
Route::view('kontak', 'frontend.pages.kontak')->name('contact');
Route::view('memberi', 'frontend.pages.memberi')->name('giving');
Route::view('give', 'frontend.pages.give')->name('giving.en');

// Login admin: /auth/login
Route::prefix('auth')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:10,1');
    });

    Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
});

// Admin: /dashboard/admin/...  Hak akses tiap menu diatur di Settings → Setting Menu (middleware akses.menu, config/admin-menu.php).
// /dashboard dan alamat lama /admin/... dialihkan ke sini.
Route::redirect('dashboard', 'dashboard/admin');
Route::get('admin/{path?}', fn (?string $path = null) => redirect('dashboard/admin'.($path ? '/'.$path : ''), 301))->where('path', '.*');

Route::prefix('dashboard/admin')->name('admin.')->middleware(['auth', 'akses.menu'])->group(function () {
    // Beranda admin: grafik pengunjung, halaman & artikel terpopuler (App\Support\StatistikDashboard).
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    // Admin memakai ID di URL (slug artikel lama bisa kosong/ganda); halaman publik tetap memakai slug.
    Route::resource('articles', AdminArticleController::class)->except('show')->scoped(['article' => 'id']);
    Route::resource('categories', AdminCategoryController::class)->except('show');
    // Highlights: memakai ID di URL admin (slug publik dibuat dari judul).
    Route::resource('highlights', AdminHighlightController::class)->except('show')->scoped(['highlight' => 'id']);
    // Events (Kegiatan Mendatang di halaman /kegiatan), plus switch Active/Inactive dari daftar.
    Route::post('events/gatsu-news', [AdminEventController::class, 'gatsuNews'])->name('events.gatsu-news'); // switch tampil/sembunyi Gatsu News
    Route::post('events/{event}/toggle', [AdminEventController::class, 'toggle'])->name('events.toggle');
    Route::resource('events', AdminEventController::class)->except('show');
    // Tentang Kami: blok halaman /tentang (ID di URL admin), plus tombol naik/turun urutan.
    Route::resource('about', AdminAboutSectionController::class)->except('show')->scoped(['about' => 'id']);
    Route::post('about/{about:id}/move/{arah}', [AdminAboutSectionController::class, 'move'])->whereIn('arah', ['up', 'down'])->name('about.move');
    // Hero beranda: kartu sambutan (urutan naik/turun) + video/gambar latar + layar pembuka (loading screen).
    Route::post('hero/latar', [AdminHeroController::class, 'latar'])->name('hero.latar');
    Route::post('hero/pembuka', [AdminHeroController::class, 'pembuka'])->name('hero.pembuka');
    Route::post('hero/{hero}/move/{arah}', [AdminHeroController::class, 'move'])->whereIn('arah', ['up', 'down'])->name('hero.move');
    Route::resource('hero', AdminHeroController::class)->except('show')->parameters(['hero' => 'hero']);
    // Panggilan Kami: teks bagian Panggilan Kami di beranda (per bahasa), disimpan di tabel pengaturan.
    Route::get('calling', [AdminCallingController::class, 'index'])->name('calling.index');
    Route::post('calling', [AdminCallingController::class, 'update'])->name('calling.update');
    // Memberi: teks (per bahasa), keterangan rekening, logo & nama bank di halaman /memberi dan /give.
    Route::get('giving', [AdminGivingController::class, 'index'])->name('giving.index');
    Route::post('giving', [AdminGivingController::class, 'update'])->name('giving.update');
    // Kontak: data kontak & teks halaman /kontak.
    Route::get('contact', [AdminContactController::class, 'index'])->name('contact.index');
    Route::post('contact', [AdminContactController::class, 'update'])->name('contact.update');
    // Pelayanan: halaman /pelayanan & /pelayanan/{slug} (ID di URL admin), plus tombol naik/turun urutan.
    Route::post('ministries/latar', [AdminMinistryController::class, 'latar'])->name('ministries.latar'); // latar header /pelayanan (video/gambar)
    Route::post('ministries/{ministry:id}/move/{arah}', [AdminMinistryController::class, 'move'])->whereIn('arah', ['up', 'down'])->name('ministries.move');
    Route::resource('ministries', AdminMinistryController::class)->except('show')->scoped(['ministry' => 'id']);
    // Pelayanan & Mitra: logo di beranda (ID di URL admin).
    Route::resource('partners', AdminPartnerController::class)->except('show');

    // Settings (hanya superadmin): user, role, menu, dan hak menu per user. Memakai tabel lama (users, roles, menus, setting_menu, cekrole).
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::resource('users', AdminUserController::class)->except('show');
        Route::post('users/{user}/verify', [AdminUserController::class, 'verify'])->name('users.verify');
        Route::resource('roles', AdminRoleController::class)->except('show');
        Route::post('menus/sync', [AdminMenuController::class, 'sync'])->name('menus.sync');
        Route::resource('menus', AdminMenuController::class)->except('show');
        Route::resource('setting-menu', AdminSettingMenuController::class)->except('show')->parameters(['setting-menu' => 'settingMenu']);
        // Situs & SEO: judul/deskripsi, gambar share, favicon, Google Tag Manager/Analytics/Search Console, media sosial.
        Route::get('situs', [AdminSitusController::class, 'index'])->name('situs.index');
        Route::post('situs', [AdminSitusController::class, 'simpan'])->name('situs.simpan');
        // Bahasa website & terjemahan teks tampilan (tabel bahasa, terjemahan).
        Route::resource('bahasa', AdminBahasaController::class)->except('show')->parameters(['bahasa' => 'bahasa']);
        Route::post('terjemahan/simpan', [AdminTerjemahanController::class, 'simpan'])->name('terjemahan.simpan');
        Route::post('terjemahan/pindai', [AdminTerjemahanController::class, 'pindai'])->name('terjemahan.pindai');
        Route::resource('terjemahan', AdminTerjemahanController::class)->only(['index', 'store', 'destroy'])->parameters(['terjemahan' => 'terjemahan']);
    });
});

// Uji koneksi database lama + gambar (HANYA di local, APP_ENV=local). Boleh dihapus setelah selesai.
if (app()->isLocal()) {
    Route::get('cek-database', function () {
        return view('cek-database', [
            'jumlah' => [
                'Artikel' => \App\Models\Article::count(),
                'Kategori' => \App\Models\Category::count(),
                'Galeri' => \App\Models\Gallery::count(),
                'Media' => \App\Models\Media::count(),
                'Banner' => \App\Models\Banner::count(),
            ],
            'artikel' => \App\Models\Article::with('category')->terbaru()->limit(5)->get(),
            'galeri' => \App\Models\Gallery::latest('id')->limit(8)->get(),
        ]);
    });
}
