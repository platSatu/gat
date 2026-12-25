@extends('layouts.frontend')

@section('title', __('Pelayanan'))

@section('content')
    {{-- Figma "Pelayanan & Ministry": header layar penuh (seperti Kegiatan), teks & tombol di tengah.
         Latar video atau gambar diatur di admin Pelayanan → Latar Halaman ($latar dari Situs::latarPelayanan()). --}}
    <section class="ministry-hero">
        @if ($latar['jenis'] === 'video')
            <video class="ministry-hero__bg" autoplay muted loop playsinline preload="auto" aria-hidden="true" @if ($latar['poster']) poster="{{ $latar['poster'] }}" @endif>
                <source src="{{ $latar['video'] }}" type="video/mp4">
            </video>
        @else
            <img class="ministry-hero__bg" src="{{ $latar['gambar'] }}" alt="">
        @endif
        <div>
            <h1>{{ __('Pelayanan GBI Gatsu') }}</h1>
            <div class="ministry-hero__card">
                <p>{{ __('Melalui berbagai pelayanan, GBI Jl. Jend. Gatot Subroto hadir untuk melayani, membangun kehidupan, dan menghadirkan kasih Tuhan bagi jemaat serta masyarakat. Temukan pelayanan kami dan lihat bagaimana Anda dapat terhubung, terlibat, atau memperoleh dukungan yang dibutuhkan.') }}</p>
                <a href="#daftar-pelayanan" class="btn-pill btn-sm">{{ __('Jelajahi Pelayanan Kami') }}</a>
            </div>
        </div>
    </section>

    {{--
        Daftar pelayanan (Figma: 2 kartu Graha Bina Asuh & Menara Doa SICC), tampilan etalase ala nivisgear.com:
        judul besar kiri, foto tengah, keterangan kanan, gambar kecil di atas untuk berpindah pelayanan.
        Interaksi di frontend.js "Etalase pelayanan". Isi & gambar diatur di admin Pelayanan.
    --}}
    {{-- $pelayanan dari Frontend\MinistryController (admin Pelayanan): nama, slogan, teks, gambar (URL penuh), url. --}}

    {{-- Saat digulir, etalase menempel di layar dan berganti ke pelayanan berikutnya (frontend.js "Etalase pelayanan"). --}}
    <section class="ministry-list" id="daftar-pelayanan" data-showcase-scroll style="--slides: {{ count($pelayanan) }}">
        <div class="ministry-list__pin">
        <div class="ministry-showcase" data-showcase>
            <div class="ministry-showcase__thumbs" role="tablist" aria-label="{{ __('Pilih pelayanan') }}">
                @foreach ($pelayanan as $item)
                    <button type="button" role="tab" data-showcase-tab="{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        aria-controls="pelayanan-{{ $loop->iteration }}" @class(['is-active' => $loop->first]) title="{{ $item['nama'] }}">
                        <img src="{{ $item['gambar'] }}" alt="{{ $item['nama'] }}" loading="lazy">
                    </button>
                @endforeach
            </div>

            @foreach ($pelayanan as $item)
                <article class="ministry-showcase__slide @if ($loop->first) is-active @endif" id="pelayanan-{{ $loop->iteration }}"
                    role="tabpanel" data-showcase-slide @unless ($loop->first) hidden @endunless>
                    <div class="ministry-showcase__lead">
                        <p class="ministry-showcase__slogan">{{ $item['slogan'] }}</p>
                    </div>

                    <figure class="ministry-showcase__media">
                        <img src="{{ $item['gambar'] }}" alt="{{ $item['nama'] }}" @unless ($loop->first) loading="lazy" @endunless>
                    </figure>

                    <div class="ministry-showcase__info">
                        <div>
                            <h2>{{ $item['nama'] }}</h2>
                            <p>{{ $item['teks'] }}</p>
                        </div>
                        <div class="ministry-showcase__actions">
                            @if ($item['url'])
                                <a href="{{ $item['url'] }}" class="ministry-showcase__btn ministry-showcase__btn--light">{{ __('Jelajahi Pelayanan Kami') }}</a>
                            @endif
                            <button type="button" class="ministry-showcase__btn" data-showcase-next>
                                {{ __('Pelayanan berikutnya') }}
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg>
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        </div>
    </section>
@endsection
