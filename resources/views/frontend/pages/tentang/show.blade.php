@extends('layouts.frontend')

@section('title', $section->tr('name'))
@section('meta_description', \App\Models\Article::teksPolos($section->tr('excerpt') ?: $section->tr('description'), 155))
@if ($section->background_url)
    @section('og_image', $section->background_url)
@endif

@include('frontend.pages.tentang._seamless')

@section('content')
    {{--
        Detail blok Tentang Kami (/tentang/{slug}): judul, sub-judul, foto membulat, isi lengkap (rata kanan-kiri), tombol.
        Isi lengkap = kolom "Isi lengkap" di admin Tentang Kami. Data: AboutController@show.
    --}}
    <section class="page page--slate about-detail">
        <div class="container" data-vt-url="{{ route('about.show', $section) }}">
            <h1 class="page-title page-title--upper text-center" data-vt="title">{{ $section->tr('name') }}</h1>
            @if (filled($section->tr('subtitle')))<p class="about-detail__sub">{{ $section->tr('subtitle') }}</p>@endif
            @if ($section->background_url)
                <img class="history-pill" src="{{ $section->background_url }}" alt="" data-vt="img">
            @endif

            <div class="history-text about-detail__text">{!! $section->isi !!}</div>

            <div class="history-foot">
                @if (filled($section->link))
                    <a href="{{ $section->url }}" class="btn-pill btn-sm text-ink fw-semibold">{{ $section->tombol() }}</a>
                @else
                    <a href="{{ route('about') }}" class="btn-pill btn-sm text-ink fw-semibold">{{ __('Kembali ke Tentang') }}</a>
                @endif
            </div>
        </div>

        {{-- Tentang lainnya: pindah ke blok lain juga mulus (gambar & judul meluncur). Hanya blok yang punya halaman detail. --}}
        @php
            $lain = ($lainnya ?? collect())->filter(fn ($s) => filled(trim(strip_tags((string) $s->tr('description')))));
        @endphp
        @if ($lain->isNotEmpty())
            <div class="container">
                <nav class="about-detail__others" aria-label="{{ __('Tentang lainnya') }}">
                    <h2>{{ __('Tentang lainnya') }}</h2>
                    <div class="about-detail__grid">
                        @foreach ($lain as $item)
                            <a href="{{ route('about.show', $item) }}" @class(['about-mini', 'about-mini--tinted' => ! $item->tint]) data-vt-url="{{ route('about.show', $item) }}">
                                @if ($item->background_url)<img src="{{ $item->background_url }}" alt="" loading="lazy" data-vt="img">@endif
                                <span data-vt="title">{{ $item->tr('name') }}</span>
                            </a>
                        @endforeach
                    </div>
                </nav>
            </div>
        @endif
    </section>
@endsection
