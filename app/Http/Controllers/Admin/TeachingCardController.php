<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeachingCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * CRUD kartu halaman Pengajaran (tabel `teaching_cards`) + terjemahan (`teaching_card_translations`).
 * Kartu tampil di /pengajaran sesuai urutan, 2 per baris; kartu baru tersusun ke bawah.
 */
class TeachingCardController extends Controller
{
    public function index(): View
    {
        $siap = Schema::hasTable('teaching_cards');

        $items = $siap
            ? TeachingCard::query()->urut()
                ->when(TeachingCard::terjemahanSiap(), fn ($q) => $q->withCount('translations as punya_en'))
                ->get()
            : collect();

        return view('backend.teaching.index', compact('items', 'siap'));
    }

    public function create(): View
    {
        $this->pastikanTabel();

        return view('backend.teaching.form', ['item' => new TeachingCard([
            'status' => true,
            'sort_order' => (int) TeachingCard::max('sort_order') + 1,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanTabel();
        $item = TeachingCard::create($this->validasi($request));
        $item->simpanSemuaTerjemahan((array) $request->input('tr', []));

        return redirect()->route('admin.teaching.index')->with('success', 'Kartu Pengajaran berhasil dibuat.');
    }

    public function edit(TeachingCard $teaching): View
    {
        return view('backend.teaching.form', ['item' => $teaching]);
    }

    public function update(Request $request, TeachingCard $teaching): RedirectResponse
    {
        $teaching->update($this->validasi($request));
        $teaching->simpanSemuaTerjemahan((array) $request->input('tr', []));

        return redirect()->route('admin.teaching.index')->with('success', 'Kartu Pengajaran berhasil diperbarui.');
    }

    public function destroy(TeachingCard $teaching): RedirectResponse
    {
        $teaching->delete();

        return redirect()->route('admin.teaching.index')->with('success', 'Kartu Pengajaran berhasil dihapus.');
    }

    /** Geser urutan satu langkah ke atas/bawah. */
    public function move(TeachingCard $teaching, string $arah): RedirectResponse
    {
        $ids = TeachingCard::query()->urut()->pluck('id')->values()->all();
        $i = array_search($teaching->id, $ids, true);
        $j = $arah === 'up' ? $i - 1 : $i + 1;

        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $n => $id) {
                TeachingCard::whereKey($id)->update(['sort_order' => $n + 1]);
            }
        }

        return redirect()->route('admin.teaching.index');
    }

    private function pastikanTabel(): void
    {
        abort_unless(Schema::hasTable('teaching_cards'), 503, 'Tabel teaching_cards belum dibuat. Jalankan migration-nya dulu.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'button_text' => ['nullable', 'string', 'max:255'],
            'link' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'status' => ['nullable', 'boolean'],
            ...TeachingCard::aturanTerjemahan(['title' => 255, 'description' => 5000, 'button_text' => 255]),
        ], [], [
            'title' => 'Title', 'button_text' => 'Tulisan tombol', 'link' => 'Link', 'sort_order' => 'Urutan', 'tr.*.title' => 'Title (terjemahan)',
        ]);

        $data['status'] = $request->boolean('status');
        $data['link'] = trim($data['link']);

        return collect($data)->except('tr')->all();
    }
}
