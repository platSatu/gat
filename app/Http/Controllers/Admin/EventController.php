<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Pengaturan;
use App\Support\Situs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * CRUD Events (Kegiatan Mendatang) di admin: title, description (tab per bahasa), image, date, link (opsional), status.
 * Gambar baru disimpan di public/uploads/events/; yang dihapus otomatis hanya file di folder itu.
 */
class EventController extends Controller
{
    private const FOLDER = 'uploads/events';

    public function index(Request $request): View
    {
        $siap = Schema::hasTable('upcoming_events');

        $events = $siap
            ? Event::query()
                ->when(Event::terjemahanSiap(), fn ($q) => $q->withCount('translations as punya_en'))
                ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%'.$request->string('search')->trim().'%'))
                ->orderByDesc('event_date')->orderByDesc('id')
                ->paginate(10)
                ->withQueryString()
            : null;

        $gatsuNews = Situs::gatsuNewsTampil();

        return view('backend.events.index', compact('events', 'siap', 'gatsuNews'));
    }

    public function create(): View
    {
        $this->pastikanTabel();

        return view('backend.events.form', ['event' => new Event(['status' => true, 'event_date' => today()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanTabel();
        $data = $this->validasi($request, baru: true);
        $data['image'] = $this->simpanGambar($request, $data['title']);

        $event = Event::create($data);
        $event->simpanSemuaTerjemahan((array) $request->input('tr', []));

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dibuat.');
    }

    public function edit(Event $event): View
    {
        return view('backend.events.form', compact('event'));
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $data = $this->validasi($request, baru: false);

        if ($request->hasFile('image')) {
            $data['image'] = $this->simpanGambar($request, $data['title']);
            $this->hapusFileLokal($event->image);
        }

        $event->update($data);
        $event->simpanSemuaTerjemahan((array) $request->input('tr', []));

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil diperbarui.');
    }

    /** Switch "Tampilkan Gatsu News" di halaman Kegiatan (pengaturan kegiatan_gatsu_news). */
    public function gatsuNews(Request $request): RedirectResponse
    {
        $tampil = $request->boolean('tampil');
        Pengaturan::simpanBanyak(['kegiatan_gatsu_news' => $tampil ? '1' : '0']);

        return back()->with('success', 'Gatsu News di halaman Kegiatan '.($tampil ? 'ditampilkan' : 'disembunyikan').'.');
    }

    /** Tombol switch Active/Inactive di daftar event. */
    public function toggle(Event $event): RedirectResponse
    {
        $event->update(['status' => ! $event->status]);

        return back()->with('success', 'Status "'.$event->title.'" diubah menjadi '.($event->status ? 'Active' : 'Inactive').'.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $this->hapusFileLokal($event->image);
        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dihapus.');
    }

    private function validasi(Request $request, bool $baru): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => [$baru ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'event_date' => ['required', 'date'],
            'link' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'boolean'],
            ...Event::aturanTerjemahan(['title' => 255]),
        ], [], [
            'title' => 'Title', 'image' => 'Image', 'event_date' => 'Date', 'link' => 'Link', 'tr.*.title' => 'Title (terjemahan)',
        ]);

        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'event_date' => $data['event_date'],
            'link' => filled($data['link'] ?? null) ? trim($data['link']) : null,
            'status' => $request->boolean('status'), // switch tidak dicentang = Inactive
        ];
    }

    private function simpanGambar(Request $request, string $judul): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $file = $request->file('image');
        $nama = Str::limit(Str::slug($judul) ?: 'event', 120, '').'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4))
            .'.'.strtolower($file->getClientOriginalExtension());
        $file->move(public_path(self::FOLDER), $nama);

        return self::FOLDER.'/'.$nama;
    }

    private function pastikanTabel(): void
    {
        abort_unless(Schema::hasTable('upcoming_events'), 503, 'Tabel upcoming_events belum dibuat. Jalankan migration-nya dulu.');
    }

    /** Hapus file hanya kalau ada di public/uploads/events. */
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
