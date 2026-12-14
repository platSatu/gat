<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\TeachingCard;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Halaman Pengajaran (/pengajaran): kartu dari admin Pengajaran (tabel teaching_cards), mis. ARTIKEL & KOM EVERYONE.
 * Halaman artikel (cari, kategori, terpopuler) ada di /pengajaran/artikel (ArticleController@teaching).
 * Selama tabel belum dibuat, dua kartu bawaan dipakai.
 */
class TeachingController extends Controller
{
    public function index(): View
    {
        $kartu = Schema::hasTable('teaching_cards')
            ? TeachingCard::aktif()->urut()->denganTerjemahan()->get()->map(fn (TeachingCard $k) => [
                'title' => $k->tr('title'),
                'isi' => $k->isi,
                'button' => $k->tombol(),
                'url' => $k->url,
                'luar' => $k->linkLuar(),
            ])->all()
            : [
                ['title' => __('ARTIKEL'), 'isi' => '<p>'.__('<strong>Bacaan</strong> yang membahas iman, pesan gembala, isu sehari-hari, dan bahan pembelajaran untuk menolong Anda memahami serta menerapkan firman Tuhan.').'</p>', 'button' => __('Mulai Membaca'), 'url' => route('teaching.articles'), 'luar' => false],
                ['title' => 'KOM EVERYONE', 'isi' => '<p>'.__('<strong>Kelas Online</strong> dengan materi firman Tuhan yang tersusun secara bertahap untuk membangun dasar iman dan mendukung pertumbuhan rohani Anda.').'</p>', 'button' => __('Mulai Belajar'), 'url' => 'https://komeveryone.gbigatsu.id', 'luar' => true],
            ];

        return view('frontend.pages.pengajaran-kartu', compact('kartu'));
    }
}
