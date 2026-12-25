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

            {{-- Di antara foto dan teks. Video opsional (admin Tentang Kami → Video): tombol hanya tampil kalau ada video; diklik -> popup video. --}}
            @php $video = $section->videoPutar(); @endphp
            @if ($video)
                <div class="history-foot history-foot--atas">
                    <button type="button" class="btn-pill about-video-btn" data-video-popup
                        data-type="{{ $video['type'] }}" data-src="{{ $video['src'] }}"
                        data-title="{{ $section->tr('name') }}" data-close="{{ __('Tutup') }}">{{ __('Tonton Selengkapnya') }}</button>
                </div>
            @endif

            <div class="history-text about-detail__text">{!! $section->isi !!}</div>

        </div>

    </section>
@endsection
