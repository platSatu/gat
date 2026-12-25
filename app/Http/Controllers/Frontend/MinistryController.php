<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\MinistryPage;
use App\Support\Situs;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Halaman Pelayanan: daftar (/pelayanan) dan detail (/pelayanan/{slug}), isi dari admin Pelayanan (tabel ministry_pages).
 * Selama tabel belum dibuat, daftar memakai isi lama dan hanya /pelayanan/graha-bina-asuh yang ada.
 */
class MinistryController extends Controller
{
    public function index(): View
    {
        if (! Schema::hasTable('ministry_pages')) {
            return view('frontend.pages.pelayanan.index', ['pelayanan' => $this->isiLama(), 'latar' => Situs::latarPelayanan()]);
        }

        $pelayanan = MinistryPage::aktif()->urut()->denganTerjemahan()->get()->map(fn (MinistryPage $m) => [
            'nama' => $m->tr('name'),
            'slogan' => $m->tr('tagline'),
            'teks' => $m->tr('excerpt'),
            'gambar' => $m->image_url,
            'url' => route('ministry.show', $m),
        ])->all();

        $latar = Situs::latarPelayanan();

        return view('frontend.pages.pelayanan.index', compact('pelayanan', 'latar'));
    }

    public function show(string $slug): View
    {
        if (! Schema::hasTable('ministry_pages')) {
            abort_unless($slug === 'graha-bina-asuh', 404);

            return view('frontend.pages.pelayanan.show-lama');
        }

        $semua = MinistryPage::aktif()->urut()->denganTerjemahan()->get();
        $ministry = $semua->firstWhere('slug', $slug) ?? abort(404);

        return view('frontend.pages.pelayanan.show', [
            'ministry' => $ministry,
            'lainnya' => $semua->reject(fn ($m) => $m->is($ministry))->values(),
        ]);
    }

    /** Isi lama (sebelum ada admin Pelayanan). */
    private function isiLama(): array
    {
        return [
            [
                'nama' => 'Panti Werda - Graha Bina Asuh',
                'slogan' => __('Rumah kedua yang penuh kasih.'),
                'teks' => __('Ketika seseorang yang Anda kasihi membutuhkan tempat untuk merasa dicintai, pulih, dan hidup dengan tenang, Graha Bina Asuh hadir mendampingi orang tua dan anak-anak dengan lingkungan yang hangat dan pendampingan yang tulus.'),
                'gambar' => asset('images/pelayanan/graha-bina-asuh.jpg'),
                'url' => route('ministry.show', 'graha-bina-asuh'),
            ],
            [
                'nama' => 'Menara Doa SICC',
                'slogan' => __('Doa, pujian, dan penyembahan siang dan malam.'),
                'teks' => __('Menara Doa menjadi tempat jemaat berkumpul untuk berdoa, memuji, dan menyembah Tuhan dalam kesatuan, sebagai bagian dari panggilan Merestorasi Pondok Daud.'),
                'gambar' => asset('images/pelayanan/menara-doa-sicc.jpg'),
                'url' => null,
            ],
        ];
    }
}
