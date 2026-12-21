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
        // Judul dipecah jadi dua baris (baris kedua menjorok), seperti referensi desain. Judul pendek tetap satu baris.
        $duaBaris = function (?string $judul): array {
            $kata = preg_split('/\s+/u', trim((string) $judul), -1, PREG_SPLIT_NO_EMPTY);
            if (count($kata) < 3) {
                return [implode(' ', $kata), null];
            }
            // Pilih titik potong yang membuat panjang kedua baris paling seimbang.
            $terbaik = 1;
            $selisihTerkecil = PHP_INT_MAX;
            for ($i = 1; $i < count($kata); $i++) {
                $selisih = abs(mb_strlen(implode(' ', array_slice($kata, 0, $i))) - mb_strlen(implode(' ', array_slice($kata, $i))));
                if ($selisih < $selisihTerkecil) {
                    [$terbaik, $selisihTerkecil] = [$i, $selisih];
                }
            }

            return [implode(' ', array_slice($kata, 0, $terbaik)), implode(' ', array_slice($kata, $terbaik))];
        };
        $jumlah = count($blocks);
        $gambarDari = fn ($b) => $b['image_url'] ?? (isset($b['image']) ? asset($b['image']) : null);
    @endphp

    {{--
        Layout (terinspirasi template "Brume"): blok pertama = hero layar penuh dengan judul besar & baris navigasi bawah,
        blok berikutnya = baris teks + foto bergantian kiri/kanan, label vertikal di sisi kiri, muncul halus saat digulir.
        Warna, gambar, dan isi tetap sama (dari admin Tentang Kami). Gerakan di frontend.js bagian "Tentang":
        hero tertahan & meredup lalu tertutup baris berikutnya, warna latar berganti pelan, foto terbuka seperti tirai mengikuti scroll.
    --}}
    <div class="about-v2">
        @foreach ($blocks as $block)
            @php
                $gambar = $gambarDari($block);
                $nomor = str_pad($loop->iteration, 2, '0', STR_PAD_LEFT);
                $total = str_pad($jumlah, 2, '0', STR_PAD_LEFT);
            @endphp

            @if ($loop->first)
                <section @class(['about-hero', 'about-hero--tinted' => $block['tinted'] ?? false]) id="tentang-1" data-vt-url="{{ $block['url'] }}" data-about-hero>
                    <span class="about-hero__dim" aria-hidden="true"></span>
                    @if ($gambar)
                        <img class="about-hero__img" src="{{ $gambar }}" alt="" data-about-parallax data-vt="img">
                    @endif
                    <div class="about-hero__inner">
                        <p class="about-label">{{ $block['title'] }}</p>
                        <h1 class="about-hero__title" data-vt="title">{{ filled($block['subtitle'] ?? null) ? $block['subtitle'] : $block['title'] }}</h1>
                        @if (filled($block['text'] ?? null))<p class="about-hero__text">{{ $block['text'] }}</p>@endif
                        <div class="about-hero__actions">
                            <a href="{{ $block['url'] }}" class="about-btn">{{ $block['button'] }}</a>
                            @if ($jumlah > 1)
                                <a href="#tentang-2" class="about-link"><span class="about-link__line" aria-hidden="true"></span>{{ __('Gulir') }}</a>
                            @endif
                        </div>
                    </div>
                    @if ($jumlah > 1)
                        <nav class="about-hero__bar" aria-label="{{ __('Tentang Gatsu') }}">
                            <span class="about-hero__count">{{ $nomor }} / {{ $total }}</span>
                            <ul>
                                @foreach (array_slice($blocks, 1) as $lain)
                                    <li><a href="#tentang-{{ $loop->iteration + 1 }}">{{ $lain['title'] }}</a></li>
                                @endforeach
                            </ul>
                        </nav>
                    @endif
                </section>
                @if ($jumlah > 1)
                    {{-- Semua baris dibungkus satu lapisan: naik menutupi hero (seperti tirai), warna latarnya berganti pelan mengikuti scroll. --}}
                    <div class="about-rows" data-about-rows>
                @endif
            @else
                @php [$baris1, $baris2] = $duaBaris($block['title']); @endphp
                <section @class(['about-row', 'about-row--flip' => $loop->iteration % 2 === 1, 'about-row--tinted' => $block['tinted'] ?? false]) id="tentang-{{ $loop->iteration }}" data-vt-url="{{ $block['url'] }}" data-about-bg="{{ $loop->iteration % 2 === 1 ? '#34506a' : '#3a566d' }}">
                    <div class="about-row__inner">
                        <p class="about-rail" aria-hidden="true">{{ $block['title'] }}</p>

                        <div class="about-row__text" data-about-reveal>
                            <span class="about-row__num">{{ $nomor }} <span>/ {{ $total }}</span></span>
                            <h2 class="about-row__title" data-vt="title">
                                <span>{{ $baris1 }}</span>
                                @if ($baris2)<span class="about-row__indent">{{ $baris2 }}</span>@endif
                            </h2>
                            @if (filled($block['subtitle'] ?? null))<p class="about-row__sub">{{ $block['subtitle'] }}</p>@endif
                            @if (filled($block['text'] ?? null))<p class="about-row__body">{{ $block['text'] }}</p>@endif
                            <a href="{{ $block['url'] }}" class="about-link"><span class="about-link__line" aria-hidden="true"></span>{{ $block['button'] }}</a>
                        </div>

                        @if ($gambar)
                            <figure class="about-row__media" data-about-wipe>
                                <img src="{{ $gambar }}" alt="" loading="lazy" data-about-parallax data-vt="img">
                            </figure>
                        @endif
                    </div>
                </section>
            @endif
            @if ($loop->last && $jumlah > 1)
                    </div>
            @endif
        @endforeach
    </div>
@endsection
