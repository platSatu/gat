@extends('layouts.frontend')

@section('title', __('Kategori'))

@section('content')
    {{-- Figma "Kategori" (Pengajaran > Kategori): kartu 2 kolom (strip gambar + keterangan krem).
         Kategori, keterangan & thumbnail dari admin Category Article; tanpa thumbnail = gambar artikel terbaru di kategori itu. --}}
    @php $cadangan = ['images/about/berakar.jpg', 'images/pages/sejarah.jpg', 'images/about/mengenal.jpg', 'images/about/restorasi.jpg']; @endphp

    <section class="page page--slate cats-page">
        <div class="container">
            <nav class="crumbs" aria-label="{{ __('Navigasi') }}">
                <a href="{{ route('teaching') }}">{{ __('Pengajaran') }}</a>
                <span aria-hidden="true">&gt;</span>
                <span aria-current="page">{{ __('Kategori') }}</span>
            </nav>
            <h1 class="cats-page__title">{{ __('Kategori') }}</h1>

            @if ($kategori->isNotEmpty())
                <div class="cat-grid">
                    @foreach ($kategori as $item)
                        <a href="{{ route('articles.category', $item) }}" class="cat-card">
                            <div class="cat-card__img">
                                <img src="{{ $item->gambar ?? asset($cadangan[$loop->index % 4]) }}" alt="" loading="lazy">
                                <h2>{{ $item->nama }}</h2>
                            </div>
                            <p class="cat-card__body">{{ $item->deskripsi }}</p>{{-- hanya keterangan dari admin (jumlah artikel tidak ditampilkan) --}}
                        </a>
                    @endforeach
                </div>
            @else
                <p class="list-empty">{{ __('Belum ada artikel dalam bahasa ini.') }}</p>
            @endif
        </div>
    </section>
@endsection
