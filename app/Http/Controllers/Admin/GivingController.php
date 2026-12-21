<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bahasa;
use App\Models\Pengaturan;
use App\Support\Situs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Admin "Memberi": halaman /memberi (dan /give versi Inggris).
 *   Per bahasa : judul, ayat, kalimat penutup, keterangan rekening (satu baris = satu baris di kartu).
 *   Bersama    : logo bank (gambar) dan nama bank (tampil kalau logo belum diunggah).
 * Disimpan di tabel `pengaturan` (kunci memberi_*); dibaca halaman publik lewat Situs::memberi().
 */
class GivingController extends Controller
{
    private const FOLDER = 'uploads/memberi';

    /** Bagian per bahasa => [label, jenis, panjang maks, keterangan]. */
    public const BAGIAN = [
        'judul' => ['Judul', 'text', 60, 'mis. "Memberi" / "GIVE".'],
        'ayat' => ['Ayat', 'textarea', 600, 'Teks ayat. Tekan Enter untuk baris baru (mis. sebelum "2 Kor 9:7").'],
        'penutup' => ['Kalimat Penutup', 'textarea', 300, 'Teks di bawah ayat.'],
        'rekening' => ['Keterangan Rekening', 'textarea', 1500, 'Tampil di kartu krem. Satu baris = satu baris di kartu (cabang, nomor rekening, atas nama, ...).'],
    ];

    public function index(): View
    {
        $siap = Schema::hasTable('pengaturan');
        $bahasa = Bahasa::daftar();

        $nilai = [];
        foreach ($bahasa as $b) {
            foreach (array_keys(self::BAGIAN) as $bagian) {
                $kunci = "memberi_{$bagian}_{$b['kode']}";
                $nilai[$kunci] = ($siap ? Pengaturan::ambil($kunci) : null) ?? Situs::memberiBawaan($bagian, $b['kode']);
            }
        }
        $nilai['memberi_bank'] = $siap ? (Pengaturan::ambil('memberi_bank') ?? 'BCA') : 'BCA';
        $nilai['memberi_logo'] = $siap ? Pengaturan::ambil('memberi_logo') : null;

        return view('backend.giving.index', ['siap' => $siap, 'bahasa' => $bahasa, 'nilai' => $nilai, 'bagian' => self::BAGIAN]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('pengaturan'), 503, 'Tabel pengaturan belum dibuat. Jalankan migration hero dulu.');

        $aturan = [
            'memberi_bank' => ['nullable', 'string', 'max:40'],
            'memberi_logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'hapus_logo' => ['nullable', 'boolean'],
        ];
        $nama = ['memberi_bank' => 'Nama Bank', 'memberi_logo' => 'Logo Bank'];
        foreach (Bahasa::daftar() as $b) {
            foreach (self::BAGIAN as $bagian => [$label, , $maks]) {
                $kunci = "memberi_{$bagian}_{$b['kode']}";
                $aturan[$kunci] = [$b['kode'] === Bahasa::UTAMA ? 'required' : 'nullable', 'string', 'max:'.$maks];
                $nama[$kunci] = $label.' ('.$b['nama'].')';
            }
        }
        $valid = $request->validate($aturan, [], $nama);

        $data = collect($valid)->except(['memberi_logo', 'hapus_logo'])->all();

        $lama = Pengaturan::ambil('memberi_logo');
        if ($request->hasFile('memberi_logo')) {
            $file = $request->file('memberi_logo');
            $namaFile = 'logo-bank-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4)).'.'.strtolower($file->getClientOriginalExtension());
            $file->move(public_path(self::FOLDER), $namaFile);
            $data['memberi_logo'] = self::FOLDER.'/'.$namaFile;
            $this->hapusFileLokal($lama);
        } elseif ($request->boolean('hapus_logo')) {
            $data['memberi_logo'] = null;
            $this->hapusFileLokal($lama);
        }

        Pengaturan::simpanBanyak($data);

        return redirect()->route('admin.giving.index')->with('success', 'Halaman Memberi berhasil disimpan.');
    }

    /** Hapus file hanya kalau ada di public/uploads/memberi. */
    private function hapusFileLokal(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        $file = realpath(public_path(ltrim($path, '/'))) ?: '';
        $folder = realpath(public_path(self::FOLDER)) ?: public_path(self::FOLDER);
        if ($file !== '' && str_starts_with($file, $folder.DIRECTORY_SEPARATOR) && File::isFile($file)) {
            File::delete($file);
        }
    }
}
