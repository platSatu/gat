@extends('layouts.frontend')

@section('title', $article->metaJudul())
@section('meta_description', $article->metaDeskripsi())
{{-- Pratinjau saat dibagikan (WhatsApp dll.): judul, deskripsi & gambar artikel (head.blade.php membaca section ini). --}}
@section('og_type', 'article')
@if ($article->image_url)
    @section('og_image', $article->image_url)
@endif

@section('content')
    {{-- Figma "Gatsu News" (detail): judul, gambar + isi, "Baca juga". Data dari ArticleController@show. --}}
    <section class="page page--slate">
        <div class="container">
            <h1 class="page-title">{{ $article->tr('title') }}</h1>
            <p class="article-meta">
                @if ($article->category)
                    <a href="{{ route('articles.category', $article->category) }}">{{ $article->category->name }}</a>
                @endif
                @if ($article->category && $article->date_post) · @endif
                {{ $article->date_post?->translatedFormat('j F Y') }}
            </p>

            {{--
                Bagikan: WhatsApp mengirim judul, deskripsi singkat & link; pratinjau (gambar, judul, deskripsi)
                diambil WhatsApp dari meta og: halaman ini. Tombol "Bagikan" lain = menu bagikan bawaan HP / salin link.
            --}}
            @php
                $linkArtikel = route('articles.show', $article);
                $teksWa = '*'.$article->metaJudul().'*'."\n".$article->metaDeskripsi()."\n\n".$linkArtikel;
            @endphp
            <div class="share-bar" data-share-bar>
                <span class="share-bar__label">{{ __('Bagikan') }}:</span>
                <a class="share-bar__btn share-bar__btn--wa" href="https://wa.me/?text={{ rawurlencode($teksWa) }}" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm0 18.2a8.2 8.2 0 01-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1112 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.6.8-.8 1-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.3-.4.2-.4.6-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 00-.7.3 3 3 0 00-.9 2.2 5.2 5.2 0 001.1 2.8 11.9 11.9 0 004.6 4c1.7.7 2.4.8 3.2.7a2.8 2.8 0 001.8-1.3 2.3 2.3 0 00.2-1.3c-.1-.1-.3-.2-.5-.3z"/></svg>
                    WhatsApp
                </a>
                <button type="button" class="share-bar__btn" data-share-native data-title="{{ $article->metaJudul() }}" data-text="{{ $article->metaDeskripsi() }}"
                    data-url="{{ $linkArtikel }}" data-copied="{{ __('Link disalin') }}">
                    @include('frontend.partials.icon', ['name' => 'share'])
                    <span>{{ __('Bagikan') }}</span>
                </button>
            </div>

            <article class="article-body">
                <img class="strip-card__photo" src="{{ $article->image_url ?? asset('images/pages/sejarah.jpg') }}" alt="{{ $article->tr('title') }}">
                <div class="strip-card__body article-content">
                    {!! $article->isi !!}
                </div>
            </article>

            <div class="related">
                @if ($bacaJuga->isNotEmpty())
                    <h2>{{ __('Baca juga:') }}</h2>
                    @foreach ($bacaJuga as $item)
                        <a href="{{ route('articles.show', $item) }}" class="related-card">
                            <img src="{{ $item->image_url ?? asset('images/about/berakar.jpg') }}" alt="" loading="lazy">
                            <div>
                                <h3>{{ $item->tr('title') }}</h3>
                                <p>{{ $item->ringkasan(180) }}</p>
                            </div>
                        </a>
                    @endforeach
                @endif
                <a href="{{ $article->category ? route('articles.category', $article->category) : route('articles.all') }}" class="btn-pill btn-blue btn-sm">{{ __('Lihat Lebih Banyak Artikel') }}</a>
            </div>
        </div>
    </section>
@endsection
