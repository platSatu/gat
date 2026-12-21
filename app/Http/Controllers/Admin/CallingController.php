<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bahasa;
use App\Models\Pengaturan;
use App\Support\Situs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Admin "Panggilan Kami": teks bagian Panggilan Kami di beranda (judul, teks pembuka, isi, tulisan tombol, running text) per bahasa + link tombol.
 * Disimpan di tabel `pengaturan` (kunci panggilan_{bagian}_{kode}, panggilan_link); dibaca beranda lewat Situs::panggilan().
 */
class CallingController extends Controller
{
    /** Bagian => [label, jenis input, panjang maks, keterangan]. */
    public const BAGIAN = [
        'judul' => ['Judul', 'text', 100, 'Huruf besar di website, mis. "PANGGILAN KAMI".'],
        'pembuka' => ['Teks Pembuka', 'textarea', 300, 'Kalimat besar di bawah judul.'],
        'isi' => ['Isi', 'textarea', 600, 'Teks kecil di bawah teks pembuka.'],
        'tombol' => ['Tulisan Tombol', 'text', 60, 'mis. "Kenali Panggilan Kami".'],
        'running' => ['Running Text', 'text', 150, 'Teks berjalan di bawah bagian ini, mis. "DOA – PUJIAN – PENYEMBAHAN". Otomatis diulang tanpa putus.'],
    ];

    public function index(): View
    {
        $siap = Schema::hasTable('pengaturan');
        $bahasa = Bahasa::daftar();

        // Isian = nilai tersimpan; kalau belum pernah disimpan -> teks yang sekarang tampil di website (bawaan).
        $nilai = [];
        foreach ($bahasa as $b) {
            foreach (array_keys(self::BAGIAN) as $bagian) {
                $kunci = "panggilan_{$bagian}_{$b['kode']}";
                $nilai[$kunci] = ($siap ? Pengaturan::ambil($kunci) : null) ?? Situs::panggilanBawaan($bagian, $b['kode']);
            }
        }
        $nilai['panggilan_link'] = $siap ? Pengaturan::ambil('panggilan_link') : null;

        return view('backend.calling.index', ['siap' => $siap, 'bahasa' => $bahasa, 'nilai' => $nilai, 'bagian' => self::BAGIAN]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('pengaturan'), 503, 'Tabel pengaturan belum dibuat. Jalankan migration hero dulu.');

        $aturan = ['panggilan_link' => ['nullable', 'string', 'max:255']];
        $nama = ['panggilan_link' => 'Link Tombol'];
        foreach (Bahasa::daftar() as $b) {
            foreach (self::BAGIAN as $bagian => [$label, , $maks]) {
                $kunci = "panggilan_{$bagian}_{$b['kode']}";
                // Indonesia wajib diisi (selain itu boleh kosong = teks bawaan bahasa itu).
                $aturan[$kunci] = [$b['kode'] === Bahasa::UTAMA ? 'required' : 'nullable', 'string', 'max:'.$maks];
                $nama[$kunci] = $label.' ('.$b['nama'].')';
            }
        }

        Pengaturan::simpanBanyak($request->validate($aturan, [], $nama));

        return redirect()->route('admin.calling.index')->with('success', 'Panggilan Kami berhasil disimpan.');
    }
}
