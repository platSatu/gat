@extends('layouts.backend')

@php
    $baru = ! $item->exists;
    $hapusLama = (array) old('hapus', []);
    // Isian per bahasa (tab Indonesia + bahasa lain dari Settings → Bahasa): [kolom, label, jenis, keterangan, wajib]
    $teks = [
        ['name', 'Name', 'text', 'Judul pelayanan, mis. "Panti Werda - Graha Bina Asuh" (huruf besar otomatis di halaman detail).', true],
        ['tagline', 'Slogan', 'text', 'Teks besar di halaman daftar Pelayanan, mis. "Rumah kedua yang penuh kasih."', false],
        ['excerpt', 'Teks singkat', 'textarea', 'Tampil di halaman daftar Pelayanan.', false],
        ['description', 'Isi lengkap', 'editor', 'Isi halaman detail /pelayanan/{slug} (di samping video). Kosong = memakai teks singkat.', false],
        ['button_text', 'Tulisan tombol', 'text', 'Kosong = "Jelajahi Pelayanan Kami".', false],
    ];
@endphp

@section('title', $baru ? 'Tambah Pelayanan' : 'Edit Pelayanan')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.ministries.index') }}">Pelayanan</a></li>
    <li class="breadcrumb-item active">{{ $baru ? 'Tambah' : 'Edit' }}</li>
@endsection

@section('content')
    {{-- Form pelayanan: teks (tab per bahasa), slug, foto/poster, video (file atau link), latar, tombol, urutan, status. --}}
    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">{{ $baru ? 'Tambah Pelayanan' : 'Edit Pelayanan' }}</h1>

            <form method="POST" enctype="multipart/form-data"
                action="{{ $baru ? route('admin.ministries.store') : route('admin.ministries.update', $item) }}">
                @csrf
                @unless ($baru) @method('PUT') @endunless

                @include('backend.partials.lang-tabs', ['model' => $item, 'kolom' => $teks])

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="slug">Slug</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">/pelayanan/</span></div>
                            <input id="slug" type="text" name="slug" value="{{ old('slug', $item->slug) }}" maxlength="255"
                                @class(['form-control', 'is-invalid' => $errors->has('slug')]) placeholder="otomatis dari Name">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <small class="form-text text-muted">Kosongkan untuk dibuat otomatis dari Name. Mengubah slug akan mengubah alamat halaman.</small>
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="link">Link tombol <small class="text-muted">(opsional)</small></label>
                        <input id="link" type="text" name="link" value="{{ old('link', $item->link) }}" maxlength="255"
                            @class(['form-control', 'is-invalid' => $errors->has('link')]) placeholder="mis. kontak atau https://...">
                        @error('link')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">Kosong = tombol kembali ke daftar Pelayanan.</small>
                    </div>
                </div>

                <hr>
                <h5 class="mb-3">Foto &amp; Video</h5>
                <div class="row">
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="image">Foto / poster video @if ($baru)<span class="text-danger">*</span>@endif</label>
                        <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" @if ($baru) required @endif
                            @class(['form-control', 'is-invalid' => $errors->has('image')])>
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">Gambar di halaman daftar & sampul video sebelum diputar. JPG/PNG/WEBP, maks 5 MB.</small>
                        @if ($item->image_url)<img src="{{ $item->image_url }}" alt="" class="admin-photo mt-2">@endif
                    </div>
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="video">Video (file)</label>
                        <input id="video" type="file" name="video" accept="video/mp4,video/webm,video/quicktime"
                            @class(['form-control', 'is-invalid' => $errors->has('video')])>
                        @error('video')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">MP4/WEBM/MOV, maks 1 GB. Bisa diunduh pengunjung lewat ikon unduh. Video besar lebih ringan diputar lewat link YouTube di bawah.</small>
                        @if ($item->video_file_url)
                            <video src="{{ $item->video_file_url }}" class="admin-photo mt-2" controls preload="metadata"></video>
                            <div class="custom-control custom-checkbox mt-1">
                                <input type="checkbox" class="custom-control-input" id="hapus-video" name="hapus[]" value="video" @checked(in_array('video', $hapusLama, true))>
                                <label class="custom-control-label text-danger" for="hapus-video">Hapus video</label>
                            </div>
                        @endif
                        <label for="video_url" class="mt-3">atau Link video</label>
                        <input id="video_url" type="text" name="video_url" value="{{ old('video_url', $item->video_url) }}" maxlength="255"
                            @class(['form-control', 'is-invalid' => $errors->has('video_url')]) placeholder="https://youtu.be/...">
                        @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">YouTube, Vimeo, atau link file .mp4. Dipakai kalau tidak ada file video.</small>
                    </div>
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="background">Background halaman detail</label>
                        <input id="background" type="file" name="background" accept="image/jpeg,image/png,image/webp"
                            @class(['form-control', 'is-invalid' => $errors->has('background')])>
                        @error('background')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">Foto di belakang kartu. Kosong = memakai foto pelayanan.</small>
                        @if ($item->background)
                            <img src="{{ \App\Models\Article::urlPublik($item->background) }}" alt="" class="admin-photo mt-2">
                            <div class="custom-control custom-checkbox mt-1">
                                <input type="checkbox" class="custom-control-input" id="hapus-background" name="hapus[]" value="background" @checked(in_array('background', $hapusLama, true))>
                                <label class="custom-control-label text-danger" for="hapus-background">Hapus background</label>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="row">
                    <div class="col-6 col-md-3 form-group">
                        <label for="sort_order">Urutan</label>
                        <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $item->sort_order) }}" required
                            @class(['form-control', 'is-invalid' => $errors->has('sort_order')])>
                        <small class="form-text text-muted">Kecil = lebih dulu.</small>
                    </div>
                    <div class="col-6 col-md-3 form-group">
                        <label class="d-block">Status</label>
                        <div class="custom-control custom-switch mt-2">
                            <input type="checkbox" class="custom-control-input" id="status" name="status" value="1" @checked(old('_token') ? old('status') : $item->status)>
                            <label class="custom-control-label" for="status">Active</label>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">{{ $baru ? 'Simpan' : 'Update' }}</button>
                <a href="{{ route('admin.ministries.index') }}" class="btn btn-light">Batal</a>
                @if (! $baru && $item->status)
                    <a href="{{ route('ministry.show', $item) }}" target="_blank" rel="noopener" class="btn btn-link">Lihat di website</a>
                @endif
            </form>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .admin-photo { display: block; width: 100%; max-height: 190px; object-fit: cover; border-radius: 6px; background: #eee; }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('be/assets/plugins/tinymce/tinymce.min.js') }}"></script>
    <script>
        tinymce.init({
            selector: 'textarea.js-editor',
            height: 340,
            menubar: 'file edit insert view format table tools',
            plugins: 'advlist autolink link image lists charmap print preview hr anchor pagebreak searchreplace wordcount visualblocks visualchars code fullscreen insertdatetime media nonbreaking table contextmenu directionality emoticons paste textcolor',
            toolbar: 'undo redo | styleselect | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link | preview | forecolor backcolor',
            convert_urls: false
        });
    </script>
@endpush

@include('backend.partials.crud-styles')
