@extends('layouts.backend')

@section('title', 'Memberi')
@section('breadcrumb')<li class="breadcrumb-item active">Memberi</li>@endsection

@section('content')
    {{-- Halaman /memberi (Indonesia) dan /give (Inggris): teks per bahasa + logo & nama bank. Disimpan di tabel pengaturan. --}}
    @php
        $tabError = collect($bahasa)->first(fn ($b) => collect(array_keys($bagian))->contains(fn ($k) => $errors->has("memberi_{$k}_{$b['kode']}")))['kode'] ?? null;
        $aktif = $tabError ?? $bahasa->first()['kode'];
        $logoUrl = filled($nilai['memberi_logo']) ? asset($nilai['memberi_logo']) : null;
    @endphp

    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">Memberi</h1>
            <p class="text-muted">Halaman <strong>Memberi</strong> (<a href="{{ route('giving') }}" target="_blank" rel="noopener">/memberi</a>) dan versi Inggrisnya
                (<a href="{{ route('giving.en') }}" target="_blank" rel="noopener">/give</a>).</p>

            @unless ($siap)
                <div class="alert alert-warning">Tabel <code>pengaturan</code> belum ada. Jalankan migration Hero Beranda dulu.</div>
            @endunless

            <form method="POST" action="{{ route('admin.giving.update') }}" enctype="multipart/form-data">
                @csrf

                <h5 class="mb-3">Bank</h5>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="memberi_bank">Nama Bank</label>
                        <input id="memberi_bank" type="text" name="memberi_bank" value="{{ old('memberi_bank', $nilai['memberi_bank']) }}" maxlength="40"
                            @class(['form-control', 'is-invalid' => $errors->has('memberi_bank')])>
                        @error('memberi_bank')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">Tampil sebagai tulisan besar kalau logo belum diunggah.</small>
                    </div>
                    <div class="form-group col-md-8">
                        <label for="memberi_logo">Logo Bank</label>
                        <input id="memberi_logo" type="file" name="memberi_logo" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                            @class(['form-control', 'is-invalid' => $errors->has('memberi_logo')])>
                        @error('memberi_logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">PNG (latar transparan), SVG, JPG atau WEBP, maks 2 MB. Bentuk mendatar, mis. 600×190.</small>
                        @if ($logoUrl)
                            <div class="admin-logo-preview mt-2"><img src="{{ $logoUrl }}" alt="Logo bank"></div>
                            <div class="custom-control custom-checkbox mt-2">
                                <input type="checkbox" class="custom-control-input" id="hapus_logo" name="hapus_logo" value="1">
                                <label class="custom-control-label" for="hapus_logo">Hapus logo (pakai tulisan nama bank)</label>
                            </div>
                        @endif
                    </div>
                </div>

                <h5 class="mt-2 mb-3">Teks per bahasa</h5>
                <ul class="nav nav-tabs lang-tabs" role="tablist">
                    @foreach ($bahasa as $b)
                        <li class="nav-item">
                            <a @class(['nav-link', 'active' => $aktif === $b['kode']]) data-toggle="tab" href="#memberi-{{ $b['kode'] }}" role="tab">
                                {{ $b['nama'] }}@if ($b['kode'] === 'id') <small class="text-muted">(utama, /memberi)</small>@elseif ($b['kode'] === 'en') <small class="text-muted">(/give)</small>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="tab-content lang-tab-content">
                    @foreach ($bahasa as $b)
                        @php $utama = $b['kode'] === 'id'; @endphp
                        <div @class(['tab-pane', 'fade', 'show active' => $aktif === $b['kode']]) id="memberi-{{ $b['kode'] }}" role="tabpanel">
                            @unless ($utama)
                                <p class="text-muted">Teks yang tampil saat pengunjung memilih {{ $b['nama'] }}. Isian kosong = teks bawaan.</p>
                            @endunless
                            @foreach ($bagian as $k => [$label, $jenis, $maks, $bantuan])
                                @php $kunci = "memberi_{$k}_{$b['kode']}"; @endphp
                                <div @class(['form-group', 'mb-0' => $loop->last])>
                                    <label for="{{ $kunci }}">{{ $label }} @if ($utama)<span class="text-danger">*</span>@endif</label>
                                    @if ($jenis === 'text')
                                        <input id="{{ $kunci }}" type="text" name="{{ $kunci }}" value="{{ old($kunci, $nilai[$kunci]) }}" maxlength="{{ $maks }}" @if ($utama) required @endif
                                            @class(['form-control', 'is-invalid' => $errors->has($kunci)])>
                                    @else
                                        <textarea id="{{ $kunci }}" name="{{ $kunci }}" rows="{{ $k === 'rekening' ? 6 : 3 }}" maxlength="{{ $maks }}" @if ($utama) required @endif
                                            @class(['form-control', 'is-invalid' => $errors->has($kunci)])>{{ old($kunci, $nilai[$kunci]) }}</textarea>
                                    @endif
                                    @error($kunci)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <small class="form-text text-muted">{{ $bantuan }} Maks {{ $maks }} karakter.</small>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <button type="submit" class="btn btn-primary" @disabled(! $siap)>Simpan</button>
            </form>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .lang-tabs { margin-bottom: 0; }
        .lang-tab-content { padding: 20px; margin-bottom: 20px; border: 1px solid #dee2e6; border-top: 0; border-radius: 0 0 6px 6px; }
        .admin-logo-preview { display: inline-block; padding: 12px 20px; border-radius: 8px; background: #ece3d4; }
        .admin-logo-preview img { display: block; max-width: 260px; max-height: 80px; }
    </style>
@endpush

@include('backend.partials.crud-styles')
