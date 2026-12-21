@extends('layouts.frontend')

@section('title', $highlight->tr('title'))
@section('meta_description', $highlight->ringkasan(155))

@section('content')
    {{-- Detail highlight (/media/{id}): judul, video, isi, foto dokumentasi, Data dari HighlightController@show. --}}
    <section class="page page--slate">
        <div class="container">
            {{-- Judul & tanggal di tengah --}}
            <header class="highlight-head">
                <h1 class="page-title">{{ $highlight->tr('title') }}</h1>
                @if ($highlight->date_post)
                    <p class="article-meta">{{ $highlight->date_post->translatedFormat('j F Y') }}</p>
                @endif
            </header>

            <article class="article-body">
                @if ($highlight->video_url)
                    {{-- Sebelum diputar: gambar hitam-putih + tombol putar bulat di tengah (sama dengan kartu Kegiatan).
                         Klik -> video diputar berwarna dengan kontrol biasa (frontend.js "Video highlight"). Tanpa JS kontrol bawaan tetap ada. --}}
                    <div class="highlight-player" data-highlight-player>
                        <video class="highlight-video" controls playsinline preload="metadata" poster="{{ $highlight->banner_url }}">
                            <source src="{{ $highlight->video_url }}" type="video/mp4">
                        </video>
                        <button type="button" class="play-btn highlight-player__play" data-highlight-play aria-label="{{ __('Putar video') }}" hidden>@include('frontend.partials.icon', ['name' => 'play'])</button>
                    </div>
                @elseif ($highlight->banner_url)
                    <img class="highlight-video" src="{{ $highlight->banner_url }}" alt="{{ $highlight->tr('title') }}">
                @endif

                @if (filled(strip_tags($highlight->isi)))
                    <div class="strip-card__body article-content highlight-body">
                        {!! $highlight->isi !!}
                    </div>
                @endif
            </article>

            @if ($highlight->foto)
                @php $semuaFoto = $highlight->foto; $tampil = array_slice($semuaFoto, 0, 12); @endphp
                <div class="highlight-photos">
                    <h2>{{ __('Dokumentasi') }}</h2>
                    {{-- 12 foto pertama (6 kolom x 2 baris, sama seperti halaman semua foto); klik foto -> popup slider (frontend.js "Galeri popup"). Tanpa JS link tetap membuka foto di tab baru.
                         Lebih dari 12 foto -> tombol ke halaman semua foto (/highlights/{slug}/foto). --}}
                    <div class="photo-wall" data-lightbox
                        data-lb-close="{{ __('Tutup') }}" data-lb-prev="{{ __('Sebelumnya') }}" data-lb-next="{{ __('Berikutnya') }}">
                        @foreach ($tampil as $foto)
                            <a href="{{ $foto }}" target="_blank" rel="noopener" data-lightbox-item><img src="{{ $foto }}" alt="{{ $highlight->tr('title') }} ({{ $loop->iteration }})" loading="lazy"></a>
                        @endforeach
                    </div>
                    @if (count($semuaFoto) > count($tampil))
                        <div class="highlight-photos__more">
                            <a href="{{ route('highlights.photos', $highlight) }}" class="btn-pill btn-blue btn-sm">{{ __('Tampilkan Lebih Banyak') }} <span>({{ count($semuaFoto) }})</span></a>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>

@endsection
