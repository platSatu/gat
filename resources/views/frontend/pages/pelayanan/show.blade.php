@extends('layouts.frontend')

@section('title', $ministry->tr('name'))
@section('meta_description', \App\Models\Article::teksPolos($ministry->tr('excerpt') ?: $ministry->tr('description'), 155))
{{-- Desktop & tablet lebar: halaman pas satu layar (header + kartu + footer), teks panjang digulir di dalam kotaknya. --}}
@section('body_class', 'ministry-detail-fit')

@section('content')
    {{--
        Detail pelayanan (Figma "Pelayanan & Ministry"): kartu krem di atas foto latar. Kiri video (poster + tombol putar),
        kanan isi lengkap + tombol. Panah di samping judul membuka daftar pelayanan lain.
        Semua isi dari admin Pelayanan (tabel ministry_pages). Video: file yang diunggah, atau link YouTube/Vimeo/.mp4.
        Interaksi (putar, bagikan, daftar pelayanan) di frontend.js bagian "Pelayanan detail".
    --}}
    @php $video = $ministry->videoPutar(); @endphp

    <section class="ministry-page">
        @if ($ministry->background_url)
            <img class="ministry-page__bg" src="{{ $ministry->background_url }}" alt="">
        @endif

        <article class="ministry-sheet">
            <header class="ministry-sheet__head">
                <h1>{{ $ministry->tr('name') }}</h1>
                @if ($lainnya->isNotEmpty())
                    <div class="ministry-switch" data-ministry-switch>
                        <button type="button" class="ministry-switch__btn" aria-expanded="false" aria-controls="pelayanan-lain"
                            aria-label="{{ __('Pelayanan lainnya') }}">@include('frontend.partials.icon', ['name' => 'chevron-down'])</button>
                        <ul class="ministry-switch__list" id="pelayanan-lain" hidden>
                            @foreach ($lainnya as $lain)
                                <li><a href="{{ route('ministry.show', $lain) }}">{{ $lain->tr('name') }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </header>

            <div class="ministry-sheet__grid">
                <div class="ministry-player" data-ministry-player
                    @if ($video) data-type="{{ $video['type'] }}" data-src="{{ $video['src'] }}" @endif>
                    @if ($ministry->image_url)
                        <img src="{{ $ministry->image_url }}" alt="{{ $ministry->tr('name') }}">
                    @endif
                    @if ($video)
                        <button type="button" class="play-btn" data-ministry-play aria-label="{{ __('Putar video') }}">@include('frontend.partials.icon', ['name' => 'play'])</button>
                    @endif
                    <div class="ministry-player__tools">
                        <button type="button" data-ministry-share data-title="{{ $ministry->tr('name') }}" data-copied="{{ __('Link disalin') }}"
                            aria-label="{{ __('Bagikan') }}" title="{{ __('Bagikan') }}">@include('frontend.partials.icon', ['name' => 'share'])</button>
                        @if ($ministry->video_file_url)
                            <a href="{{ $ministry->video_file_url }}" download aria-label="{{ __('Unduh video') }}" title="{{ __('Unduh video') }}">@include('frontend.partials.icon', ['name' => 'download'])</a>
                        @endif
                    </div>
                </div>

                {{-- Tinggi kolom teks mengikuti foto/video di kiri; isi yang panjang bisa digulir di dalam kotaknya, tombol tetap terlihat di bawah. --}}
                <div class="ministry-sheet__text">
                    <div class="ministry-sheet__body" data-ministry-scroll tabindex="0" aria-label="{{ $ministry->tr('name') }}">
                        {!! $ministry->isi !!}
                    </div>
                    <a href="{{ $ministry->url }}" class="btn-pill btn-blue btn-sm">{{ $ministry->tombol() }}</a>
                </div>
            </div>
        </article>
    </section>
@endsection
