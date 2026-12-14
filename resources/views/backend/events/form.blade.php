@extends('layouts.backend')

@php $baru = ! $event->exists; @endphp

@section('title', $baru ? 'Create Event' : 'Edit Event')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.events.index') }}">Events</a></li>
    <li class="breadcrumb-item active">{{ $baru ? 'Create' : 'Edit' }}</li>
@endsection

@section('content')
    {{-- Form event: Title & Description (tab per bahasa), Image, Date, Link (opsional), switch Active/Inactive. --}}
    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">{{ $baru ? 'Create Event' : 'Edit Event' }}</h1>

            <form method="POST" enctype="multipart/form-data"
                action="{{ $baru ? route('admin.events.store') : route('admin.events.update', $event) }}">
                @csrf
                @unless ($baru) @method('PUT') @endunless

                @include('backend.partials.lang-tabs', ['model' => $event, 'titleHelp' => 'Judul kegiatan, mis. "Ibadah Natal 2026".'])

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="image">Image @if ($baru)<span class="text-danger">*</span>@endif</label>
                        <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" @if ($baru) required @endif
                            @class(['form-control', 'is-invalid' => $errors->has('image')])>
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">JPG, PNG atau WEBP, maks 5 MB. Disarankan mendatar (lanskap).@unless ($baru) Kosongkan kalau tidak diganti.@endunless</small>
                        @if ($event->image_url)
                            <img src="{{ $event->image_url }}" alt="" class="admin-photo mt-2">
                        @endif
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="event_date">Date <span class="text-danger">*</span></label>
                            <input id="event_date" type="date" name="event_date" required
                                value="{{ old('event_date', $event->event_date?->format('Y-m-d')) }}"
                                @class(['form-control', 'is-invalid' => $errors->has('event_date')])>
                            @error('event_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="form-text text-muted">Tanggal acara. Setelah tanggal ini lewat, event otomatis tidak tampil lagi.</small>
                        </div>
                        <div class="form-group">
                            <label for="link">Link <small class="text-muted">(opsional)</small></label>
                            <input id="link" type="text" name="link" value="{{ old('link', $event->link) }}" maxlength="255"
                                @class(['form-control', 'is-invalid' => $errors->has('link')]) placeholder="mis. https://bit.ly/daftar-natal atau /kontak">
                            @error('link')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="form-text text-muted">Diisi = muncul tombol "Lihat Selengkapnya" ke link ini. Kosong = tanpa tombol.</small>
                        </div>
                        <div class="form-group">
                            <label class="d-block">Status</label>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="status" name="status" value="1" @checked(old('_token') ? old('status') : $event->status)>
                                <label class="custom-control-label" for="status">Active (tampil di website)</label>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">{{ $baru ? 'Create Event' : 'Update Event' }}</button>
                <a href="{{ route('admin.events.index') }}" class="btn btn-light">Batal</a>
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
    {{-- Editor sama seperti form highlight (TinyMCE 4 di public/be/assets/plugins/tinymce). --}}
    <script src="{{ asset('be/assets/plugins/tinymce/tinymce.min.js') }}"></script>
    <script>
        tinymce.init({
            selector: 'textarea.js-editor',
            height: 300,
            menubar: false,
            plugins: 'advlist autolink link lists paste code',
            toolbar: 'undo redo | bold italic | bullist numlist | link | code',
            convert_urls: false
        });
    </script>
@endpush

@include('backend.partials.crud-styles')
