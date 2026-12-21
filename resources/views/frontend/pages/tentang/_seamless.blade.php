{{--
    Transisi seamless antar halaman Tentang Kami (/tentang <-> /tentang/{slug} <-> /tentang/{slug lain}).
    Memakai View Transitions bawaan browser (Chrome/Edge/Safari terbaru), tanpa library:
      - halaman tidak terasa reload: isi lama memudar, isi baru naik pelan, header tetap diam;
      - gambar blok yang diklik "meluncur" & berubah ukuran ke posisinya di halaman tujuan (dan balik lagi saat kembali).
    Cara kerja: elemen grup ditandai data-vt-url (alamat detail blok itu), di dalamnya data-vt="img" dan data-vt="title".
    Browser yang belum mendukung, atau pengunjung yang memilih "kurangi animasi", membuka halaman biasa.
    Dipasang di tentang/index & tentang/show (keduanya harus ikut supaya transisinya jalan).
--}}
@push('styles')
    <style>
        @view-transition { navigation: auto; }
        @media (prefers-reduced-motion: reduce) { @view-transition { navigation: none; } }
    </style>
    <script>
        (function () {
            if (!('onpagereveal' in window) || !('onpageswap' in window)) return;
            var bersih = function (u) {
                try { var x = new URL(u, location.href); return (x.origin + x.pathname).replace(/\/+$/, ''); } catch (e) { return ''; }
            };
            // Beri nama transisi pada gambar & judul grup yang cocok; dihapus lagi setelah transisi selesai.
            var tandai = function (cocok, vt) {
                var grup = null;
                document.querySelectorAll('[data-vt-url]').forEach(function (g) { if (!grup && cocok(bersih(g.dataset.vtUrl))) grup = g; });
                if (!grup) return;
                // Hanya gambar yang meluncur; judul ikut memudar bersama halaman (ukuran & posisinya terlalu beda -> tampak dobel).
                var el = [[grup.querySelector('[data-vt="img"]'), 'about-img']];
                el.forEach(function (p) { if (p[0]) p[0].style.viewTransitionName = p[1]; });
                vt.finished.finally(function () { el.forEach(function (p) { if (p[0]) p[0].style.viewTransitionName = ''; }); });
            };
            var sini = function () { return bersih(location.href); };
            // Halaman lama (sebelum pindah): grup yang menuju halaman tujuan, atau grup halaman ini sendiri (detail).
            window.addEventListener('pageswap', function (e) {
                if (!e.viewTransition || !e.activation || !e.activation.entry) return;
                var ke = bersih(e.activation.entry.url);
                tandai(function (u) { return u === ke || u === sini(); }, e.viewTransition);
            });
            // Halaman baru (sebelum tampil): grup halaman ini sendiri (detail), atau grup yang tadi dibuka (kembali ke daftar).
            window.addEventListener('pagereveal', function (e) {
                if (!e.viewTransition) return;
                // Isi halaman baru muncul bergiliran (judul -> sub -> teks -> tombol) setelah gambar hampir sampai (CSS html.vt-in).
                var akar = document.documentElement;
                // Arah zoom: ke halaman detail = gambar mengecil (vt-kecil), ke daftar Tentang = gambar membesar (vt-besar).
                // CSS memakai arah ini supaya yang terlihat selalu versi gambar yang lebih besar (tetap tajam, tidak buram).
                var arah = document.querySelector('.about-detail') ? 'vt-kecil' : 'vt-besar';
                akar.classList.add('vt-in', arah);
                e.viewTransition.finished.finally(function () {
                    akar.classList.remove(arah);
                    setTimeout(function () { akar.classList.remove('vt-in'); }, 900);
                });
                var dari = window.navigation && navigation.activation && navigation.activation.from ? bersih(navigation.activation.from.url) : '';
                tandai(function (u) { return u === sini() || (dari && u === dari); }, e.viewTransition);
            });
        })();
    </script>
@endpush
