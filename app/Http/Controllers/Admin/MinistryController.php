<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MinistryPage;
use App\Models\Pengaturan;
use App\Support\Situs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CRUD Pelayanan (tabel `ministry_pages`) + terjemahan (`ministry_page_translations`).
 * File baru (foto, latar, video) disimpan di public/uploads/pelayanan/; yang dihapus otomatis hanya file di folder itu.
 */
class MinistryController extends Controller
{
    private const FOLDER = 'uploads/pelayanan';

    private const KOLOM_FILE = ['image', 'background', 'video'];

    public function index(): View
    {
        $siap = Schema::hasTable('ministry_pages');

        $items = $siap
            ? MinistryPage::query()->urut()
                ->when(MinistryPage::terjemahanSiap(), fn ($q) => $q->withCount('translations as punya_en'))
                ->get()
            : collect();

        $latar = Situs::latarPelayanan();

        return view('backend.ministries.index', compact('items', 'siap', 'latar'));
    }

    /** Latar header halaman /pelayanan: pilih video atau gambar, file kosong = bawaan. */
    public function latar(Request $request): RedirectResponse
    {
        $request->validate([
            'jenis' => ['required', 'in:video,gambar'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:51200'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hapus_video' => ['nullable', 'boolean'],
            'hapus_gambar' => ['nullable', 'boolean'],
        ], [
            'video.max' => 'Video maksimal 50 MB. Perkecil dulu (mis. 1080p, ±30 detik, tanpa suara).',
        ], ['video' => 'Video', 'gambar' => 'Gambar']);

        foreach (['video', 'gambar'] as $input) {
            $kunci = 'pelayanan_latar_'.$input;
            $lama = Pengaturan::ambil($kunci);

            if ($request->hasFile($input)) {
                Pengaturan::simpan($kunci, $this->simpanFile($request->file($input), 'latar-'.$input));
                $this->hapusFileLokal($lama);
            } elseif ($request->boolean('hapus_'.$input)) {
                Pengaturan::simpan($kunci, null);
                $this->hapusFileLokal($lama);
            }
        }
        Pengaturan::simpan('pelayanan_latar_jenis', $request->input('jenis') === 'gambar' ? 'gambar' : null);

        return redirect()->route('admin.ministries.index')->with('success', 'Latar halaman Pelayanan berhasil disimpan.');
    }

    public function create(): View
    {
        $this->pastikanTabel();

        return view('backend.ministries.form', ['item' => new MinistryPage([
            'status' => true,
            'sort_order' => (int) MinistryPage::max('sort_order') + 1,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanTabel();
        $item = new MinistryPage;
        $data = $this->prosesFile($request, $item, $this->validasi($request, $item));

        $item = MinistryPage::create($data);
        $item->simpanSemuaTerjemahan((array) $request->input('tr', []));

        return redirect()->route('admin.ministries.index')->with('success', 'Pelayanan berhasil dibuat.');
    }

    public function edit(MinistryPage $ministry): View
    {
        return view('backend.ministries.form', ['item' => $ministry]);
    }

    public function update(Request $request, MinistryPage $ministry): RedirectResponse
    {
        $data = $this->prosesFile($request, $ministry, $this->validasi($request, $ministry));

        $ministry->update($data);
        $ministry->simpanSemuaTerjemahan((array) $request->input('tr', []));

        return redirect()->route('admin.ministries.index')->with('success', 'Pelayanan berhasil diperbarui.');
    }

    public function destroy(MinistryPage $ministry): RedirectResponse
    {
        foreach (self::KOLOM_FILE as $kolom) {
            $this->hapusFileLokal($ministry->{$kolom});
        }
        $ministry->delete();

        return redirect()->route('admin.ministries.index')->with('success', 'Pelayanan berhasil dihapus.');
    }

    /** Geser urutan satu langkah ke atas/bawah. */
    public function move(MinistryPage $ministry, string $arah): RedirectResponse
    {
        $ids = MinistryPage::query()->urut()->pluck('id')->values()->all();
        $i = array_search($ministry->id, $ids, true);
        $j = $arah === 'up' ? $i - 1 : $i + 1;

        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $n => $id) {
                MinistryPage::whereKey($id)->update(['sort_order' => $n + 1]);
            }
        }

        return redirect()->route('admin.ministries.index');
    }

    private function pastikanTabel(): void
    {
        abort_unless(Schema::hasTable('ministry_pages'), 503, 'Tabel ministry_pages belum dibuat. Jalankan migration-nya dulu.');
    }

    private function validasi(Request $request, MinistryPage $item): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        $gambar = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('ministry_pages', 'slug')->ignore($item->id)],
            'tagline' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string'],
            'image' => [$item->exists ? 'nullable' : 'required', ...array_slice($gambar, 1)],
            'background' => $gambar,
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:1048576'], // 1 GB (batas server: lihat php.ini & nginx)
            'video_url' => ['nullable', 'string', 'max:255'],
            'button_text' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'status' => ['nullable', 'boolean'],
            'hapus' => ['nullable', 'array'],
            'hapus.*' => ['in:background,video'],
            ...MinistryPage::aturanTerjemahan(['name' => 255, 'tagline' => 255, 'excerpt' => 2000, 'button_text' => 255]),
        ], [], [
            'name' => 'Name', 'image' => 'Foto / poster video', 'background' => 'Background', 'video' => 'Video',
            'video_url' => 'Link video', 'sort_order' => 'Urutan', 'tr.*.name' => 'Name (terjemahan)',
        ]);

        $data['status'] = $request->boolean('status');

        return collect($data)->except(['tr', 'hapus', ...self::KOLOM_FILE])->all();
    }

    private function prosesFile(Request $request, MinistryPage $item, array $data): array
    {
        $hapus = (array) $request->input('hapus', []);

        foreach (self::KOLOM_FILE as $kolom) {
            if ($request->hasFile($kolom)) {
                $data[$kolom] = $this->simpanFile($request->file($kolom), $data['slug'].'-'.$kolom);
                $this->hapusFileLokal($item->{$kolom});
            } elseif (in_array($kolom, $hapus, true)) {
                $this->hapusFileLokal($item->{$kolom});
                $data[$kolom] = null;
            }
        }

        return $data;
    }

    private function simpanFile(UploadedFile $file, string $nama): string
    {
        $namaFile = Str::limit($nama, 120, '').'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4))
            .'.'.strtolower($file->getClientOriginalExtension());
        $file->move(public_path(self::FOLDER), $namaFile);

        return self::FOLDER.'/'.$namaFile;
    }

    /** Hapus file hanya kalau ada di public/uploads/pelayanan. */
    private function hapusFileLokal(?string $path): void
    {
        if (blank($path) || preg_match('#^https?://#i', $path)) {
            return;
        }

        $file = realpath(public_path(ltrim($path, '/'))) ?: '';
        $folder = realpath(public_path(self::FOLDER)) ?: public_path(self::FOLDER);
        if ($file !== '' && str_starts_with($file, $folder.DIRECTORY_SEPARATOR) && File::isFile($file)) {
            File::delete($file);
        }
    }
}
