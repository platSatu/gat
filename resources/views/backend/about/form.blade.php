@extends('layouts.backend')

@php
    $baru = ! $section->exists;
    // Isian per bahasa (tab Indonesia + bahasa lain dari Settings → Bahasa): [kolom, label, jenis, keterangan, wajib]
    $teks = [
        ['name', 'Name', 'text', 'Judul blok (huruf besar otomatis di website).', true],
        ['subtitle', 'Subtitle', 'text', 'Opsional. Sub-judul kecil di bawah judul, mis. "Berawal dari sebuah panggilan".', false],
        ['excerpt', 'Teks singkat', 'textarea', 'Tampil di halaman Tentang (di atas tombol).', false],
        ['description', 'Isi lengkap', 'editor', 'Isi halaman detail /tentang/{slug}. Kosong = halaman detail memakai teks singkat.', false],
        ['button_text', 'Tulisan tombol', 'text', 'Kosong = "Lihat Selengkapnya".', false],
    ];
@endphp

@section('title', $baru ? 'Tambah Blok Tentang Kami' : 'Edit Blok Tentang Kami')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.about.index') }}">Tentang Kami</a></li>
    <li class="breadcrumb-item active">{{ $baru ? 'Tambah' : 'Edit' }}</li>
@endsection

@section('content')
    {{-- Form blok Tentang Kami: teks (tab per bahasa), slug, background + warnai biru, link tombol, urutan, status. --}}
    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">{{ $baru ? 'Tambah Blok Tentang Kami' : 'Edit Blok Tentang Kami' }}</h1>

            <form method="POST" enctype="multipart/form-data"
                action="{{ $baru ? route('admin.about.store') : route('admin.about.update', $section) }}">
                @csrf
                @unless ($baru) @method('PUT') @endunless

                @include('backend.partials.lang-tabs', ['model' => $section, 'kolom' => $teks])

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="slug">Slug</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">/tentang/</span></div>
                            <input id="slug" type="text" name="slug" value="{{ old('slug', $section->slug) }}" maxlength="255"
                                @class(['form-control', 'is-invalid' => $errors->has('slug')]) placeholder="otomatis dari Name">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <small class="form-text text-muted">Kosongkan untuk dibuat otomatis dari Name. Mengubah slug akan mengubah alamat halaman.</small>
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="link">Link tombol <small class="text-muted">(opsional)</small></label>
                        <input id="link" type="text" name="link" value="{{ old('link', $section->link) }}" maxlength="255"
                            @class(['form-control', 'is-invalid' => $errors->has('link')]) placeholder="mis. tentang/sejarah atau https://...">
                        @error('link')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">Kosong = tombol membuka halaman detail /tentang/{slug}.</small>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="background">Background @if ($baru)<span class="text-danger">*</span>@endif</label>
                        <input id="background" type="file" name="background" accept="image/jpeg,image/png,image/webp" @if ($baru) required @endif
                            @class(['form-control', 'is-invalid' => $errors->has('background')])>
                        @error('background')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">JPG, PNG atau WEBP, maks 5 MB. Foto lebar 16:9 paling pas.@unless ($baru) Kosongkan kalau tidak diganti.@endunless</small>
                        @if ($section->background_url)
                            <img src="{{ $section->background_url }}" alt="" class="admin-photo mt-2">
                        @endif
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="hidden" name="tint" value="0">
                                <input type="checkbox" class="custom-control-input" id="tint" name="tint" value="1" @checked(old('tint', $section->tint))>
                                <label class="custom-control-label" for="tint">Warnai biru otomatis</label>
                            </div>
                            <small class="form-text text-muted">Centang untuk foto biasa. Hilangkan centang kalau gambarnya sudah bernuansa biru dari desain.</small>
                        </div>
                        <div class="row">
                            <div class="col-6 form-group">
                                <label for="sort_order">Urutan</label>
                                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $section->sort_order) }}" required
                                    @class(['form-control', 'is-invalid' => $errors->has('sort_order')])>
                                <small class="form-text text-muted">Kecil = lebih atas.</small>
                            </div>
                            <div class="col-6 form-group">
                                <label for="status">Status</label>
                                <select id="status" name="status" class="form-control" required>
                                    <option value="1" @selected((string) old('status', (int) $section->status) === '1')>Active</option>
                                    <option value="0" @selected((string) old('status', (int) $section->status) === '0')>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Video opsional: kalau diisi, halaman detail menampilkan tombol "Tonton Selengkapnya" yang membuka popup video. --}}
                @php $videoSiap = \Illuminate\Support\Facades\Schema::hasColumn('about_sections', 'video'); @endphp
                <h5 class="mt-2 mb-1">Video <small class="text-muted">(opsional)</small></h5>
                <p class="text-muted small mb-3">Kalau diisi, di bawah isi halaman detail muncul tombol <strong>Tonton Selengkapnya</strong> yang membuka video dalam popup.
                    Kosongkan keduanya = tombol tidak ditampilkan. File diutamakan daripada link.</p>
                @unless ($videoSiap)
                    <div class="alert alert-warning">Kolom video belum ada. Jalankan migration <code>2026_12_21_200000_add_video_to_about_sections.php</code> dulu.</div>
                @endunless
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="video">File video</label>
                        <input id="video" type="file" name="video" accept="video/mp4,video/webm,video/quicktime" @disabled(! $videoSiap)
                            @class(['form-control', 'is-invalid' => $errors->has('video')])>
                        @error('video')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">MP4, WEBM atau MOV, maks 1 GB.@unless ($baru) Kosongkan kalau tidak diganti.@endunless</small>
                        @if ($section->video_file_url)
                            <video src="{{ $section->video_file_url }}" controls preload="metadata" class="admin-photo mt-2"></video>
                            <div class="custom-control custom-checkbox mt-2">
                                <input type="checkbox" class="custom-control-input" id="hapus_video" name="hapus_video" value="1">
                                <label class="custom-control-label" for="hapus_video">Hapus file video</label>
                            </div>
                        @endif
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="video_url">Link video</label>
                        <input id="video_url" type="text" name="video_url" value="{{ old('video_url', $section->video_url) }}" maxlength="255" @disabled(! $videoSiap)
                            @class(['form-control', 'is-invalid' => $errors->has('video_url')]) placeholder="mis. https://www.youtube.com/watch?v=...">
                        @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">YouTube, Vimeo, atau link file .mp4. Dipakai kalau tidak ada file video.</small>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">{{ $baru ? 'Simpan' : 'Update' }}</button>
                <a href="{{ route('admin.about.index') }}" class="btn btn-light">Batal</a>
                @if (! $baru && $section->status)
                    <a href="{{ route('about.show', $section) }}" target="_blank" rel="noopener" class="btn btn-link">Lihat di website</a>
                @endif
            </form>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .admin-photo { display: block; width: 100%; max-width: 420px; aspect-ratio: 16 / 9; object-fit: cover; border-radius: 6px; background: #eee; }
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
            toolbar: 'undo redo | styleselect | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image | preview media | forecolor backcolor',
            convert_urls: false
        });
    </script>
@endpush

@include('backend.partials.crud-styles')
