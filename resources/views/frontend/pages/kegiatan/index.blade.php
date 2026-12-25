@extends('layouts.frontend')

@section('title', __('Kegiatan'))
@section('header_theme', 'dark')
@section('body_class', 'page-fit')

@section('content')
    {{--
        Figma "Desktop - 3": Kegiatan Mendatang (besar) + Kegiatan Sebelumnya & Gatsu News.
        - Kegiatan Sebelumnya = highlight terbaru (tabel `highlights`), dari HighlightController@events.
        - Gatsu News = artikel terbaru di kategori "Gatsu News"; tombol putar -> artikel itu, tombol -> daftar artikel kategori Gatsu News.
          Kategori belum ada / belum ada artikelnya -> kotak "Segera Hadir" (tanpa tombol).
        - Kegiatan Mendatang: kalau tidak ada data, tampil kotak "Nantikan kegiatan berikutnya!".
    --}}
    @php
        // Kegiatan Mendatang: event terdekat dari admin Events ($mendatang dari controller).
        // Kalau tidak ada, tampil kotak "Nantikan kegiatan berikutnya!" (Figma node 1205-402).
        // Gambar kotak kosong: public/images/pages/kegiatan-kosong.jpg (ekspor dari Figma); selama belum ada, pakai latar pola titik.
        $mendatang ??= null;
        $acara = $mendatang ? [
            'tag' => __('Kegiatan Mendatang'),
            'title' => $mendatang->tr('title'),
            'date' => $mendatang->event_date?->translatedFormat('l, j F Y'),
            'text' => $mendatang->ringkasan(),
            'image_url' => $mendatang->image_url,
            'button' => $mendatang->url ? __('Lihat Selengkapnya') : null, // tanpa link = tanpa tombol
            'url' => $mendatang->url,
            'play' => false,
            'class' => 'event-tile--upcoming',
        ] : null;
        $kosong = [
            'tag' => __('Kegiatan Mendatang'),
            'title' => __('Nantikan kegiatan berikutnya!'),
            'text' => __('Saat ini belum ada kegiatan mendatang yang diumumkan.'),
            'button' => null, // belum ada acara -> tanpa tombol
            'url' => null,
            'image' => file_exists(public_path('images/pages/kegiatan-kosong.jpg')) ? 'images/pages/kegiatan-kosong.jpg' : null,
            'play' => false,
            'class' => 'event-tile--empty',
        ];

        $sebelumnya = $highlight ? [
            'tag' => __('Kegiatan Sebelumnya'),
            'title' => $highlight->tr('title'),
            'date' => $highlight->date_post?->translatedFormat('l, j F Y'),
            'button' => __('Lihat Dokumentasi'),
            'image_url' => $highlight->image_url,
            'image' => 'images/pages/kegiatan-2.jpg',
            // Langsung ke galeri foto. Halaman detail tetap ada; untuk kembali: route('highlights.show', $highlight)
            'url' => route('highlights.photos', $highlight),
            // Tombol putar -> popup video highlight; tanpa video = tanpa tombol putar.
            'video' => $highlight->video_url ? ['type' => 'file', 'src' => $highlight->video_url, 'poster' => $highlight->banner_url ?? $highlight->image_url] : null,
            'play' => $highlight->video_url ? null : false,
        ] : null;

        $kategoriNews ??= null;
        $news = $gatsuNews ? [
            'tag' => 'Gatsu News',
            'button' => __('Lihat Selengkapnya'),
            'image_url' => $gatsuNews->image_url ?? $kategoriNews?->thumbnail_url,
            'image' => 'images/pages/kegiatan-1.jpg',
            'url' => route('articles.category', $kategoriNews),
            'play' => route('articles.show', $gatsuNews),
        ] : [
            'tag' => 'Gatsu News',
            'title' => __('Segera Hadir'),
            'text' => __('Berita dan liputan kegiatan GBI Gatsu akan segera tampil di sini.'),
            'image_url' => $kategoriNews?->thumbnail_url,
            'play' => false,
            'class' => $kategoriNews?->thumbnail_url ? 'event-tile--soon' : 'event-tile--empty event-tile--soon', // tanpa thumbnail = latar pola titik
        ];
    @endphp

    {{-- Pas satu layar termasuk footer (body.page-fit), ukuran proporsional (.fit-page). --}}
    <section class="fit-page events-page">
        <h1 class="sr-only">{{ __('Kegiatan') }}</h1>
        <div @class(['events-grid', 'events-grid--dua' => ! ($tampilNews ?? true)])>
                @include('frontend.pages.kegiatan._tile', ['event' => $acara ?? $kosong])
                <div class="events-grid__side">
                    @if ($sebelumnya)
                        @include('frontend.pages.kegiatan._tile', ['event' => $sebelumnya])
                    @endif
                    @if ($tampilNews ?? true)
                        @include('frontend.pages.kegiatan._tile', ['event' => $news])
                    @endif
                </div>
        </div>
    </section>
@endsection
