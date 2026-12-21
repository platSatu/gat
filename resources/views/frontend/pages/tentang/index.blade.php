@extends('layouts.frontend')

@section('title', __('Tentang Gatsu'))

@include('frontend.pages.tentang._seamless')

@section('content')
    {{--
        Isi tiap blok: judul, subjudul, teks, gambar, tombol (warna & gambar seperti Figma "Desktop - 2").
        Isi dari tabel `about_sections` (admin: Tentang Kami), dikirim AboutController@index sebagai $sections.
        Kalau tabel belum dibuat ($sections null), dipakai isi lama di bawah ini.
        'tinted' = gambar sudah bernuansa biru (tidak diwarnai lagi oleh website).
    --}}
    @php
        $blocks = $sections?->map(fn ($s) => [
            'title' => $s->tr('name'), 'subtitle' => $s->tr('subtitle'), 'text' => $s->tr('excerpt'),
            'image_url' => $s->background_url, 'tinted' => ! $s->tint,
            'button' => $s->tombol(),
            // Tombol membuka halaman detail berisi isi lengkap (/tentang/{slug}) kalau isi lengkapnya sudah diisi di admin;
            // kalau belum, pakai kolom link seperti sebelumnya. Link di admin tetap tampil sebagai tombol di halaman detail.
            'url' => filled(trim(strip_tags((string) $s->tr('description')))) ? route('about.show', $s) : $s->url,
        ])->all() ?? [
            [
                'title' => __('Mengenal GBI Gatsu'), 'subtitle' => __('Berawal dari sebuah panggilan'), 'image' => 'images/about/mengenal-figma.jpg', 'tinted' => true,
                'text' => __('GBI Jl. Jend. Gatot Subroto, atau yang lebih dikenal sebagai GBI Gatsu, adalah gereja lokal di bawah naungan Sinode Gereja Bethel Indonesia. Berdiri sejak 4 September 1988 di Jakarta, GBI Gatsu terus bertumbuh menjadi sebuah keluarga besar gereja apostolik yang terdiri dari rayon, cabang khusus, dan gereja-gereja cabang di bawah pembinaannya.'),
                'button' => __('Ikuti Perjalanan GBI Gatsu'), 'url' => route('about.history'),
            ],
            [
                'title' => __('Dipimpin dalam Ketaatan kepada Tuhan'), 'image' => 'images/about/dipimpin.jpg', 'figma' => 'images/about/dipimpin-figma.png',
                'text' => __('GBI Gatsu digembalakan oleh Pdt. Dr. Ir. Niko Njotorahardjo sebagai Gembala Jemaat, Gembala Pembina, sekaligus Bapa Rohani. Perjalanan pelayanannya dimulai dari panggilan Tuhan untuk melayani secara penuh waktu dan membawa umat-Nya masuk ke dalam hadirat Tuhan melalui doa, pujian, dan penyembahan.'),
                'button' => __('Lihat Selengkapnya'), 'url' => route('about.history'),
            ],
            [
                'title' => __('Menghidupi Panggilan Restorasi Pondok Daud'), 'image' => 'images/about/restorasi.jpg', 'figma' => 'images/about/restorasi-figma.png',
                'text' => __('Sejak awal, GBI Gatsu menerima panggilan khusus untuk merestorasi Pondok Daud. Panggilan ini diwujudkan dengan membangun prajurit-prajurit Tuhan yang gagah perkasa, yang memiliki gaya hidup doa, pujian, dan penyembahan dalam unity siang dan malam, serta melakukan kehendak Bapa pada zaman ini.'),
                'button' => __('Pahami Panggilan yang Kami Hidupi'), 'url' => route('about.dna'),
            ],
            [
                'title' => __('Berakar dalam Firman, Melangkah dalam Iman'), 'image' => 'images/about/berakar.jpg', 'figma' => 'images/about/berakar-figma.png',
                'text' => __('Sebagai bagian dari Gereja Bethel Indonesia, GBI Gatsu berpegang pada Alkitab sebagai dasar iman dan kehidupan. Setiap pengajaran, pelayanan, dan langkah gereja diarahkan untuk membawa umat semakin mengenal Kristus, hidup dalam kuasa Roh Kudus, bertumbuh dalam kebenaran firman Tuhan, dan mengerjakan Amanat Agung.'),
                'button' => __('Kenali Dasar Iman Kami'), 'url' => route('about.dna'),
            ],
        ];
        // Isi lama: pakai gambar dari Figma (sudah bernuansa biru) kalau filenya sudah ada di public/images/about.
        foreach ($blocks as &$item) {
            if (isset($item['figma']) && file_exists(public_path($item['figma']))) {
                $item['image'] = $item['figma'];
                $item['tinted'] = true;
            }
        }
        unset($item);
    @endphp

    @php
        $jumlah = count($blocks);
        $gambarDari = fn ($b) => $b['image_url'] ?? (isset($b['image']) ? asset($b['image']) : null);
    @endphp

    {{--
        Layout Figma "Desktop - 2": tiap blok = foto layar penuh sebagai latar, judul kapital, sub-judul, teks, tombol di kiri bawah.
        Efek seamless (seperti template Brume): latar halaman hitam; foto tertahan di layar sementara isinya bergulir,
        tepi foto melebur ke hitam, dan saat pindah blok foto lama memudar ke hitam lalu foto baru muncul dari hitam.
        Gerakan di frontend.js bagian "Tentang panel". Tanpa JS / "kurangi animasi": panel tersusun biasa tanpa efek.
    --}}
    <div class="about-stack" data-about-stack>
        @foreach ($blocks as $block)
            @php $gambar = $gambarDari($block); @endphp
            <section @class(['about-panel', 'about-panel--tinted' => $block['tinted'] ?? false]) id="tentang-{{ $loop->iteration }}"
                data-about-panel data-vt-url="{{ $block['url'] }}">
                <div class="about-panel__sticky">
                    <div class="about-panel__media" aria-hidden="true">
                        @if ($gambar)
                            <img class="about-panel__bg" src="{{ $gambar }}" alt="" @unless ($loop->first) loading="lazy" @endunless data-vt="img">
                        @endif
                        <span class="about-panel__shade"></span>
                    </div>

                    <div class="about-panel__content">
                        @if ($loop->first)
                            <h1 class="about-panel__title" data-vt="title">{{ $block['title'] }}</h1>
                        @else
                            <h2 class="about-panel__title" data-vt="title">{{ $block['title'] }}</h2>
                        @endif
                        @if (filled($block['subtitle'] ?? null))<p class="about-panel__sub">{{ $block['subtitle'] }}</p>@endif
                        @if (filled($block['text'] ?? null))<p class="about-panel__text">{{ $block['text'] }}</p>@endif
                        @if (filled($block['button'] ?? null))
                            <a href="{{ $block['url'] }}" class="btn-pill btn-sm about-panel__btn">{{ $block['button'] }}</a>
                        @endif
                    </div>

                    @if ($jumlah > 1)
                        <span class="about-panel__count" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} / {{ str_pad($jumlah, 2, '0', STR_PAD_LEFT) }}</span>
                    @endif
                </div>
            </section>
        @endforeach
    </div>
@endsection
