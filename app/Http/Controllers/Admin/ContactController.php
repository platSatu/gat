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
 * Admin "Kontak": halaman /kontak.
 *   Bersama (semua bahasa): telepon, WhatsApp, email, alamat, link Google Maps.
 *   Per bahasa            : judul, paragraf pembuka, keterangan jam telepon, kalimat ajakan Memberi.
 * Disimpan di tabel `pengaturan` (kunci kontak_*); dibaca halaman publik lewat Situs::kontak().
 */
class ContactController extends Controller
{
    /** Data bersama => [label, panjang maks, keterangan]. */
    public const UMUM = [
        'telepon' => ['Nomor Telepon', 40, 'Mis. (021) 87950639. Link "klik untuk menelepon" dibuat otomatis. Kosongkan untuk menyembunyikan.'],
        'whatsapp' => ['WhatsApp', 255, 'Opsional. Nomor (mis. 0812 3456 7890) atau link wa.me. Kalau diisi, muncul baris WhatsApp di kartu kontak.'],
        'email' => ['Email', 120, 'Kosongkan untuk menyembunyikan.'],
        'alamat' => ['Alamat', 300, 'Kosongkan untuk menyembunyikan.'],
        'maps' => ['Link Google Maps', 500, 'Opsional. Kosongkan = otomatis mencari alamat di atas di Google Maps.'],
    ];

    /** Teks per bahasa => [label, jenis, panjang maks, keterangan]. */
    public const BAGIAN = [
        'judul' => ['Judul', 'text', 80, 'Mis. "Mari Terhubung!".'],
        'intro' => ['Paragraf Pembuka', 'textarea', 500, 'Teks di bawah judul.'],
        'jam' => ['Keterangan Jam Telepon', 'text', 80, 'Tampil di belakang nomor telepon, mis. "(09.00 - 16.00) No Call". Boleh dikosongkan.'],
        'memberi' => ['Kalimat Ajakan Memberi', 'text', 200, 'Baris terakhir kartu kontak, menuju halaman Memberi. Hanya bagian yang ditulis dalam [kurung siku] yang bisa diklik, mis. "Ambil bagian dalam mendukung pelayanan kami ([klik disini])". Tanpa kurung siku: frasa "klik disini" otomatis jadi link; kalau tidak ada juga, seluruh baris bisa diklik.'],
    ];

    public function index(): View
    {
        $siap = Schema::hasTable('pengaturan');
        $bahasa = Bahasa::daftar();
        $tersimpan = $siap && Pengaturan::ambil('kontak_tersimpan') === '1';

        $nilai = [];
        foreach (array_keys(self::UMUM) as $k) {
            $nilai['kontak_'.$k] = $tersimpan ? Pengaturan::ambil('kontak_'.$k) : (Situs::KONTAK_UMUM_BAWAAN[$k] ?? null);
        }
        foreach ($bahasa as $b) {
            foreach (array_keys(self::BAGIAN) as $bagian) {
                $kunci = "kontak_{$bagian}_{$b['kode']}";
                $isian = $siap ? Pengaturan::ambil($kunci) : null;
                // Jam boleh sengaja dikosongkan; bagian lain kembali ke teks bawaan kalau kosong.
                $nilai[$kunci] = $isian ?? (($bagian === 'jam' && $tersimpan) ? null : Situs::kontakBawaan($bagian, $b['kode']));
            }
        }

        return view('backend.contact.index', ['siap' => $siap, 'bahasa' => $bahasa, 'nilai' => $nilai, 'umum' => self::UMUM, 'bagian' => self::BAGIAN]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('pengaturan'), 503, 'Tabel pengaturan belum dibuat. Jalankan migration hero dulu.');

        // Link Google Maps tanpa http(s) dilengkapi otomatis.
        $maps = trim((string) $request->input('kontak_maps'));
        if ($maps !== '' && ! preg_match('#^https?://#i', $maps)) {
            $request->merge(['kontak_maps' => 'https://'.ltrim($maps, '/')]);
        }

        $aturan = [
            'kontak_telepon' => ['nullable', 'string', 'max:40', 'regex:/^[\d\s()+\-.]+$/'],
            'kontak_whatsapp' => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/\S+|\+?[\d\s\-()]{8,20})$/'],
            'kontak_email' => ['nullable', 'email', 'max:120'],
            'kontak_alamat' => ['nullable', 'string', 'max:300'],
            'kontak_maps' => ['nullable', 'url:http,https', 'max:500'],
        ];
        $nama = [];
        foreach (self::UMUM as $k => [$label]) {
            $nama['kontak_'.$k] = $label;
        }
        foreach (Bahasa::daftar() as $b) {
            foreach (self::BAGIAN as $bagian => [$label, , $maks]) {
                $kunci = "kontak_{$bagian}_{$b['kode']}";
                $wajib = $b['kode'] === Bahasa::UTAMA && $bagian !== 'jam';
                $aturan[$kunci] = [$wajib ? 'required' : 'nullable', 'string', 'max:'.$maks];
                $nama[$kunci] = $label.' ('.$b['nama'].')';
            }
        }
        $valid = $request->validate($aturan, [
            'kontak_telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda kurung, + atau -.',
            'kontak_whatsapp.regex' => 'WhatsApp diisi nomor (mis. 0812 3456 7890) atau link https://wa.me/...',
        ], $nama);

        // Semua kunci disimpan (yang kosong jadi null), lalu tandai sudah pernah disimpan.
        $data = [];
        foreach (array_keys($aturan) as $kunci) {
            $data[$kunci] = $valid[$kunci] ?? null;
        }
        $data['kontak_tersimpan'] = '1';
        Pengaturan::simpanBanyak($data);

        return redirect()->route('admin.contact.index')->with('success', 'Halaman Kontak berhasil disimpan.');
    }
}
