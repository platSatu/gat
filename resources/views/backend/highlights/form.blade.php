@extends('layouts.backend')

@php
    $baru = ! $highlight->exists;
    $hapusLama = (array) old('hapus', []);
@endphp

@section('title', $baru ? 'Create Highlight' : 'Edit Highlight')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.highlights.index') }}">Highlights</a></li>
    <li class="breadcrumb-item active">{{ $baru ? 'Create' : 'Edit' }}</li>
@endsection

@section('content')
    {{--
        Form highlight: Title & Description (tab Indonesia | English), Video, Foto sampul, Background, Date Post, Status,
        Foto Dokumentasi tanpa batas (baris unggah bertambah otomatis). Foto sampul = gambar kartu di beranda & "Kegiatan Sebelumnya".
    --}}
    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">{{ $baru ? 'Create Highlight' : 'Edit Highlight' }}</h1>

            <form method="POST" enctype="multipart/form-data"
                action="{{ $baru ? route('admin.highlights.store') : route('admin.highlights.update', $highlight) }}">
                @csrf
                @unless ($baru) @method('PUT') @endunless

                @include('backend.partials.lang-tabs', ['model' => $highlight, 'titleHelp' => 'Judul Indonesia juga menjadi alamat halaman, mis. "Everyone Asia 2024" → /highlights/everyone-asia-2024.'])

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="date_post">Date Post</label>
                        <input id="date_post" type="date" name="date_post" required
                            value="{{ old('date_post', $highlight->date_post?->format('Y-m-d')) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('date_post')])>
                        @error('date_post')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="1" @selected((string) old('status', $highlight->status) === '1')>Active (tampil di website)</option>
                            <option value="0" @selected((string) old('status', $highlight->status) === '0')>Hidden</option>
                        </select>
                    </div>
                </div>

                <hr>
                <h5 class="mb-3">Video</h5>
                <div class="form-group">
                    <input id="video" type="file" name="video" accept="video/mp4,video/webm,video/quicktime"
                        @class(['form-control', 'is-invalid' => $errors->has('video')])>
                    @error('video')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="form-text text-muted">MP4/WEBM/MOV, maksimal 1 GB.@unless ($baru) Kosongkan kalau video tidak diganti.@endunless</small>
                    @if (! $baru && $highlight->video_url)
                        <video src="{{ $highlight->video_url }}" class="admin-preview mt-2" controls preload="metadata"></video>
                        <div class="custom-control custom-checkbox mt-1">
                            <input type="checkbox" class="custom-control-input" id="hapus-video" name="hapus[]" value="video" @checked(in_array('video', $hapusLama, true))>
                            <label class="custom-control-label text-danger" for="hapus-video">Hapus video</label>
                        </div>
                    @endif
                </div>

                <hr>
                <h5 class="mb-1">Foto Sampul &amp; Background</h5>
                <p class="text-muted mb-3">JPG, PNG atau WEBP, maks 15 MB (otomatis dikompres tanpa mengurangi kualitas). <strong>Foto sampul</strong> dipakai sebagai gambar kartu di beranda dan foto pertama dokumentasi.@unless ($baru) Kosongkan kalau tidak diganti.@endunless</p>
                <div class="row">
                    @foreach (['image1' => 'Foto sampul', 'bghighlights' => 'Background'] as $kolom => $label)
                        <div class="col-md-6 col-xl-4 form-group">
                            <label for="{{ $kolom }}">{{ $label }}@if ($kolom === 'image1' && $baru) <span class="text-danger">*</span>@endif</label>
                            <input id="{{ $kolom }}" type="file" name="{{ $kolom }}" accept="image/jpeg,image/png,image/webp"
                                @if ($kolom === 'image1' && $baru) required @endif
                                @class(['form-control', 'is-invalid' => $errors->has($kolom)])>
                            @error($kolom)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($kolom === 'bghighlights')
                                <small class="form-text text-muted">Poster video & cadangan gambar kalau foto sampul kosong.</small>
                            @endif
                            @php $url = $baru ? null : \App\Models\Article::urlPublik($highlight->{$kolom}); @endphp
                            @if ($url)
                                <img src="{{ $url }}" alt="{{ $label }}" class="admin-photo mt-2" loading="lazy">
                                @if ($kolom !== 'image1')
                                    <div class="custom-control custom-checkbox mt-1">
                                        <input type="checkbox" class="custom-control-input" id="hapus-{{ $kolom }}" name="hapus[]" value="{{ $kolom }}" @checked(in_array($kolom, $hapusLama, true))>
                                        <label class="custom-control-label text-danger" for="hapus-{{ $kolom }}">Hapus {{ strtolower($label) }}</label>
                                    </div>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>

                <hr>
                <h5 class="mb-1">Foto Dokumentasi</h5>
                @php
                    $fotoLama = $baru ? collect() : collect(array_slice(\App\Models\Highlight::KOLOM_FOTO, 1))
                        ->filter(fn ($k) => filled($highlight->{$k}))->mapWithKeys(fn ($k) => [$k => \App\Models\Article::urlPublik($highlight->{$k})]);
                    $fotoTambahan = (! $baru && \App\Models\Highlight::fotoTambahanSiap()) ? $highlight->photos : collect();
                    $hapusFotoLama = array_map('intval', (array) old('hapus_foto', []));
                @endphp

                @if (! \App\Models\Highlight::fotoTambahanSiap())
                    <div class="alert alert-warning">Tabel <code>highlight_photos</code> belum ada. Jalankan migration
                        <code>2026_12_21_100000_create_highlight_photos_table.php</code> supaya bisa menambah foto tanpa batas.</div>
                @endif

                @if ($fotoLama->isNotEmpty() || $fotoTambahan->isNotEmpty())
                    <p class="text-muted mb-2">Foto yang sudah ada ({{ $fotoLama->count() + $fotoTambahan->count() }}). Centang untuk menghapus saat disimpan.</p>
                    <div class="admin-gallery mb-3">
                        @foreach ($fotoLama as $kolom => $url)
                            <label class="admin-gallery__item">
                                <img src="{{ $url }}" alt="" loading="lazy">
                                <span class="admin-gallery__del"><input type="checkbox" name="hapus[]" value="{{ $kolom }}" @checked(in_array($kolom, $hapusLama, true))> Hapus</span>
                            </label>
                        @endforeach
                        @foreach ($fotoTambahan as $f)
                            <label class="admin-gallery__item">
                                <img src="{{ $f->url }}" alt="" loading="lazy">
                                <span class="admin-gallery__del"><input type="checkbox" name="hapus_foto[]" value="{{ $f->id }}" @checked(in_array($f->id, $hapusFotoLama, true))> Hapus</span>
                            </label>
                        @endforeach
                    </div>
                @endif

                @if (\App\Models\Highlight::fotoTambahanSiap())
                    {{-- Baris foto bertambah otomatis: setiap kali baris terakhir diisi, muncul baris kosong baru.
                         Satu baris juga boleh memilih beberapa foto sekaligus. --}}
                    <label class="d-block">Tambah foto</label>
                    <div class="admin-rows" data-foto-rows>
                        <div class="admin-row" data-foto-row>
                            <input type="file" name="foto_baru[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control">
                            <div class="admin-row__thumbs"></div>
                            <button type="button" class="btn btn-sm btn-light admin-row__del" data-foto-del hidden>Batal</button>
                        </div>
                    </div>
                    @error('foto_baru')<div class="text-danger small">{{ $message }}</div>@enderror
                    @error('foto_baru.*')<div class="text-danger small">{{ $message }}</div>@enderror
                    <small class="form-text text-muted mb-3">Pilih foto di baris terakhir, baris baru muncul otomatis. Bisa juga memilih banyak foto sekaligus (Ctrl/Shift + klik).
                        JPG, PNG atau WEBP, maks 15 MB per foto, maks 60 foto sekali simpan. Foto otomatis dikompres tanpa mengurangi kualitas.</small>
                @endif

                <button type="submit" class="btn btn-primary">{{ $baru ? 'Create Highlight' : 'Update Highlight' }}</button>
                <a href="{{ route('admin.highlights.index') }}" class="btn btn-light">Batal</a>
                @if (! $baru && $highlight->status === 1)
                    <a href="{{ route('highlights.show', $highlight) }}" target="_blank" rel="noopener" class="btn btn-link">Lihat di website</a>
                @endif
            </form>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .admin-photo { display: block; width: 100%; max-height: 170px; object-fit: cover; border-radius: 6px; background: #eee; }
        .admin-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; }
        .admin-gallery__item { position: relative; margin: 0; cursor: pointer; }
        .admin-gallery__item img { display: block; width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 6px; background: #eee; }
        .admin-gallery__del { position: absolute; left: 6px; bottom: 6px; padding: 2px 8px; border-radius: 4px; background: rgba(255,255,255,.92); color: #c0392b; font-size: 12px; }
        .admin-gallery__item:has(input:checked) img { opacity: .35; outline: 3px solid #e74c3c; }
        .admin-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 8px 0; border-bottom: 1px dashed #e3e3e3; }
        .admin-row input[type=file] { flex: 1 1 280px; max-width: 420px; }
        .admin-row__thumbs { display: flex; flex-wrap: wrap; gap: 6px; }
        .admin-row__thumbs img { width: 56px; height: 56px; object-fit: cover; border-radius: 4px; }
    </style>
@endpush

@push('scripts')
    <script>
        // Foto dokumentasi: baris unggah bertambah otomatis + pratinjau kecil tiap baris.
        (function () {
            var wadah = document.querySelector('[data-foto-rows]');
            if (!wadah) return;
            var contoh = wadah.querySelector('[data-foto-row]').cloneNode(true);
            function pasang(baris) {
                var input = baris.querySelector('input[type=file]');
                var thumbs = baris.querySelector('.admin-row__thumbs');
                var del = baris.querySelector('[data-foto-del]');
                input.addEventListener('change', function () {
                    thumbs.innerHTML = '';
                    Array.prototype.forEach.call(input.files, function (f) {
                        var img = document.createElement('img');
                        img.src = URL.createObjectURL(f); img.alt = f.name; img.title = f.name;
                        thumbs.appendChild(img);
                    });
                    del.hidden = !input.files.length;
                    var semua = wadah.querySelectorAll('[data-foto-row]');
                    if (input.files.length && baris === semua[semua.length - 1]) tambah();
                });
                del.addEventListener('click', function () {
                    if (wadah.querySelectorAll('[data-foto-row]').length > 1) { baris.remove(); }
                    else { input.value = ''; thumbs.innerHTML = ''; del.hidden = true; }
                });
            }
            function tambah() { var b = contoh.cloneNode(true); wadah.appendChild(b); pasang(b); }
            pasang(wadah.querySelector('[data-foto-row]'));
        })();
    </script>
    {{-- Editor sama seperti form artikel (TinyMCE 4 di public/be/assets/plugins/tinymce). --}}
    <script src="{{ asset('be/assets/plugins/tinymce/tinymce.min.js') }}"></script>
    <script>
        tinymce.init({
            selector: 'textarea.js-editor',
            height: 360,
            menubar: 'file edit insert view format table tools',
            plugins: 'advlist autolink link image lists charmap print preview hr anchor pagebreak searchreplace wordcount visualblocks visualchars code fullscreen insertdatetime media nonbreaking table contextmenu directionality emoticons paste textcolor',
            toolbar: 'undo redo | styleselect | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image | preview media | forecolor backcolor',
            convert_urls: false
        });
    </script>
@endpush

@include('backend.partials.crud-styles')
