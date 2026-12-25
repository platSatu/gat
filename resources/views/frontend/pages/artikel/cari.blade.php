@extends('layouts.frontend')

@section('title', __('Cari Artikel').' – '.$q)

@section('content')
    {{--
        Figma "Artikel Pengajran": cari artikel. Data dari database (ArticleController@search).
        Ketemu -> daftar hasil. Tidak ketemu -> saran ejaan, topik relevan (kategori), artikel terpopuler.
        Kata yang dicari disorot di judul & ringkasan.
    --}}
    @php
        $sorot = fn (string $teks) => preg_replace('/('.preg_quote(e($q), '/').')/iu', '<mark>$1</mark>', e($teks));
        $kosong = $hasil->total() === 0;
        $daftar = $kosong ? $terpopuler : $hasil;
    @endphp

    <section class="page page--slate">
        <div class="container page-narrow">
            <h1 class="sr-only">{{ __('Cari Artikel') }}</h1>
            @include('frontend.pages.artikel._search', ['withCategories' => false])

            <div class="card-cream search-empty">
                {{-- Susunan Figma selalu dipakai: ikon + pesan, saran, topik relevan, lalu daftar artikel. --}}
                <div class="search-empty__head">
                    <img src="{{ asset('images/pages/cari-kosong.png') }}" alt="" width="180" height="130">
                    <div>
                        @if ($kosong)
                            <h2>{{ __('Kami belum menemukan artikel mengenai') }} “{{ $q }}”</h2>
                            <p>{{ __('Coba gunakan kata yang lebih umum atau jelajahi topik berikut') }}</p>
                        @else
                            <h2>{{ __('Hasil pencarian') }} “{{ $q }}”</h2>
                            <p>{{ __('Berikut artikel terkait, atau jelajahi topik berikut') }}</p>
                        @endif
                    </div>
                </div>

                @if ($saran)
                    <h3>{{ __('Mungkin yang anda maksud:') }}</h3>
                    <div class="chips">@foreach ($saran as $kata)<a href="{{ route('articles.search', ['q' => $kata]) }}">{{ $kata }}</a>@endforeach</div>
                @endif

                @if ($topik->isNotEmpty())
                    <h3>{{ __('Topik Relevan') }}</h3>
                    <div class="chips">@foreach ($topik as $kat)<a href="{{ route('articles.category', $kat) }}">{{ $kat->nama }}</a>@endforeach</div>
                @endif

                <h3>{{ __('Artikel Terpopuler') }}</h3>
                @unless ($kosong)<small>{{ __('Ditemukan :count artikel terkait', ['count' => $hasil->total()]) }}</small>@endunless

                <div class="results">
                @foreach ($daftar as $item)
                    <a href="{{ route('articles.show', $item) }}" class="result">
                        <img src="{{ $item->image_url ?? asset('images/pages/sejarah.jpg') }}" alt="" loading="lazy">
                        <div>
                            <h4>{!! $sorot($item->tr('title')) !!}</h4>
                            <p>{!! $sorot($item->ringkasan(200)) !!}</p>
                            <small class="result__meta">{{ $item->category?->name }}@if ($item->category && $item->date_post) - @endif{{ $item->date_post?->translatedFormat('j F Y') }}</small>
                        </div>
                    </a>
                @endforeach
                </div>

                @if (! $kosong && $hasil->hasPages())
                    <nav class="pager" aria-label="{{ __('Halaman') }}">
                        @if ($hasil->previousPageUrl())
                            <a href="{{ $hasil->previousPageUrl() }}" class="btn-pill btn-blue btn-sm">{{ __('Sebelumnya') }}</a>
                        @endif
                        @if ($hasil->nextPageUrl())
                            <a href="{{ $hasil->nextPageUrl() }}" class="btn-pill btn-blue btn-sm">{{ __('Berikutnya') }}</a>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </section>
@endsection
