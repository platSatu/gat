@extends('layouts.frontend')

@section('title', 'Community of Love (COOL)')
@section('header_theme', 'dark')
@section('body_class', 'page-fit')

@section('content')
    {{-- Figma "Desktop - 7" (revisi): COOL, pas satu layar penuh termasuk footer (tanpa scroll, kelas body page-fit). Kiri: kotak teks + 2 tautan; kanan: foto. Foto sementara dari Figma. --}}
    <section class="cool-page">
        <div class="cool-page__grid">
            <div class="cool-page__left">
                <div class="cool-page__intro">
                    <h1>{{ __('Butuh komunitas untuk bertumbuh?') }}</h1>
                    <p class="cool-page__tagline"><mark>{{ __('Community of Love (COOL) jawabannya!') }}</mark></p>
                    <p>{{ __('Kita semua membutuhkan orang lain untuk berbagi cerita dan saling menguatkan. COOL adalah komunitas rohani GBI Jl. Jend. Gatot Subroto. Di sini, kita bisa saling mendengarkan, memberi dan menerima dukungan, serta bertumbuh bersama dalam kasih Tuhan.') }}</p>
                    <p>{{ __('Mari hidup dalam Kesatuan hati, Tumbuh bersama, dan Memenangkan jiwa (KTM).') }}</p>
                </div>
                <div class="cool-page__links">
                    <a href="#" class="cool-page__link"><span>{{ __('Saya ingin bertumbuh!') }}</span> @include('frontend.partials.icon', ['name' => 'arrow-circle'])</a>
                    <a href="#" class="cool-page__link"><span>{{ __('Apa itu COOL?') }}</span> @include('frontend.partials.icon', ['name' => 'arrow-circle'])</a>
                </div>
            </div>
            @php
                // Foto tidak digepengkan (proporsional). Titik fokus = papan tulisan "COOL" (66% dari kiri foto):
                // bingkai dibuat selebar yang dibutuhkan supaya tulisan COOL pas di tengah, sisa kiri foto terpotong.
                [$fw, $fh] = @getimagesize(public_path('images/pages/cool.jpg')) ?: [1071, 840];
                $fokus = 0.658;
                $rasio = round(2 * min($fokus, 1 - $fokus) * $fw / max(1, $fh), 4);
                $posisi = $fokus >= 0.5 ? '100% 50%' : '0% 50%';
            @endphp
            <figure class="cool-page__photo" style="--ar: {{ $rasio }}; --pos: {{ $posisi }}">
                <img src="{{ asset('images/pages/cool.jpg') }}" alt="Community of Love (COOL) GBI Gatsu">
            </figure>
        </div>
    </section>
@endsection
