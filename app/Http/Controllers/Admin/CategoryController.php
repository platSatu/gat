<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CRUD Kategori Artikel di admin: nama & keterangan (tab per bahasa) + thumbnail untuk kartu kategori di website.
 * Thumbnail disimpan di public/uploads/kategori/; yang dihapus otomatis hanya file di folder itu.
 */
class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $kategori = Category::query()
            ->withCount('articles')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search')->trim().'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('backend.categories.index', [
            'kategori' => $kategori,
            'adaSlug' => $this->adaKolom('slug'),
            'v2' => Category::kolomV2Siap(),
        ]);
    }

    public function create(): View
    {
        return view('backend.categories.form', ['category' => new Category(), 'v2' => Category::kolomV2Siap()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->data($request);
        if (Category::kolomV2Siap()) {
            $data['thumbnail'] = $this->simpanGambar($request, $data['name']);
        }

        $category = Category::create($data);
        $category->simpanSemuaTerjemahan((array) $request->input('tr', []));

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil dibuat.');
    }

    public function edit(Category $category): View
    {
        return view('backend.categories.form', ['category' => $category, 'v2' => Category::kolomV2Siap()]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->data($request, $category);

        if (Category::kolomV2Siap()) {
            if ($request->hasFile('thumbnail')) {
                $data['thumbnail'] = $this->simpanGambar($request, $data['name']);
                $this->hapusFileLokal($category->thumbnail);
            } elseif ($request->boolean('hapus_thumbnail')) {
                $this->hapusFileLokal($category->thumbnail);
                $data['thumbnail'] = null;
            }
        }

        $category->update($data);
        $category->simpanSemuaTerjemahan((array) $request->input('tr', []));

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Jangan sampai artikel kehilangan kategorinya.
        if ($category->articles()->exists()) {
            return back()->with('error', 'Kategori "'.$category->name.'" masih dipakai '.$category->articles()->count().' artikel, jadi tidak bisa dihapus.');
        }

        if (Category::kolomV2Siap()) {
            $this->hapusFileLokal($category->thumbnail);
        }
        if (Category::terjemahanSiap()) {
            $category->translations()->delete(); // tanpa foreign key, jadi dihapus manual
        }
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil dihapus.');
    }

    private function data(Request $request, ?Category $category = null): array
    {
        $v2 = Category::kolomV2Siap();

        $valid = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:300'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ...Category::aturanTerjemahan(['name' => 100, 'description' => 300]),
        ], [], [
            'name' => 'Name', 'description' => 'Description', 'thumbnail' => 'Thumbnail',
            'tr.*.name' => 'Name (terjemahan)', 'tr.*.description' => 'Description (terjemahan)',
        ]);

        $data = ['name' => $valid['name']];
        if ($v2) {
            $data['description'] = filled($valid['description'] ?? null) ? trim($valid['description']) : null;
        }

        // Kolom slug hanya diisi kalau memang ada di tabel `categories`.
        if ($this->adaKolom('slug')) {
            $data['slug'] = Str::slug($data['name']);
        }

        return $data;
    }

    private function simpanGambar(Request $request, string $nama): ?string
    {
        if (! $request->hasFile('thumbnail')) {
            return null;
        }

        $file = $request->file('thumbnail');
        $namaFile = Str::limit(Str::slug($nama) ?: 'kategori', 100, '').'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4))
            .'.'.strtolower($file->getClientOriginalExtension());
        $file->move(public_path(Category::FOLDER), $namaFile);

        return Category::FOLDER.'/'.$namaFile;
    }

    /** Hapus file hanya kalau ada di public/uploads/kategori. */
    private function hapusFileLokal(?string $path): void
    {
        if (blank($path) || preg_match('#^https?://#i', $path)) {
            return;
        }

        $file = realpath(public_path(ltrim($path, '/'))) ?: '';
        $folder = realpath(public_path(Category::FOLDER)) ?: public_path(Category::FOLDER);
        if ($file !== '' && str_starts_with($file, $folder.DIRECTORY_SEPARATOR) && File::isFile($file)) {
            File::delete($file);
        }
    }

    private function adaKolom(string $kolom): bool
    {
        static $cache = [];

        return $cache[$kolom] ??= Schema::hasColumn('categories', $kolom);
    }
}
