@extends('layouts.backend')

@section('title', 'Panggilan Kami')
@section('breadcrumb')<li class="breadcrumb-item active">Panggilan Kami</li>@endsection

@section('content')
    {{-- Teks bagian "Panggilan Kami" di beranda: satu tab per bahasa + link tombol. Disimpan di tabel pengaturan. --}}
    @php
        $tabError = collect($bahasa)->first(fn ($b) => collect(array_keys($bagian))->contains(fn ($k) => $errors->has("panggilan_{$k}_{$b['kode']}")))['kode'] ?? null;
        $aktif = $tabError ?? $bahasa->first()['kode'];
    @endphp

    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">Panggilan Kami</h1>
            <p class="text-muted">Bagian <strong>PANGGILAN KAMI</strong> dan running text di bawahnya di beranda. Ubah teks tiap bahasa lewat tab di bawah, lalu klik Simpan.</p>

            @unless ($siap)
                <div class="alert alert-warning">Tabel <code>pengaturan</code> belum ada. Jalankan migration Hero Beranda dulu.</div>
            @endunless

            <form method="POST" action="{{ route('admin.calling.update') }}">
                @csrf

                <ul class="nav nav-tabs lang-tabs" role="tablist">
                    @foreach ($bahasa as $b)
                        <li class="nav-item">
                            <a @class(['nav-link', 'active' => $aktif === $b['kode']]) data-toggle="tab" href="#panggilan-{{ $b['kode'] }}" role="tab">
                                {{ $b['nama'] }}@if ($b['kode'] === 'id') <small class="text-muted">(utama)</small>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="tab-content lang-tab-content">
                    @foreach ($bahasa as $b)
                        @php $utama = $b['kode'] === 'id'; @endphp
                        <div @class(['tab-pane', 'fade', 'show active' => $aktif === $b['kode']]) id="panggilan-{{ $b['kode'] }}" role="tabpanel">
                            @unless ($utama)
                                <p class="text-muted">Teks yang tampil saat pengunjung memilih {{ $b['nama'] }}. Isian kosong = teks bawaan.</p>
                            @endunless
                            @foreach ($bagian as $k => [$label, $jenis, $maks, $bantuan])
                                @php $kunci = "panggilan_{$k}_{$b['kode']}"; $id = $kunci; @endphp
                                <div @class(['form-group', 'mb-0' => $loop->last])>
                                    <label for="{{ $id }}">{{ $label }} @if ($utama)<span class="text-danger">*</span>@endif</label>
                                    @if ($jenis === 'text')
                                        <input id="{{ $id }}" type="text" name="{{ $kunci }}" value="{{ old($kunci, $nilai[$kunci]) }}" maxlength="{{ $maks }}" @if ($utama) required @endif
                                            @class(['form-control', 'is-invalid' => $errors->has($kunci)])>
                                    @else
                                        <textarea id="{{ $id }}" name="{{ $kunci }}" rows="3" maxlength="{{ $maks }}" @if ($utama) required @endif
                                            @class(['form-control', 'is-invalid' => $errors->has($kunci)])>{{ old($kunci, $nilai[$kunci]) }}</textarea>
                                    @endif
                                    @error($kunci)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <small class="form-text text-muted">{{ $bantuan }} Maks {{ $maks }} karakter.</small>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <div class="form-group">
                    <label for="panggilan_link">Link Tombol <small class="text-muted">(opsional)</small></label>
                    <input id="panggilan_link" type="text" name="panggilan_link" value="{{ old('panggilan_link', $nilai['panggilan_link']) }}" maxlength="255"
                        placeholder="/tentang" @class(['form-control', 'is-invalid' => $errors->has('panggilan_link')])>
                    @error('panggilan_link')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="form-text text-muted">Halaman di website ini (mis. <code>/tentang/mengenal-gbi-gatsu</code>) atau link lengkap (https://...). Kosong = halaman Tentang.</small>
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
    </style>
@endpush

@include('backend.partials.crud-styles')
