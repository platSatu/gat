@extends('layouts.frontend')

@section('title', __('Dokumentasi').' - '.$highlight->tr('title'))
@section('meta_description', $highlight->ringkasan(155))
@section('header_theme', 'dark') {{-- latar krem -> logo gelap --}}
@if ($highlight->image_url)
    @section('og_image', $highlight->image_url)
@endif

@section('content')
    {{--
        Semua foto dokumentasi satu highlight (Figma: grid 6 kolom, bawah memudar, tombol "Tampilkan Lebih Banyak").
        Awalnya 24 foto (4 baris); tiap klik tombol baris baru ditambahkan (frontend.js "Foto lainnya"). Klik foto -> popup slider.
        Foto dari admin Highlights (foto sampul, foto lama, dan foto tambahan tanpa batas).
    --}}
    @php $semua = $highlight->foto; $per = 24; @endphp
    <section class="page page--cream photo-wall-page">
        <div class="container">
            <nav class="crumbs crumbs--ink" aria-label="{{ __('Navigasi') }}">
                <a href="{{ route('highlights.show', $highlight) }}">{{ $highlight->tr('title') }}</a>
                <span aria-hidden="true">&gt;</span>
                <span aria-current="page">{{ __('Dokumentasi') }}</span>
            </nav>
            <h1 class="photo-wall-page__title">{{ __('Dokumentasi') }} <span>{{ count($semua) }} {{ __('foto') }}</span></h1>

            <div class="photo-wall" data-photo-wall data-step="{{ $per }}" data-lightbox
                data-lb-close="{{ __('Tutup') }}" data-lb-prev="{{ __('Sebelumnya') }}" data-lb-next="{{ __('Berikutnya') }}">
                @foreach ($semua as $foto)
                    <a href="{{ $foto }}" target="_blank" rel="noopener" data-lightbox-item @if ($loop->index >= $per) hidden @endif>
                        <img src="{{ $foto }}" alt="{{ $highlight->tr('title') }} ({{ $loop->iteration }})" loading="lazy">
                    </a>
                @endforeach
            </div>

            @if (count($semua) > $per)
                <div class="photo-wall__more" data-photo-more>
                    <button type="button" class="btn-pill btn-blue">{{ __('Tampilkan Lebih Banyak') }}</button>
                </div>
            @endif

            <div class="photo-wall__back">
                <a href="{{ route('highlights.show', $highlight) }}" class="btn-pill btn-sm">{{ __('Kembali') }}</a>
            </div>
        </div>
    </section>
@endsection
