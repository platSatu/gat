@extends('layouts.frontend')

@section('title', $section->tr('name'))
@section('meta_description', \App\Models\Article::teksPolos($section->tr('excerpt') ?: $section->tr('description'), 155))

@section('content')
    {{--
        Detail blok Tentang Kami (/tentang/{slug}), layout Figma "Desktop - 8" (seperti halaman Sejarah):
        judul, foto membulat, separuh isi lengkap, foto lebar hitam-putih, sisa isi, tombol.
        Isi lengkap = kolom Deskripsi di admin Tentang Kami. Data: AboutController@show.
    --}}
    @php
        // Bagi isi lengkap per paragraf: separuh pertama di atas foto lebar, sisanya di bawah.
        $bagian = preg_split('#(?<=</p>)#i', trim($section->isi), -1, PREG_SPLIT_NO_EMPTY);
        $bagian = array_values(array_filter($bagian, fn ($b) => filled(trim(strip_tags($b)))));
        $tengah = (int) ceil(count($bagian) / 2);
        $atas = implode('', array_slice($bagian, 0, max(1, $tengah)));
        $bawah = implode('', array_slice($bagian, max(1, $tengah)));
        // Foto lebar: gambar blok Tentang lain supaya tidak sama dengan foto di atas.
        $fotoLebar = $lainnya->first(fn ($b) => $b->background_url)?->background_url ?? asset('images/about/berakar.jpg');
    @endphp

    <section class="page page--slate pb-0 about-detail">
        <div class="container">
            <h1 class="page-title page-title--upper text-center">{{ $section->tr('name') }}</h1>
            @if (filled($section->tr('subtitle')))<p class="about-detail__sub">{{ $section->tr('subtitle') }}</p>@endif
            @if ($section->background_url)
                <img class="history-pill" src="{{ $section->background_url }}" alt="">
            @endif
            <div class="history-text about-detail__text">{!! $atas !!}</div>
        </div>

        <img class="history-band" src="{{ $fotoLebar }}" alt="" loading="lazy">

        <div class="container history-foot">
            @if (filled($bawah))
                <div class="history-text about-detail__text mt-0">{!! $bawah !!}</div>
            @endif
            @if (filled($section->link))
                <a href="{{ $section->url }}" class="btn-pill btn-sm text-ink fw-semibold">{{ $section->tombol() }}</a>
            @else
                <a href="{{ route('about') }}" class="btn-pill btn-sm text-ink fw-semibold">{{ __('Kembali ke Tentang') }}</a>
            @endif
        </div>
    </section>
@endsection
