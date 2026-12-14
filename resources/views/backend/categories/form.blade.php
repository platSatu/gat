@extends('layouts.backend')

@php $baru = ! $category->exists; @endphp

@section('title', $baru ? 'Create Category' : 'Edit Category')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.categories.index') }}">Category Article</a></li>
    <li class="breadcrumb-item active">{{ $baru ? 'Create' : 'Edit' }}</li>
@endsection

@section('content')
    {{-- Form kategori: Name & Description (tab per bahasa) + Thumbnail untuk kartu di halaman Kategori. --}}
    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">{{ $baru ? 'Create Category' : 'Edit Category' }}</h1>

            @unless ($v2)
                <div class="alert alert-warning">
                    Kolom Thumbnail & Description belum ada. Jalankan migration
                    <code>2026_12_14_400000_add_category_thumbnail.php</code> dulu. Sementara hanya Name yang bisa disimpan.
                </div>
            @endunless

            <form method="POST" enctype="multipart/form-data"
                action="{{ $baru ? route('admin.categories.store') : route('admin.categories.update', $category) }}">
                @csrf
                @unless ($baru) @method('PUT') @endunless

                @if ($v2)
                    @include('backend.partials.lang-tabs', [
                        'model' => $category,
                        'kolom' => [
                            ['name', 'Name', 'text', 'Nama kategori, mis. "Renungan".', true],
                            ['description', 'Description', 'textarea', 'Teks singkat di kartu kategori (maks 300 karakter).', false],
                        ],
                    ])

                    <div class="form-group">
                        <label for="thumbnail">Thumbnail</label>
                        <input id="thumbnail" type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp"
                            @class(['form-control', 'is-invalid' => $errors->has('thumbnail')])>
                        @error('thumbnail')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">
                            JPG, PNG atau WEBP, maks 5 MB. Disarankan mendatar (lanskap), mis. 1200×400. Di website gambar otomatis hitam-putih.
                            Kosong = memakai gambar artikel terbaru di kategori ini.@unless ($baru) Kosongkan kalau tidak diganti.@endunless
                        </small>
                        @if ($category->thumbnail_url)
                            <img src="{{ $category->thumbnail_url }}" alt="" class="admin-thumb mt-2">
                            <div class="custom-control custom-checkbox mt-2">
                                <input type="checkbox" class="custom-control-input" id="hapus_thumbnail" name="hapus_thumbnail" value="1">
                                <label class="custom-control-label" for="hapus_thumbnail">Hapus thumbnail</label>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" required maxlength="100"
                            @class(['form-control', 'is-invalid' => $errors->has('name')])>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endif

                <button type="submit" class="btn btn-primary">{{ $baru ? 'Create Category' : 'Update Category' }}</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-light">Batal</a>
            </form>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .admin-thumb { display: block; width: 100%; max-width: 480px; height: 140px; object-fit: cover; border-radius: 6px; background: #eee; filter: grayscale(1); }
    </style>
@endpush

@include('backend.partials.crud-styles')
