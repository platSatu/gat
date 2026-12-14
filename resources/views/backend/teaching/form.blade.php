@extends('layouts.backend')

@php
    $baru = ! $item->exists;
    // Isian per bahasa (tab Indonesia + bahasa lain dari Settings → Bahasa): [kolom, label, jenis, keterangan, wajib]
    $teks = [
        ['title', 'Title', 'text', 'Judul kartu, mis. "ARTIKEL" (huruf besar otomatis di website).', true],
        ['description', 'Description', 'editor', 'Teks di bawah judul. Tebalkan kata penting, mis. "Bacaan" atau "Kelas Online".', false],
        ['button_text', 'Tulisan tombol', 'text', 'Mis. "Mulai Membaca". Kosong = "Selengkapnya".', false],
    ];
@endphp

@section('title', $baru ? 'Tambah Kartu Pengajaran' : 'Edit Kartu Pengajaran')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.teaching.index') }}">Pengajaran</a></li>
    <li class="breadcrumb-item active">{{ $baru ? 'Tambah' : 'Edit' }}</li>
@endsection

@section('content')
    {{-- Form kartu Pengajaran: judul, deskripsi, tulisan tombol (tab per bahasa), link, urutan, status. --}}
    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">{{ $baru ? 'Tambah Kartu Pengajaran' : 'Edit Kartu Pengajaran' }}</h1>

            <form method="POST" action="{{ $baru ? route('admin.teaching.store') : route('admin.teaching.update', $item) }}">
                @csrf
                @unless ($baru) @method('PUT') @endunless

                @include('backend.partials.lang-tabs', ['model' => $item, 'kolom' => $teks])

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="link">Link tombol <span class="text-danger">*</span></label>
                        <input id="link" type="text" name="link" value="{{ old('link', $item->link) }}" maxlength="255" required
                            @class(['form-control', 'is-invalid' => $errors->has('link')]) placeholder="mis. pengajaran/artikel atau https://komeveryone.gbigatsu.id">
                        @error('link')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">Halaman di website ini (mis. <code>pengajaran/artikel</code>) atau link lengkap ke situs lain. Situs lain dibuka di tab baru.</small>
                    </div>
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
                <a href="{{ route('admin.teaching.index') }}" class="btn btn-light">Batal</a>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('be/assets/plugins/tinymce/tinymce.min.js') }}"></script>
    <script>
        tinymce.init({
            selector: 'textarea.js-editor',
            height: 220,
            menubar: false,
            plugins: 'link paste code',
            toolbar: 'undo redo | bold italic | link | code',
            convert_urls: false
        });
    </script>
@endpush

@include('backend.partials.crud-styles')
