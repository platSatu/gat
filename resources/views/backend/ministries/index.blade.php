@extends('layouts.backend')

@section('title', 'Pelayanan')
@section('breadcrumb')<li class="breadcrumb-item active">Pelayanan</li>@endsection

@section('content')
    {{-- Daftar pelayanan (/pelayanan & /pelayanan/{slug}), urut seperti tampil di website. Tombol ▲▼ untuk mengubah urutan. --}}
    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">Pelayanan</h1>

            @unless ($siap)
                <div class="alert alert-warning">
                    Tabel <code>ministry_pages</code> belum ada di database. Jalankan
                    <code>php artisan migrate --path=database/migrations/2026_12_14_200000_create_ministry_pages_table.php</code>
                    atau impor <code>database/sql/ministry_pages.sql</code> lewat phpMyAdmin.
                </div>
            @else
                <a href="{{ route('admin.ministries.create') }}" class="btn btn-primary mb-3">Tambah Pelayanan</a>
                <a href="{{ route('ministry') }}" target="_blank" rel="noopener" class="btn btn-link mb-3">Lihat halaman Pelayanan</a>

                <div class="table-responsive">
                    <table class="table table-hover mb-0 admin-table">
                        <thead>
                            <tr>
                                <th style="width: 90px">Urutan</th>
                                <th style="width: 130px">Foto</th>
                                <th>Name &amp; Slug</th>
                                <th>Video</th>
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
                                            <form method="POST" action="{{ route('admin.ministries.move', [$item, $arah]) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-light btn-sm px-2" title="{{ $arah === 'up' ? 'Naikkan' : 'Turunkan' }}"
                                                    @disabled(($arah === 'up' && $loop->parent->first) || ($arah === 'down' && $loop->parent->last))>{{ $ikon }}</button>
                                            </form>
                                        @endforeach
                                    </td>
                                    <td>
                                        @if ($item->image_url)
                                            <img src="{{ $item->image_url }}" alt="" class="admin-thumb" loading="lazy">
                                        @endif
                                    </td>
                                    <td>
                                        @if ($item->punya_en)<span class="badge badge-info mr-1" title="Sudah diterjemahkan ke {{ $item->punya_en }} bahasa">{{ $item->punya_en }} bhs</span>@endif
                                        <strong>{{ $item->name }}</strong><br>
                                        @if ($item->status)
                                            <a href="{{ route('ministry.show', $item) }}" target="_blank" rel="noopener" class="text-muted small">/pelayanan/{{ $item->slug }}</a>
                                        @else
                                            <span class="text-muted small">/pelayanan/{{ $item->slug }}</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ $item->video ? 'File' : ($item->video_url ? 'Link' : '-') }}</td>
                                    <td>
                                        <span class="badge {{ $item->status ? 'badge-success' : 'badge-secondary' }}">{{ $item->status ? 'Active' : 'Inactive' }}</span>
                                    </td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('admin.ministries.edit', $item) }}" class="btn btn-warning btn-sm">Edit</a>
                                        <form method="POST" action="{{ route('admin.ministries.destroy', $item) }}" class="d-inline"
                                            onsubmit="return confirm('Hapus pelayanan ini beserta file yang diunggah lewat admin?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pelayanan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endunless
        </div>
    </div>

    {{-- Latar header halaman /pelayanan: video (diputar otomatis tanpa suara, berulang) atau gambar. File kosong = bawaan. --}}
    <div class="card mt-4">
        <div class="card-body">
            <h2 class="admin-heading" style="font-size: 22px;">Latar Halaman Pelayanan</h2>
            <p class="text-muted">Latar besar di bagian atas halaman Pelayanan. Pilih video atau gambar; kalau file tidak diunggah, dipakai file bawaan.</p>

            <div class="row">
                <div class="col-lg-6 mb-3">
                    <div class="latar-preview">
                        @if ($latar['jenis'] === 'video')
                            <video src="{{ $latar['video'] }}" @if ($latar['poster']) poster="{{ $latar['poster'] }}" @endif muted loop autoplay playsinline></video>
                        @else
                            <img src="{{ $latar['gambar'] }}" alt="">
                        @endif
                        <span class="latar-preview__tag">Dipakai: {{ $latar['jenis'] === 'video' ? 'Video' : 'Gambar' }}</span>
                    </div>
                </div>
                <div class="col-lg-6">
                    <form method="POST" action="{{ route('admin.ministries.latar') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label class="d-block">Jenis latar</label>
                            @foreach (['video' => 'Video', 'gambar' => 'Gambar'] as $nilai => $label)
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" class="custom-control-input" id="jenis_{{ $nilai }}" name="jenis" value="{{ $nilai }}" @checked(old('jenis', $latar['jenis']) === $nilai)>
                                    <label class="custom-control-label" for="jenis_{{ $nilai }}">{{ $label }}</label>
                                </div>
                            @endforeach
                        </div>
                        <div class="form-group">
                            <label for="latar_video">Video latar <small class="text-muted">(MP4/WEBM, maks 50 MB; disarankan &lt; 15 MB, tanpa suara)</small></label>
                            <input id="latar_video" type="file" name="video" accept="video/mp4,video/webm" @class(['form-control', 'is-invalid' => $errors->has('video')])>
                            @error('video')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($latar['video_upload'])
                                <div class="custom-control custom-checkbox mt-1">
                                    <input type="checkbox" class="custom-control-input" id="hapus_latar_video" name="hapus_video" value="1">
                                    <label class="custom-control-label" for="hapus_latar_video">Hapus video unggahan (pakai bawaan)</label>
                                </div>
                            @endif
                        </div>
                        <div class="form-group">
                            <label for="latar_gambar">Gambar latar <small class="text-muted">(JPG/PNG/WEBP, maks 5 MB, lebar ≥ 1920px)</small></label>
                            <input id="latar_gambar" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" @class(['form-control', 'is-invalid' => $errors->has('gambar')])>
                            @error('gambar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($latar['gambar_upload'])
                                <div class="custom-control custom-checkbox mt-1">
                                    <input type="checkbox" class="custom-control-input" id="hapus_latar_gambar" name="hapus_gambar" value="1">
                                    <label class="custom-control-label" for="hapus_latar_gambar">Hapus gambar unggahan (pakai bawaan)</label>
                                </div>
                            @endif
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Latar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .latar-preview { position: relative; aspect-ratio: 16 / 9; overflow: hidden; border-radius: 10px; background: #1f2433; }
        .latar-preview video, .latar-preview img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .latar-preview__tag { position: absolute; left: 10px; top: 10px; padding: 2px 10px; border-radius: 999px; background: rgba(0,0,0,.55); color: #fff; font-size: 12px; }
    </style>
@endpush

@include('backend.partials.crud-styles')
