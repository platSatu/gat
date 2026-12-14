@extends('layouts.frontend')

@section('title', $section->tr('name'))
@section('meta_description', \App\Models\Article::teksPolos($section->tr('excerpt') ?: $section->tr('description'), 155))
@if ($section->background_url)
    @section('og_image', $section->background_url)
@endif

@section('content')
    {{--
        Detail blok Tentang Kami (/tentang/{slug}): judul, sub-judul, foto membulat, isi lengkap (rata kanan-kiri), tombol.
        Isi lengkap = kolom "Isi lengkap" di admin Tentang Kami. Data: AboutController@show.
    --}}
    <section class="page page--slate about-detail">
        <div class="container">
            <h1 class="page-title page-title--upper text-center">{{ $section->tr('name') }}</h1>
            @if (filled($section->tr('subtitle')))<p class="about-detail__sub">{{ $section->tr('subtitle') }}</p>@endif
            @if ($section->background_url)
                <img class="history-pill" src="{{ $section->background_url }}" alt="">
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
    </section>
@endsection
