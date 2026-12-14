@extends('layouts.frontend')

@section('title', __('Pengajaran'))
{{-- Sampai 2 kartu (1 baris): pas satu layar termasuk footer. Lebih dari itu halaman bisa digulir, kartu tersusun ke bawah. --}}
@section('body_class', count($kartu) <= 2 ? 'page-fit' : '')

@section('content')
    {{--
        Figma "Pengajaran": kartu krem di atas latar biru-slate (ARTIKEL, KOM EVERYONE, ...), 2 per baris.
        Kartu diatur di admin Pengajaran (Frontend\TeachingController). Link ke situs lain dibuka di tab baru dengan ikon ↗.
    --}}
    <section @class(['fit-page', 'teach-cards-page', 'teach-cards-page--scroll' => count($kartu) > 2])>
        <h1 class="sr-only">{{ __('Pengajaran') }}</h1>
        <div class="teach-cards">
            @foreach ($kartu as $k)
                <article class="teach-card">
                    <h2>{{ $k['title'] }}</h2>
                    @if (filled(trim(strip_tags($k['isi']))))
                        <div class="teach-card__text">{!! $k['isi'] !!}</div>
                    @endif
                    @if ($k['url'])
                        <a href="{{ $k['url'] }}" class="teach-card__btn"
                            @if ($k['luar']) target="_blank" rel="noopener" @endif>
                            {{ $k['button'] }}
                            @if ($k['luar'])<span class="teach-card__ext" aria-hidden="true">↗</span><span class="sr-only">({{ __('membuka tab baru') }})</span>@endif
                        </a>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
@endsection
