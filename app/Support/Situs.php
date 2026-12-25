<?php

namespace App\Support;

use App\Models\Bahasa;
use App\Models\Pengaturan;
use Illuminate\Support\Str;

/**
 * Pengaturan Situs & SEO untuk halaman publik (diisi di admin Settings → Situs & SEO, tabel `pengaturan`).
 * Semua bacaan punya nilai bawaan, jadi website tetap jalan walau pengaturan belum diisi.
 */
class Situs
{
    /** Kunci pengaturan media sosial => label. */
    public const SOSIAL = [
        'sosial_facebook' => 'Facebook',
        'sosial_instagram' => 'Instagram',
        'sosial_youtube' => 'Youtube',
        'sosial_tiktok' => 'TikTok',
        'sosial_whatsapp' => 'WhatsApp',
    ];

    public static function nama(): string
    {
        return Pengaturan::ambil('situs_nama') ?: (string) config('app.name');
    }

    /** Judul tab browser untuk beranda (per bahasa, cadangan: Indonesia, lalu nama website). */
    public static function judulBeranda(): string
    {
        return self::perBahasa('seo_judul') ?: self::nama();
    }

    public static function deskripsi(): string
    {
        return self::perBahasa('seo_deskripsi')
            ?: __('GBI Jl. Jend. Gatot Subroto — gereja lokal di bawah naungan Sinode Gereja Bethel Indonesia.');
    }

    public static function kataKunci(): ?string
    {
        return Pengaturan::ambil('seo_kata_kunci');
    }

    /** URL lengkap gambar share (OG image). */
    public static function ogGambar(): ?string
    {
        $path = Pengaturan::ambil('og_gambar');

        return $path ? asset($path) : null;
    }

    public static function favicon(): string
    {
        return asset(Pengaturan::ambil('favicon') ?: 'images/logo/96.png');
    }

    /**
     * Link media sosial yang diisi: [label => url]. Kalau belum ada yang diisi sama sekali, dipakai link bawaan lama.
     */
    public static function sosial(): array
    {
        $hasil = [];
        foreach (self::SOSIAL as $kunci => $label) {
            if ($url = Pengaturan::ambil($kunci)) {
                $hasil[$label] = $kunci === 'sosial_whatsapp' && ! Str::startsWith($url, 'http')
                    ? 'https://wa.me/'.preg_replace('/\D/', '', preg_replace('/^0/', '62', $url))
                    : $url;
            }
        }

        return $hasil ?: [
            'Facebook' => 'https://www.facebook.com/',
            'Instagram' => 'https://www.instagram.com/',
            'Youtube' => 'https://www.youtube.com/',
        ];
    }

    /**
     * Apakah ini domain utama (gbigatsu.id / www.gbigatsu.id)?
     * Di domain lain (demo, localhost) halaman otomatis noindex dan skrip analytics tidak dimuat,
     * supaya Google tidak mengindeks demo dan data analytics tidak tercampur.
     */
    public static function domainUtama(): bool
    {
        $domain = strtolower((string) config('gatsu.statistik.domain', 'gbigatsu.id'));
        $host = strtolower(request()->getHost());

        return $host === $domain || $host === 'www.'.$domain;
    }

    public static function noindex(): bool
    {
        return Pengaturan::ambil('noindex') === '1' || ! self::domainUtama();
    }

    public static function pakaiTracking(): bool
    {
        return self::domainUtama();
    }

    /** Pilihan kapan layar pembuka muncul (kunci => keterangan di admin). */
    public const PEMBUKA_MUNCUL = [
        'sesi' => 'Sekali per kunjungan (tab/jendela baru)',
        'beranda' => 'Setiap kali beranda dibuka',
        'sekali' => 'Hanya kunjungan pertama di browser itu',
    ];

    /** Nilai bawaan layar pembuka = tampilan dari Figma (dipakai kalau isian di admin kosong). */
    public const PEMBUKA_BAWAAN = ['teks' => 'GBI Gatsu', 'latar' => '#466883', 'warna_teks' => '#ece3d4', 'diam' => 0.9, 'muncul' => 'sesi'];

    /**
     * Pengaturan layar pembuka (loading screen) untuk halaman publik, diatur di admin Hero Beranda.
     * Isian kosong = nilai bawaan (lihat PEMBUKA_BAWAAN), jadi tampilannya sama seperti sebelum ada pengaturan.
     *
     * @return array{aktif: bool, teks: string, logo: ?string, latar: ?string, warna_teks: ?string, diam: int, muncul: string}
     */
    public static function pembuka(): array
    {
        $muncul = Pengaturan::ambil('pembuka_muncul');
        $diam = Pengaturan::ambil('pembuka_diam');

        return [
            'aktif' => Pengaturan::ambil('pembuka_aktif') !== '0',
            'teks' => self::perBahasa('pembuka_teks') ?: self::PEMBUKA_BAWAAN['teks'],
            'logo' => ($logo = Pengaturan::ambil('pembuka_logo')) ? asset($logo) : null,
            'latar' => Pengaturan::ambil('pembuka_warna_latar'),          // null = warna CSS bawaan
            'warna_teks' => Pengaturan::ambil('pembuka_warna_teks'),      // null = warna CSS bawaan
            'diam' => (int) round((is_numeric($diam) ? (float) $diam : self::PEMBUKA_BAWAAN['diam']) * 1000),   // milidetik
            'muncul' => isset(self::PEMBUKA_MUNCUL[$muncul]) ? $muncul : self::PEMBUKA_BAWAAN['muncul'],
        ];
    }

    /** Teks bawaan bagian "Panggilan Kami" di beranda (Bahasa Indonesia; bahasa lain lewat lang/*.json). */
    public const PANGGILAN_BAWAAN = [
        'judul' => 'PANGGILAN KAMI',
        'pembuka' => 'GBI Jl. Jend. Gatot Subroto memiliki panggilan khusus untuk Merestorasi Pondok Daud, yaitu:',
        'isi' => 'Prajurit-prajurit Tuhan yang gagah perkasa yang gaya hidupnya doa, pujian, penyembahan dalam unity siang dan malam serta melakukan kehendak Bapa pada zaman ini.',
        'tombol' => 'Kenali Panggilan Kami',
        'running' => 'DOA – PUJIAN – PENYEMBAHAN',   // teks berjalan di bawah bagian Panggilan Kami
    ];

    /** Teks bawaan satu bagian Panggilan Kami untuk satu bahasa (mis. versi Inggris dari lang/en.json). */
    public static function panggilanBawaan(string $bagian, string $kode): string
    {
        return __(self::PANGGILAN_BAWAAN[$bagian], [], $kode);
    }

    /**
     * Bagian "Panggilan Kami" di beranda (diatur di admin GBI Gatsu → Panggilan Kami, tabel `pengaturan`, kunci panggilan_{bagian}_{kode}).
     * Tiap teks: isian bahasa aktif, kalau kosong -> teks bawaan bahasa itu (form admin sudah terisi teks bawaan, jadi tinggal diubah).
     * Link tombol kosong -> halaman Tentang.
     *
     * @return array{judul: string, pembuka: string, isi: string, tombol: string, running: string, url: string}
     */
    public static function panggilan(): array
    {
        $kode = app()->getLocale();
        $hasil = [];
        foreach (array_keys(self::PANGGILAN_BAWAAN) as $bagian) {
            $hasil[$bagian] = Pengaturan::ambil('panggilan_'.$bagian.'_'.$kode) ?: self::panggilanBawaan($bagian, $kode);
        }

        $link = trim((string) Pengaturan::ambil('panggilan_link'));
        $hasil['url'] = $link === '' ? route('about')
            : (preg_match('#^(https?:)?//|^(mailto|tel):#i', $link) ? $link : url(ltrim($link, '/')));

        return $hasil;
    }

    /** Teks bawaan halaman Memberi per bahasa (dipakai selama isian admin kosong). */
    public const MEMBERI_BAWAAN = [
        'id' => [
            'judul' => 'Memberi',
            'ayat' => "Hendaklah masing-masing memberikan menurut kerelaan hatinya, jangan dengan sedih hati atau karena paksaan, sebab Allah mengasihi orang yang memberi dengan sukacita.\n2 Kor 9:7",
            'penutup' => 'Terima kasih telah memberi dengan sukacita kepada Tuhan!',
            'rekening' => "BCA cabang Menara Ancol\nAc. 6350070778\nA/n GBI JL GATOT SUBROTO",
        ],
        'en' => [
            'judul' => 'GIVE',
            'ayat' => "Each of you should give what you have decided in your heart to give, not reluctantly or under compulsion, for God loves a cheerful giver.\n2 Corinthians 9:7 NIV",
            'penutup' => 'Thank you for giving cheerfully unto the Lord!',
            'rekening' => "Beneficiary Name GBI JL GATOT SUBROTO\nBeneficiary Account Number 6350070778\nBeneficiary Bank PT Bank Central Asia Tbk (BCA)\nSWIFT/BIC Code CENAIDJA\nBank Country Indonesia\nBranch BCA KCP Menara Ancol\nBranch Address Jl. Pasir Putih Raya, North Jakarta 14430\nPurpose of Transfer Church Offering / Donation\nBeneficiary Address Sentul City, Jl. Akses Convention Center No.1, Cipambuan, Kec. Babakan Madang, Kabupaten Bogor, Jawa Barat 16810\nBeneficiary Email otp@hmministry.com",
        ],
    ];

    /** Teks bawaan satu bagian halaman Memberi untuk satu bahasa (bahasa tanpa bawaan -> versi Inggris, lalu Indonesia). */
    public static function memberiBawaan(string $bagian, string $kode): string
    {
        return self::MEMBERI_BAWAAN[$kode][$bagian] ?? self::MEMBERI_BAWAAN['en'][$bagian] ?? self::MEMBERI_BAWAAN['id'][$bagian];
    }

    /**
     * Halaman Memberi / Give (diatur di admin GBI Gatsu → Memberi, tabel `pengaturan`, kunci memberi_{bagian}_{kode}).
     * Teks per bahasa: isian bahasa itu, kalau kosong -> teks bawaan bahasa itu. Logo & nama bank sama untuk semua bahasa.
     *
     * @return array{judul: string, ayat: string, penutup: string, rekening: string[], logo: ?string, bank: string}
     */
    public static function memberi(?string $kode = null): array
    {
        $kode ??= app()->getLocale();
        $hasil = [];
        foreach (['judul', 'ayat', 'penutup', 'rekening'] as $bagian) {
            $hasil[$bagian] = Pengaturan::ambil('memberi_'.$bagian.'_'.$kode) ?: self::memberiBawaan($bagian, $kode);
        }
        $hasil['rekening'] = array_values(array_filter(array_map('trim', preg_split('/\R/u', $hasil['rekening']))));
        $logo = Pengaturan::ambil('memberi_logo');
        $hasil['logo'] = $logo ? asset($logo) : null;
        $hasil['bank'] = Pengaturan::ambil('memberi_bank') ?: 'BCA';

        return $hasil;
    }

    /** Data kontak bawaan (sama untuk semua bahasa) — dipakai selama isian admin kosong. */
    public const KONTAK_UMUM_BAWAAN = [
        'telepon' => '(021) 87950639',
        'email' => 'otp@hmministry.com',
        'alamat' => 'Sentul City, Jl. Akses Convention Center No.1, Kab. Bogor, Jawa Barat, Indonesia',
    ];

    /** Teks bawaan halaman Kontak per bahasa. */
    public const KONTAK_BAWAAN = [
        'id' => [
            'judul' => 'Mari Terhubung!',
            'intro' => 'Punya pertanyaan atau ingin terhubung dengan pelayanan kami? Klik ikon untuk langsung menghubungi kami, atau salin informasi kontak yang tersedia.',
            'jam' => '(09.00 - 16.00) No Call',
            'memberi' => 'Ambil bagian dalam mendukung pelayanan kami. Lihat Cara Memberi',
        ],
        'en' => [
            'judul' => "Let's Connect!",
            'intro' => 'Have a question or want to connect with our ministry? Click an icon to contact us directly, or copy the contact details provided.',
            'jam' => '(09.00 - 16.00) No Call',
            'memberi' => 'Take part in supporting our ministry. See Ways to Give',
        ],
    ];

    public static function kontakBawaan(string $bagian, string $kode): string
    {
        return self::KONTAK_BAWAAN[$kode][$bagian] ?? self::KONTAK_BAWAAN['en'][$bagian] ?? self::KONTAK_BAWAAN['id'][$bagian];
    }

    /**
     * Halaman Kontak (admin GBI Gatsu → Kontak; tabel `pengaturan`, kunci kontak_*).
     * Telepon/email/alamat/WhatsApp/maps sama untuk semua bahasa; judul, paragraf, keterangan jam & kalimat Memberi per bahasa.
     * Baris yang dikosongkan admin tidak ditampilkan. Link tel:, mailto:, wa.me & Google Maps dibuat otomatis.
     */
    public static function kontak(?string $kode = null): array
    {
        $kode ??= app()->getLocale();
        $teks = fn (string $bagian) => Pengaturan::ambil('kontak_'.$bagian.'_'.$kode) ?: self::kontakBawaan($bagian, $kode);
        // Sebelum admin pernah menyimpan: data bawaan. Sesudahnya: persis isian admin (kosong = baris disembunyikan).
        $tersimpan = Pengaturan::ambil('kontak_tersimpan') === '1';
        $umum = fn (string $bagian) => trim((string) ($tersimpan ? Pengaturan::ambil('kontak_'.$bagian) : (self::KONTAK_UMUM_BAWAAN[$bagian] ?? '')));

        $telepon = $umum('telepon');
        $email = $umum('email');
        $alamat = $umum('alamat');
        $wa = $umum('whatsapp');
        $maps = $umum('maps');

        $angka = preg_replace('/\D/', '', $telepon);
        $waAngka = preg_replace('/\D/', '', preg_replace('/^\s*0/', '62', $wa));

        return [
            'judul' => $teks('judul'),
            'intro' => $teks('intro'),
            'memberi' => $teks('memberi'),
            'memberi_bagian' => self::pecahTautan($teks('memberi')),
            'telepon' => $telepon === '' ? null : [
                // Keterangan jam boleh sengaja dikosongkan admin (sebelum pernah disimpan: teks bawaan).
                'nomor' => $telepon, // hanya nomor yang jadi link
                'jam' => trim($tersimpan ? (string) Pengaturan::ambil('kontak_jam_'.$kode) : self::kontakBawaan('jam', $kode)), // baris di bawah nomor
                'url' => 'tel:+'.(str_starts_with($angka, '0') ? '62'.substr($angka, 1) : $angka),
            ],
            'whatsapp' => $wa === '' ? null : [
                'teks' => $wa,
                'url' => preg_match('#^https?://#i', $wa) ? $wa : 'https://wa.me/'.$waAngka,
            ],
            'email' => $email === '' ? null : ['teks' => $email, 'url' => 'mailto:'.$email],
            'alamat' => $alamat === '' ? null : [
                'teks' => $alamat,
                'url' => $maps !== '' ? $maps : 'https://maps.google.com/?q='.urlencode($alamat),
            ],
        ];
    }

    /**
     * Bagian teks yang dijadikan link: teks di dalam [kurung siku], atau kalau tidak ada, frasa "klik disini"/"klik di sini".
     * Hasil: [sebelum, teks link, sesudah], atau null = seluruh baris jadi link.
     */
    public static function pecahTautan(string $teks): ?array
    {
        if (preg_match('/^(.*?)\[(.+?)\](.*)$/su', $teks, $m)) {
            return [$m[1], $m[2], $m[3]];
        }
        if (preg_match('/^(.*?)(klik\s*di\s*sini|click\s+here)(.*)$/isu', $teks, $m)) {
            return [$m[1], $m[2], $m[3]];
        }

        return null;
    }

    /** Kotak Gatsu News di halaman /kegiatan (admin Events → switch). Belum pernah diatur = tampil. */
    public static function gatsuNewsTampil(): bool
    {
        return Pengaturan::ambil('kegiatan_gatsu_news') !== '0';
    }

    /**
     * Latar header halaman Pelayanan (admin Pelayanan → Latar Halaman): jenis "video" (bawaan) atau "gambar".
     * File kosong = file bawaan public/videos/pelayanan.mp4 & public/images/pages/pelayanan.jpg.
     *
     * @return array{jenis: string, video: ?string, gambar: string, poster: ?string, video_upload: ?string, gambar_upload: ?string}
     */
    public static function latarPelayanan(): array
    {
        $video = Pengaturan::ambil('pelayanan_latar_video');
        $gambar = Pengaturan::ambil('pelayanan_latar_gambar');
        $videoUrl = $video ? asset($video) : (is_file(public_path('videos/pelayanan.mp4')) ? asset('videos/pelayanan.mp4') : null);

        return [
            'jenis' => $videoUrl && Pengaturan::ambil('pelayanan_latar_jenis') !== 'gambar' ? 'video' : 'gambar',
            'video' => $videoUrl,
            'gambar' => asset($gambar ?: 'images/pages/pelayanan.jpg'),
            'poster' => ! $video && is_file(public_path('videos/pelayanan.jpg')) ? asset('videos/pelayanan.jpg') : null,
            'video_upload' => $video,
            'gambar_upload' => $gambar,
        ];
    }

    public static function ambil(string $kunci): ?string
    {
        return Pengaturan::ambil($kunci);
    }

    /** Nilai per bahasa (kunci_{kode}), cadangan: Indonesia. */
    private static function perBahasa(string $kunci): ?string
    {
        return Pengaturan::ambil($kunci.'_'.app()->getLocale()) ?: Pengaturan::ambil($kunci.'_'.Bahasa::UTAMA);
    }
}
