@extends('layouts.backend')

@section('title', 'Kontak')
@section('breadcrumb')<li class="breadcrumb-item active">Kontak</li>@endsection

@section('content')
    {{-- Halaman /kontak: data kontak (sama untuk semua bahasa) + teks per bahasa. Disimpan di tabel pengaturan (kunci kontak_*). --}}
    @php
        $tabError = collect($bahasa)->first(fn ($b) => collect(array_keys($bagian))->contains(fn ($k) => $errors->has("kontak_{$k}_{$b['kode']}")))['kode'] ?? null;
        $aktif = $tabError ?? $bahasa->first()['kode'];
    @endphp

    <div class="card">
        <div class="card-body">
            <h1 class="admin-heading">Kontak</h1>
            <p class="text-muted">Halaman <strong>Kontak</strong> (<a href="{{ route('contact') }}" target="_blank" rel="noopener">/kontak</a>).
                Baris yang dikosongkan tidak ditampilkan di website.</p>

            @unless ($siap)
                <div class="alert alert-warning">Tabel <code>pengaturan</code> belum ada. Jalankan migration Hero Beranda dulu.</div>
            @endunless

            <form method="POST" action="{{ route('admin.contact.update') }}">
                @csrf

                <h5 class="mb-3">Data Kontak <small class="text-muted">(sama untuk semua bahasa)</small></h5>
                <div class="form-row">
                    @foreach ($umum as $k => [$label, $maks, $bantuan])
                        @php $kunci = 'kontak_'.$k; @endphp
                        <div @class(['form-group', 'col-md-6' => in_array($k, ['telepon', 'whatsapp', 'email'], true), 'col-md-12' => ! in_array($k, ['telepon', 'whatsapp', 'email'], true)])>
                            <label for="{{ $kunci }}">{{ $label }} @if (in_array($k, ['whatsapp', 'maps'], true))<small class="text-muted">(opsional)</small>@endif</label>
                            @if ($k === 'alamat')
                                <textarea id="{{ $kunci }}" name="{{ $kunci }}" rows="2" maxlength="{{ $maks }}"
                                    @class(['form-control', 'is-invalid' => $errors->has($kunci)])>{{ old($kunci, $nilai[$kunci]) }}</textarea>
                            @else
                                <input id="{{ $kunci }}" type="{{ $k === 'email' ? 'email' : 'text' }}" name="{{ $kunci }}" value="{{ old($kunci, $nilai[$kunci]) }}" maxlength="{{ $maks }}"
                                    @class(['form-control', 'is-invalid' => $errors->has($kunci)])>
                            @endif
                            @error($kunci)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            <small class="form-text text-muted">{{ $bantuan }}</small>
                        </div>
                    @endforeach
                </div>

                <h5 class="mt-2 mb-3">Teks per bahasa</h5>
                <ul class="nav nav-tabs lang-tabs" role="tablist">
                    @foreach ($bahasa as $b)
                        <li class="nav-item">
                            <a @class(['nav-link', 'active' => $aktif === $b['kode']]) data-toggle="tab" href="#kontak-{{ $b['kode'] }}" role="tab">
                                {{ $b['nama'] }}@if ($b['kode'] === 'id') <small class="text-muted">(utama)</small>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="tab-content lang-tab-content">
                    @foreach ($bahasa as $b)
                        @php $utama = $b['kode'] === 'id'; @endphp
                        <div @class(['tab-pane', 'fade', 'show active' => $aktif === $b['kode']]) id="kontak-{{ $b['kode'] }}" role="tabpanel">
                            @unless ($utama)
                                <p class="text-muted">Teks yang tampil saat pengunjung memilih {{ $b['nama'] }}. Isian kosong = teks bawaan.</p>
                            @endunless
                            @foreach ($bagian as $k => [$label, $jenis, $maks, $bantuan])
                                @php $kunci = "kontak_{$k}_{$b['kode']}"; $wajib = $utama && $k !== 'jam'; @endphp
                                <div @class(['form-group', 'mb-0' => $loop->last])>
                                    <label for="{{ $kunci }}">{{ $label }} @if ($wajib)<span class="text-danger">*</span>@endif</label>
                                    @if ($jenis === 'text')
                                        <input id="{{ $kunci }}" type="text" name="{{ $kunci }}" value="{{ old($kunci, $nilai[$kunci]) }}" maxlength="{{ $maks }}" @if ($wajib) required @endif
                                            @class(['form-control', 'is-invalid' => $errors->has($kunci)])>
                                    @else
                                        <textarea id="{{ $kunci }}" name="{{ $kunci }}" rows="3" maxlength="{{ $maks }}" @if ($wajib) required @endif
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
    </style>
@endpush

@include('backend.partials.crud-styles')
