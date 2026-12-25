@extends('layouts.backend')

@section('title', 'Events')
@section('breadcrumb')<li class="breadcrumb-item active">Events</li>@endsection

@section('content')
    {{--
        Daftar Events (Kegiatan Mendatang). Event Active dengan tanggal hari ini atau nanti tampil di halaman /kegiatan
        (kotak "Kegiatan Mendatang", yang tanggalnya paling dekat). Switch di kolom Status langsung mengubah Active/Inactive.
    --}}
    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">Events</h1>
            <p class="text-muted">Tampil di halaman Kegiatan sebagai <strong>Kegiatan Mendatang</strong>: event yang <em>Active</em> dengan tanggal paling dekat (hari ini atau setelahnya). Event yang tanggalnya sudah lewat otomatis tidak tampil.</p>

            {{-- Switch kotak Gatsu News di halaman /kegiatan: mati = halaman jadi 2 kolom (Kegiatan Mendatang | Kegiatan Sebelumnya). --}}
            <form method="POST" action="{{ route('admin.events.gatsu-news') }}" class="border rounded p-3 mb-3">
                @csrf
                <input type="hidden" name="tampil" value="0">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="tampil-gatsu-news" name="tampil" value="1" @checked($gatsuNews) onchange="this.form.submit()">
                    <label class="custom-control-label" for="tampil-gatsu-news"><strong>Tampilkan Gatsu News</strong> di halaman Kegiatan</label>
                </div>
                <small class="text-muted d-block mt-1">Aktif = 3 kotak (Kegiatan Mendatang, Kegiatan Sebelumnya, Gatsu News). Nonaktif = 2 kolom kiri-kanan.</small>
            </form>

            @if (! $siap)
                <div class="alert alert-warning mb-0">
                    Tabel upcoming_events belum ada di database. Jalankan:
                    <code>php artisan migrate --path=database/migrations/2026_12_14_110000_create_upcoming_events_table.php</code>
                </div>
            @else
                <a href="{{ route('admin.events.create') }}" class="btn btn-primary mb-3">Create New Event</a>

                <form method="GET" action="{{ route('admin.events.index') }}" class="input-group mb-3">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search events...">
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover mb-0 admin-table">
                        <thead>
                            <tr>
                                <th style="width: 110px">Image</th>
                                <th>Title</th>
                                <th>Date</th>
                                <th>Link</th>
                                <th>Status</th>
                                <th style="width: 150px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($events as $item)
                                <tr>
                                    <td>
                                        @if ($item->image_url)
                                            <img src="{{ $item->image_url }}" alt="" class="admin-thumb" loading="lazy">
                                        @endif
                                    </td>
                                    <td>
                                        @if ($item->punya_en)<span class="badge badge-info mr-1" title="Sudah diterjemahkan ke {{ $item->punya_en }} bahasa">{{ $item->punya_en }} bhs</span>@endif
                                        {{ $item->title }}
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $item->event_date?->translatedFormat('j M Y') }}
                                        @if ($item->event_date?->isPast() && ! $item->event_date->isToday())
                                            <br><small class="text-muted">sudah lewat</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($item->url)
                                            <a href="{{ $item->url }}" target="_blank" rel="noopener" class="text-muted">{{ \Illuminate\Support\Str::limit($item->link, 30) }}</a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.events.toggle', $item) }}" class="m-0">
                                            @csrf
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="status-{{ $item->id }}" @checked($item->status) onchange="this.form.submit()">
                                                <label class="custom-control-label" for="status-{{ $item->id }}">{{ $item->status ? 'Active' : 'Inactive' }}</label>
                                            </div>
                                        </form>
                                    </td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('admin.events.edit', $item) }}" class="btn btn-warning btn-sm">Edit</a>
                                        <form method="POST" action="{{ route('admin.events.destroy', $item) }}" class="d-inline"
                                            onsubmit="return confirm('Hapus event ini beserta gambarnya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada event.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">{{ $events->links('pagination::bootstrap-4') }}</div>
            @endif
        </div>
    </div>
@endsection

@include('backend.partials.crud-styles')
