<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Highlight;
use App\Models\HighlightPhoto;
use App\Support\Gambar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * CRUD Highlights di admin (tabel `highlights`): judul, deskripsi, video, foto sampul, gambar latar, tanggal, status,
 * plus foto dokumentasi tanpa batas (tabel `highlight_photos`, banyak foto sekaligus). Foto dikompres otomatis (App\Support\Gambar).
 * Judul & isi English (tab English di form) disimpan di `highlight_translations`.
 * File baru disimpan di public/uploads/highlights/ (path relatif di kolom, sama seperti data lama "uploads/...").
 * Yang dihapus otomatis hanya file di folder itu; file lama di uploads/ tidak disentuh.
 */
class HighlightController extends Controller
{
    private const FOLDER = 'uploads/highlights';

    public function index(Request $request): View
    {
        $highlights = Highlight::query()
            ->when(Highlight::terjemahanSiap(), fn ($q) => $q->withCount('translations as punya_en'))
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%'.$request->string('search')->trim().'%'))
            ->terbaru()
            ->paginate(10, ['id', 'title', 'image1', 'bghighlights', 'video', 'date_post', 'status'])
            ->withQueryString();

        return view('backend.highlights.index', compact('highlights'));
    }

    public function create(): View
    {
        return view('backend.highlights.form', [
            'highlight' => new Highlight(['status' => 1, 'date_post' => now()]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, baru: true);
        $data = $this->prosesFile($request, new Highlight, $data);

        $highlight = Highlight::create($data);
        $highlight->simpanSemuaTerjemahan((array) $request->input('tr', []));
        $jumlah = $this->prosesFotoTambahan($request, $highlight);

        return redirect()->route('admin.highlights.index')->with('success', 'Highlight berhasil dibuat'.($jumlah ? " ($jumlah foto ditambahkan)" : '').'.');
    }

    public function edit(Highlight $highlight): View
    {
        return view('backend.highlights.form', compact('highlight'));
    }

    public function update(Request $request, Highlight $highlight): RedirectResponse
    {
        $data = $this->validasi($request, baru: false);
        $data = $this->prosesFile($request, $highlight, $data);

        $highlight->update($data);
        $highlight->simpanSemuaTerjemahan((array) $request->input('tr', []));
        $jumlah = $this->prosesFotoTambahan($request, $highlight);

        return redirect()->route('admin.highlights.edit', $highlight)->with('success', 'Highlight berhasil diperbarui'.($jumlah ? " ($jumlah foto ditambahkan)" : '').'.');
    }

    public function destroy(Highlight $highlight): RedirectResponse
    {
        foreach ($this->kolomFile() as $kolom) {
            $this->hapusFileLokal($highlight->{$kolom});
        }
        if (Highlight::fotoTambahanSiap()) {
            foreach ($highlight->photos as $foto) {
                $this->hapusFileLokal($foto->path);
            }
            $highlight->photos()->delete(); // tanpa foreign key, jadi dihapus manual
        }
        $highlight->delete();

        return redirect()->route('admin.highlights.index')->with('success', 'Highlight berhasil dihapus.');
    }

    /** image1..image8, bghighlights, video */
    private function kolomFile(): array
    {
        return [...Highlight::KOLOM_FOTO, 'bghighlights', 'video'];
    }

    private function validasi(Request $request, bool $baru): array
    {
        $gambar = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:25600']; // 25 MB, lalu dikompres otomatis

        $aturan = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'date_post' => ['required', 'date'],
            'status' => ['required', 'in:0,1'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:1048576'], // 1 GB (batas server: php.ini & nginx)
            'bghighlights' => $gambar,
            ...Highlight::aturanTerjemahan(['title' => 255]),
            // Foto dokumentasi tambahan: banyak sekaligus (maks 60 per simpan), dikompres otomatis saat disimpan.
            'foto_baru' => ['nullable', 'array', 'max:60'],
            'foto_baru.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:25600'],
            'hapus_foto' => ['nullable', 'array'],
            'hapus_foto.*' => ['integer'],
            'hapus' => ['nullable', 'array'],
            'hapus.*' => ['in:'.implode(',', $this->kolomFile())],
        ];
        foreach (Highlight::KOLOM_FOTO as $kolom) {
            $aturan[$kolom] = $gambar;
        }
        // Kartu di beranda memakai Foto 1, jadi wajib diisi saat membuat highlight baru.
        if ($baru) {
            $aturan['image1'] = ['required', ...array_slice($gambar, 1)];
        }

        $label = ['tr.*.title' => 'Title (terjemahan)', 'title' => 'Title', 'date_post' => 'Date Post', 'video' => 'Video', 'bghighlights' => 'Background',
            'foto_baru' => 'Tambah foto', 'foto_baru.*' => 'Foto tambahan'];
        foreach (Highlight::KOLOM_FOTO as $i => $kolom) {
            $label[$kolom] = $i === 0 ? 'Foto sampul' : 'Foto '.($i + 1);
        }

        $data = $request->validate($aturan, [], $label);

        return collect($data)->only(['title', 'description', 'date_post', 'status'])->all();
    }

    /** Simpan file yang diunggah, kosongkan kolom yang dicentang "hapus", hapus file lokal yang diganti. */
    private function prosesFile(Request $request, Highlight $highlight, array $data): array
    {
        $hapus = (array) $request->input('hapus', []);
        $dasar = Str::slug($data['title']) ?: 'highlight';

        foreach ($this->kolomFile() as $kolom) {
            if ($request->hasFile($kolom)) {
                $data[$kolom] = $kolom === 'video'
                    ? $this->simpanFile($request->file($kolom), $dasar.'-'.$kolom)
                    : Gambar::simpan($request->file($kolom), self::FOLDER, $dasar.'-'.$kolom); // foto dikompres
                $this->hapusFileLokal($highlight->{$kolom});
            } elseif (in_array($kolom, $hapus, true) && $kolom !== 'image1') {
                $this->hapusFileLokal($highlight->{$kolom});
                $data[$kolom] = null;
            }
        }

        return $data;
    }

    /** Hapus foto tambahan yang dicentang, lalu simpan foto baru (dikompres). Mengembalikan jumlah foto baru. */
    private function prosesFotoTambahan(Request $request, Highlight $highlight): int
    {
        if (! Highlight::fotoTambahanSiap()) {
            return 0;
        }

        $hapus = array_map('intval', (array) $request->input('hapus_foto', []));
        if ($hapus) {
            $highlight->photos()->whereIn('id', $hapus)->get()->each(function (HighlightPhoto $foto) {
                $this->hapusFileLokal($foto->path);
                $foto->delete();
            });
        }

        $files = array_filter((array) $request->file('foto_baru', []));
        if (! $files) {
            return 0;
        }

        $urutan = (int) $highlight->photos()->max('sort_order');
        $dasar = (Str::slug($highlight->title) ?: 'highlight').'-foto';
        foreach (array_values($files) as $file) {
            $highlight->photos()->create([
                'path' => Gambar::simpan($file, self::FOLDER, $dasar),
                'sort_order' => ++$urutan,
            ]);
        }

        return count($files);
    }

    private function simpanFile(UploadedFile $file, string $nama): string
    {
        $namaFile = Str::limit($nama, 120, '').'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4))
            .'.'.strtolower($file->getClientOriginalExtension());
        $file->move(public_path(self::FOLDER), $namaFile);

        return self::FOLDER.'/'.$namaFile;
    }

    /** Hapus file hanya kalau ada di public/uploads/highlights (file dari website lama tidak disentuh). */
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
