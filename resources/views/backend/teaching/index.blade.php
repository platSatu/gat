@extends('layouts.backend')

@section('title', 'Pengajaran')
@section('breadcrumb')<li class="breadcrumb-item active">Pengajaran</li>@endsection

@section('content')
    {{-- Kartu halaman /pengajaran, urut seperti tampil di website (2 per baris). Tombol ▲▼ untuk mengubah urutan. --}}
    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">Pengajaran</h1>

            @unless ($siap)
                <div class="alert alert-warning">
                    Tabel <code>teaching_cards</code> belum ada di database. Jalankan
                    <code>php artisan migrate --path=database/migrations/2026_12_14_300000_create_teaching_cards_table.php</code>
                    atau impor <code>database/sql/teaching_cards.sql</code> lewat phpMyAdmin.
                </div>
            @else
                <a href="{{ route('admin.teaching.create') }}" class="btn btn-primary mb-3">Tambah Kartu</a>
                <a href="{{ route('teaching') }}" target="_blank" rel="noopener" class="btn btn-link mb-3">Lihat halaman Pengajaran</a>

                <div class="table-responsive">
                    <table class="table table-hover mb-0 admin-table">
                        <thead>
                            <tr>
                                <th style="width: 90px">Urutan</th>
                                <th>Judul</th>
                                <th>Tombol &amp; Link</th>
                                <th>Status</th>
                                <th style="width: 150px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                <tr>
                                    <td class="text-nowrap">
                                        <span class="mr-1">{{ $loop->iteration }}</span>
                                        @foreach (['up' => '▲', 'down' => '▼'] as $arah => $ikon)
                                            <form method="POST" action="{{ route('admin.teaching.move', [$item, $arah]) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-light btn-sm px-2" title="{{ $arah === 'up' ? 'Naikkan' : 'Turunkan' }}"
                                                    @disabled(($arah === 'up' && $loop->parent->first) || ($arah === 'down' && $loop->parent->last))>{{ $ikon }}</button>
                                            </form>
                                        @endforeach
                                    </td>
                                    <td>
                                        @if ($item->punya_en)<span class="badge badge-info mr-1" title="Sudah diterjemahkan ke {{ $item->punya_en }} bahasa">{{ $item->punya_en }} bhs</span>@endif
                                        <strong>{{ $item->title }}</strong>
                                    </td>
                                    <td class="small">
                                        {{ $item->button_text ?: 'Selengkapnya' }}<br>
                                        @if ($item->url)<a href="{{ $item->url }}" target="_blank" rel="noopener" class="text-muted">{{ \Illuminate\Support\Str::limit($item->link, 40) }}</a>@endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $item->status ? 'badge-success' : 'badge-secondary' }}">{{ $item->status ? 'Active' : 'Inactive' }}</span>
                                    </td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('admin.teaching.edit', $item) }}" class="btn btn-warning btn-sm">Edit</a>
                                        <form method="POST" action="{{ route('admin.teaching.destroy', $item) }}" class="d-inline"
                                            onsubmit="return confirm('Hapus kartu ini dari halaman Pengajaran?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kartu.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endunless
        </div>
    </div>
@endsection

@include('backend.partials.crud-styles')
