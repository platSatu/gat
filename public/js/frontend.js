/* GBI Gatsu v2 — interaksi website publik (tanpa library). */
(function () {
    'use strict';

    /* Loading screen (pengaturan di admin Hero Beranda → Layar Pembuka; yang sudah pernah tampil dihapus di partials/loader).
       Urutan (lihat frontend.css): tulisan diam (data-hold, bawaan 0,9 dtk) -> bergeser ke kiri (1,9 dtk) -> lingkaran mengecil (2 dtk setelah mulai bergerak).
       data-mode: sesi = sekali per kunjungan, sekali = kunjungan pertama saja, beranda = setiap buka beranda. */
    var loader = document.querySelector('[data-loader]');
    if (loader) {
        document.body.classList.add('is-locked');
        window.addEventListener('load', function () {
            var hold = parseInt(loader.getAttribute('data-hold'), 10);
            if (isNaN(hold) || hold < 0) { hold = 900; } // tulisan diam dulu sebelum mulai bergerak
            var mode = loader.getAttribute('data-mode') || 'sesi';
            setTimeout(function () { loader.classList.add('is-done'); }, hold);
            setTimeout(function () { document.body.classList.remove('is-locked'); }, hold + 2200);
            setTimeout(function () { loader.remove(); }, hold + 3000);
            try {
                if (mode === 'sekali') { localStorage.setItem('gatsu-loaded', '1'); }
                else if (mode === 'sesi') { sessionStorage.setItem('gatsu-loaded', '1'); }
            } catch (e) {}
        });
    }

    /* Menu layar penuh */
    var menu = document.querySelector('[data-menu]');
    var openers = document.querySelectorAll('[data-menu-open]');
    var closers = document.querySelectorAll('[data-menu-close]');
    var lastFocus = null;

    function setMenu(open) {
        if (!menu) return;
        // Lingkaran menu membesar/mengecil dari tengah tombol Menu.
        var origin = document.querySelector('[data-menu-open]');
        if (origin) {
            var r = origin.getBoundingClientRect();
            menu.style.setProperty('--mx', (r.left + r.width / 2) + 'px');
            menu.style.setProperty('--my', (r.top + r.height / 2) + 'px');
        }
        menu.classList.toggle('is-open', open);
        menu.setAttribute('aria-hidden', open ? 'false' : 'true');
        document.body.classList.toggle('is-locked', open);
        openers.forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
        if (open) {
            // Fokus ke tombol Close (bukan link menu pertama): kalau link yang difokus, browser menggulungnya
            // ke dalam "jendela" li sehingga link itu langsung muncul tanpa animasi naik.
            lastFocus = document.activeElement;
            var first = menu.querySelector('[data-menu-close]') || menu.querySelector('a, button');
            if (first) first.focus({ preventScroll: true });
        } else if (lastFocus) {
            lastFocus.focus({ preventScroll: true });
        }
    }
    openers.forEach(function (b) { b.addEventListener('click', function () { setMenu(true); }); });
    closers.forEach(function (b) { b.addEventListener('click', function () { setMenu(false); }); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && menu && menu.classList.contains('is-open')) setMenu(false);
    });

    /* Slider kartu (hero): [data-slider] berisi [data-slide], tombol [data-prev]/[data-next], titik [data-dots]. */
    document.querySelectorAll('[data-slider]').forEach(function (slider) {
        var slides = slider.querySelectorAll('[data-slide]');
        var dotsWrap = slider.querySelector('[data-dots]');
        if (slides.length < 2) {
            slider.querySelectorAll('[data-prev], [data-next], [data-dots]').forEach(function (el) { el.hidden = true; });
            return;
        }
        var index = 0, timer = null;
        var dots = [];

        slides.forEach(function (_, i) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.setAttribute('aria-label', 'Slide ' + (i + 1));
            dot.addEventListener('click', function () { go(i); restart(); });
            dotsWrap.appendChild(dot);
            dots.push(dot);
        });

        function go(i) {
            index = (i + slides.length) % slides.length;
            slides.forEach(function (s, n) { s.classList.toggle('is-active', n === index); });
            dots.forEach(function (d, n) { d.classList.toggle('is-active', n === index); });
        }
        function restart() {
            clearInterval(timer);
            timer = setInterval(function () { go(index + 1); }, 7000);
        }

        slider.querySelector('[data-prev]').addEventListener('click', function () { go(index - 1); restart(); });
        slider.querySelector('[data-next]').addEventListener('click', function () { go(index + 1); restart(); });
        go(0);
        restart();
    });

    /* Deret kartu yang bisa digeser: tombol [data-scroll-prev]/[data-scroll-next] menggeser [data-scroll-track]. */
    /* Header: beri latar setelah halaman digulung sedikit (lihat .site-header.is-scrolled di CSS). */
    var siteHeader = document.querySelector('[data-site-header]');
    if (siteHeader) {
        var setHeader = function () { siteHeader.classList.toggle('is-scrolled', window.scrollY > 24); };
        window.addEventListener('scroll', setHeader, { passive: true });
        setHeader();
    }

    /* Slider kartu (Highlights): geser 1 kartu per klik dan berputar terus (tak berujung) ke kanan maupun ke kiri,
       jalan otomatis tiap 5 detik (berhenti saat kursor/jari di atas slider atau tab tidak terlihat).
       Caranya: kartu digandakan di depan & belakang; setelah geseran selesai, posisi dilompatkan diam-diam ke salinan
       tengah yang sama persis, jadi pengunjung tidak pernah melihat "kembali ke awal". */
    document.querySelectorAll('[data-scroller]').forEach(function (wrap) {
        var track = wrap.querySelector('[data-scroll-track]');
        if (!track) return;
        var prev = wrap.querySelector('[data-scroll-prev]');
        var next = wrap.querySelector('[data-scroll-next]');
        var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var asli = Array.prototype.slice.call(track.children);
        var putar = false, lebarSet = 0;

        function melimpah() { return track.scrollWidth - track.clientWidth > 2; }

        function salin(el) {
            var c = el.cloneNode(true);
            c.setAttribute('aria-hidden', 'true');
            c.setAttribute('tabindex', '-1');
            c.setAttribute('data-clone', '');
            c.querySelectorAll('a, button').forEach(function (x) { x.setAttribute('tabindex', '-1'); });
            if (c.matches('a, button')) c.setAttribute('tabindex', '-1');
            return c;
        }

        function lompat(left) {
            var snap = track.style.scrollSnapType;
            track.style.scrollSnapType = 'none';
            track.scrollTo({ left: left, behavior: 'instant' });
            track.style.scrollSnapType = snap;
        }

        function ukur() {
            if (!putar) return;
            lebarSet = asli[0] && track.children[asli.length * 2]
                ? asli[0].offsetLeft - track.children[0].offsetLeft
                : 0;
        }

        /* Jaga posisi selalu di salinan tengah: [lebarSet, 2*lebarSet). */
        function rapikan() {
            if (!putar || !lebarSet) return;
            var x = track.scrollLeft;
            if (x < lebarSet - 2) lompat(x + lebarSet);
            else if (x >= lebarSet * 2 - 2) lompat(x - lebarSet);
        }

        if (melimpah() && asli.length > 1) {
            putar = true;
            var depan = document.createDocumentFragment(), belakang = document.createDocumentFragment();
            asli.forEach(function (el) { depan.appendChild(salin(el)); belakang.appendChild(salin(el)); });
            track.insertBefore(depan, track.firstChild);
            track.appendChild(belakang);
            ukur();
            lompat(lebarSet);
        }

        var tunda = 0;
        track.addEventListener('scroll', function () {
            clearTimeout(tunda);
            tunda = setTimeout(rapikan, 140); /* cadangan untuk browser tanpa event scrollend */
        }, { passive: true });
        track.addEventListener('scrollend', function () { clearTimeout(tunda); rapikan(); });

        function step(dir) {
            var card = track.firstElementChild;
            var amount = card ? card.getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || 24) : track.clientWidth;
            if (!melimpah()) return;
            if (!putar) { /* cadangan: slider tanpa salinan */
                var max = track.scrollWidth - track.clientWidth;
                if (dir > 0 && track.scrollLeft >= max - 2) return track.scrollTo({ left: 0, behavior: reduce ? 'auto' : 'smooth' });
                if (dir < 0 && track.scrollLeft <= 2) return track.scrollTo({ left: max, behavior: reduce ? 'auto' : 'smooth' });
            }
            rapikan();
            track.scrollBy({ left: dir * amount, behavior: reduce ? 'auto' : 'smooth' });
        }

        var timer = 0;
        function stop() { clearInterval(timer); timer = 0; }
        function start() {
            stop();
            if (!reduce && melimpah()) timer = setInterval(function () { step(1); }, 5000);
        }

        if (prev) prev.addEventListener('click', function () { step(-1); start(); });
        if (next) next.addEventListener('click', function () { step(1); start(); });
        wrap.addEventListener('mouseenter', stop);
        wrap.addEventListener('mouseleave', start);
        wrap.addEventListener('touchstart', stop, { passive: true });
        wrap.addEventListener('touchend', start, { passive: true });
        wrap.addEventListener('focusin', stop);
        wrap.addEventListener('focusout', start);
        document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
        window.addEventListener('resize', function () {
            if (putar) {
                var urut = lebarSet ? (track.scrollLeft - lebarSet) / lebarSet : 0;
                ukur();
                lompat(lebarSet + urut * lebarSet);
            }
            start();
        });
        start();
    });

    /* Kartu yang bisa dibalik (DNA Kami) */
    document.querySelectorAll('[data-flip]').forEach(function (card) {
        card.addEventListener('click', function () {
            var flipped = card.classList.toggle('is-flipped');
            card.setAttribute('aria-pressed', flipped ? 'true' : 'false');
        });
    });

    /* Hero beranda: kartu "masuk" ke dalam hero saat digulir (nilai --p 0..1, dihaluskan). */
    var hero = document.querySelector('[data-hero-scroll]');
    if (hero && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        var target = 0, current = 0, frame = 0;
        var tick = function () {
            current += (target - current) * 0.18;
            if (Math.abs(target - current) < 0.001) current = target;
            hero.style.setProperty('--p', current.toFixed(4));
            frame = current === target ? 0 : requestAnimationFrame(tick);
        };
        var onScroll = function () {
            target = Math.min(1, Math.max(0, window.scrollY / hero.offsetHeight));
            if (!frame) frame = requestAnimationFrame(tick);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* Cari gereja (beranda, "Gereja Terdekat"): tombol Cari -> kolom ketik, hasil dari /gereja/cari tampil di dropdown.
       Teks pesan diambil dari data-msg-* (sudah diterjemahkan di Blade). */
    document.querySelectorAll('[data-church-search]').forEach(function (box) {
        var openBtn = box.querySelector('[data-cs-open]');
        var panel = box.querySelector('[data-cs-panel]');
        var input = box.querySelector('[data-cs-input]');
        var closeBtn = box.querySelector('[data-cs-close]');
        var statusEl = box.querySelector('[data-cs-status]');
        var chips = box.querySelector('[data-cs-chips]');
        var list = box.querySelector('[data-cs-list]');
        var url = box.getAttribute('data-url');
        var timer = null, controller = null, lastQuery = '', active = -1;

        function msg(name, vars) {
            var text = box.getAttribute('data-msg-' + name) || '';
            Object.keys(vars || {}).forEach(function (k) { text = text.split(':' + k).join(vars[k]); });
            return text;
        }
        function esc(text) {
            return String(text == null ? '' : text).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }
        function mark(text, q) {
            var safe = esc(text);
            if (!q) return safe;
            var pattern = esc(q).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            return safe.replace(new RegExp('(' + pattern + ')', 'ig'), '<mark>$1</mark>');
        }
        var icon = {
            pin: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>',
            clock: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
            map: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/></svg>',
            phone: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>'
        };
        var linkNames = { instagram: 'Instagram', youtube: 'YouTube', facebook: 'Facebook', website: 'Website' };

        function setOpen(open) {
            panel.hidden = !open;
            openBtn.hidden = open;
            openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                input.focus();
                if (!input.value) showHint();
            } else {
                if (controller) controller.abort();
                openBtn.focus();
            }
        }
        function showHint() {
            statusEl.textContent = msg('hint');
            chips.hidden = false;
            list.innerHTML = '';
            input.setAttribute('aria-expanded', 'false');
        }
        function showLoading() {
            statusEl.textContent = msg('loading');
            chips.hidden = true;
            list.innerHTML = '<li class="cs-skeleton"></li><li class="cs-skeleton"></li><li class="cs-skeleton"></li>';
        }
        function render(res, q) {
            active = -1;
            chips.hidden = true;
            if (!res.data || !res.data.length) {
                statusEl.textContent = '';
                list.innerHTML = '<li class="cs-empty"><strong>🙏</strong>' + esc(msg('empty', { q: q })) + '</li>';
                input.setAttribute('aria-expanded', 'false');
                return;
            }
            var info = msg('found', { count: res.total, q: q });
            if (res.total > res.data.length) info += ' · ' + msg('more', { shown: res.data.length, count: res.total });
            statusEl.textContent = info;

            list.innerHTML = res.data.map(function (g, i) {
                var place = [g.kota, g.provinsi, g.negara].filter(Boolean).join(', ');
                var times = (g.jadwal || []).map(function (j) {
                    return '<span class="cs-time" title="' + esc(j.nama) + '">' + icon.clock + esc(j.jam || j.nama) + '</span>';
                }).join('') || '<span class="cs-time cs-time--muted">' + esc(msg('noschedule')) + '</span>';
                var links = '';
                var t = g.tautan || {};
                if (t.maps) links += '<a class="cs-link" href="' + esc(t.maps) + '" target="_blank" rel="noopener">' + icon.map + 'Maps</a>';
                if (g.telpon) links += '<a class="cs-link cs-link--ghost" href="tel:' + esc(g.telpon.replace(/[^+\d]/g, '')) + '">' + icon.phone + esc(msg('call')) + '</a>';
                Object.keys(linkNames).forEach(function (k) {
                    if (t[k]) links += '<a class="cs-link cs-link--ghost" href="' + esc(t[k]) + '" target="_blank" rel="noopener">' + linkNames[k] + '</a>';
                });
                return '<li role="option" id="cs-opt-' + i + '" aria-selected="false"><article class="cs-item">' +
                    '<div class="cs-item__head"><span class="cs-item__pin">' + icon.pin + '</span><div>' +
                    '<h4>' + mark(g.nama, q) + '</h4>' +
                    (place ? '<p class="cs-item__place">' + mark(place, q) + '</p>' : '') +
                    '</div></div>' +
                    (g.alamat ? '<p class="cs-item__addr">' + mark(g.alamat, q) + '</p>' : '') +
                    '<div class="cs-item__times">' + times + '</div>' +
                    (links ? '<div class="cs-item__links">' + links + '</div>' : '') +
                    '</article></li>';
            }).join('');
            input.setAttribute('aria-expanded', 'true');
        }
        function search(q) {
            if (controller) controller.abort();
            if (q.length < 2) { lastQuery = ''; showHint(); return; }
            if (q === lastQuery) return;
            lastQuery = q;
            showLoading();
            controller = 'AbortController' in window ? new AbortController() : null;
            fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, signal: controller ? controller.signal : undefined })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(function (res) { if (q === lastQuery) render(res, q); })
                .catch(function (e) {
                    if (e.name === 'AbortError') return;
                    lastQuery = '';
                    statusEl.textContent = '';
                    list.innerHTML = '<li class="cs-empty"><strong>😔</strong>' + esc(msg('error')) + '</li>';
                });
        }
        function move(step) {
            var items = list.querySelectorAll('[role="option"]');
            if (!items.length) return;
            if (items[active]) { items[active].firstChild.classList.remove('is-active'); items[active].setAttribute('aria-selected', 'false'); }
            active = (active + step + items.length) % items.length;
            items[active].firstChild.classList.add('is-active');
            items[active].setAttribute('aria-selected', 'true');
            input.setAttribute('aria-activedescendant', items[active].id);
            items[active].scrollIntoView({ block: 'nearest' });
        }

        openBtn.addEventListener('click', function () { setOpen(true); });
        closeBtn.addEventListener('click', function () { input.value = ''; lastQuery = ''; setOpen(false); });
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            timer = setTimeout(function () { search(q); }, 300);
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
            else if (e.key === 'Enter') {
                e.preventDefault();
                var item = list.querySelectorAll('[role="option"]')[active];
                var maps = item && item.querySelector('.cs-link');
                if (maps) window.open(maps.href, '_blank', 'noopener');
                else search(input.value.trim());
            } else if (e.key === 'Escape') { input.value = ''; lastQuery = ''; setOpen(false); }
        });
        chips.addEventListener('click', function (e) {
            var b = e.target.closest('[data-cs-suggest]');
            if (!b) return;
            input.value = b.textContent.trim();
            input.focus();
            search(input.value);
        });
        document.addEventListener('click', function (e) {
            if (!panel.hidden && !box.contains(e.target) && !input.value) setOpen(false);
        });
    });

    /* Etalase pelayanan (halaman Pelayanan): berganti pelayanan saat digulir, atau lewat gambar kecil / tombol "berikutnya". */
    document.querySelectorAll('[data-showcase]').forEach(function (box) {
        var tabs = box.querySelectorAll('[data-showcase-tab]');
        var slides = box.querySelectorAll('[data-showcase-slide]');
        var current = 0;
        function show(i) {
            current = (i + slides.length) % slides.length;
            slides.forEach(function (s, n) { s.hidden = n !== current; s.classList.toggle('is-active', n === current); });
            tabs.forEach(function (t, n) { t.classList.toggle('is-active', n === current); t.setAttribute('aria-selected', n === current ? 'true' : 'false'); });
        }
        // Mode gulir: etalase menempel, pelayanan berganti sesuai posisi gulir di dalam bagian ini.
        var scroller = box.closest('[data-showcase-scroll]');
        function scrollMode() { return scroller && !scroller.classList.contains('is-static'); }
        function checkFit() {
            if (scroller) scroller.classList.toggle('is-static', box.offsetHeight + 110 > window.innerHeight);
        }
        function fromScroll() {
            if (!scrollMode()) return;
            var r = scroller.getBoundingClientRect();
            var distance = scroller.offsetHeight - window.innerHeight;
            var p = distance > 0 ? Math.min(.999, Math.max(0, -r.top / distance)) : 0;
            var i = Math.floor(p * slides.length);
            if (i !== current) show(i);
        }
        function go(i) {
            i = (i + slides.length) % slides.length;
            if (!scrollMode()) { show(i); return; }
            var distance = scroller.offsetHeight - window.innerHeight;
            var top = scroller.getBoundingClientRect().top + window.pageYOffset;
            window.scrollTo({ top: top + distance * (i + .5) / slides.length, behavior: 'smooth' });
        }
        if (scroller) {
            var queued = false;
            window.addEventListener('scroll', function () {
                if (queued) return;
                queued = true;
                requestAnimationFrame(function () { queued = false; fromScroll(); });
            }, { passive: true });
            window.addEventListener('resize', function () { checkFit(); fromScroll(); });
            checkFit();
            fromScroll();
        }

        tabs.forEach(function (t, n) { t.addEventListener('click', function () { go(n); }); });
        box.querySelectorAll('[data-showcase-next]').forEach(function (b) { b.addEventListener('click', function () { go(current + 1); }); });
        box.addEventListener('keydown', function (e) {
            if (e.target.closest('[data-showcase-tab]') && (e.key === 'ArrowRight' || e.key === 'ArrowLeft')) {
                var target = (current + (e.key === 'ArrowRight' ? 1 : -1) + slides.length) % slides.length;
                go(target);
                tabs[target].focus();
            }
        });
    });

    /* Slider bertitik (Pengajaran, Artikel Terpopuler): [data-dot-slider] berisi [data-dot] & [data-dot-slide]. */
    document.querySelectorAll('[data-dot-slider]').forEach(function (box) {
        var dots = box.querySelectorAll('[data-dot]');
        var slides = box.querySelectorAll('[data-dot-slide]');
        if (slides.length < 2) return;
        var index = 0, timer = null;
        function go(i) {
            index = (i + slides.length) % slides.length;
            slides.forEach(function (s, n) { s.hidden = n !== index; s.classList.toggle('is-active', n === index); });
            dots.forEach(function (d, n) { d.classList.toggle('is-active', n === index); });
        }
        function restart() { clearInterval(timer); timer = setInterval(function () { go(index + 1); }, 7000); }
        dots.forEach(function (d, n) { d.addEventListener('click', function () { go(n); restart(); }); });
        box.addEventListener('mouseenter', function () { clearInterval(timer); });
        box.addEventListener('mouseleave', restart);
        restart();
    });

    /* Geser dengan mouse: [data-drag-scroll] bisa diseret ke kiri/kanan (dengan efek meluncur), di HP pakai geser jari bawaan. */
    document.querySelectorAll('[data-drag-scroll]').forEach(function (track) {
        var down = false, moved = false, startX = 0, startLeft = 0, lastX = 0, lastT = 0, speed = 0, glide = 0;

        track.addEventListener('pointerdown', function (e) {
            if (e.pointerType !== 'mouse' || e.button !== 0) return;
            cancelAnimationFrame(glide);
            down = true; moved = false;
            startX = lastX = e.clientX; startLeft = track.scrollLeft; lastT = performance.now(); speed = 0;
        });
        window.addEventListener('pointermove', function (e) {
            if (!down) return;
            var dx = e.clientX - startX;
            if (!moved && Math.abs(dx) > 5) { moved = true; track.classList.add('is-dragging'); }
            if (!moved) return;
            e.preventDefault();
            track.scrollLeft = startLeft - dx;
            var now = performance.now();
            speed = (e.clientX - lastX) / Math.max(1, now - lastT);
            lastX = e.clientX; lastT = now;
        });
        window.addEventListener('pointerup', function () {
            if (!down) return;
            down = false;
            if (!moved) return;
            // Meluncur sebentar sesuai kecepatan seret, lalu kembali menempel ke kartu terdekat.
            var v = speed * 16;
            (function step() {
                if (Math.abs(v) < 0.5) { track.classList.remove('is-dragging'); return; }
                track.scrollLeft -= v; v *= 0.92;
                glide = requestAnimationFrame(step);
            })();
        });
        // Klik setelah menyeret tidak membuka link.
        track.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
    });

    /* Tentang panel (Figma "Desktop - 2" + efek seamless seperti Brume): foto tertahan di layar sementara digulir,
       muncul dari hitam saat panel masuk dan memudar ke hitam saat panel keluar. Teks muncul setelah fotonya terlihat.
       Supaya mulus (tidak patah-patah mengikuti lompatan roda mouse):
       1. nilai efek (--in, --out, --vis, --txt) mengejar target pelan-pelan tiap frame (lerp), bukan langsung melompat;
       2. di desktop dengan mouse, scroll di halaman ini dibuat halus berinersia (roda meluncur lalu melambat). */
    var aboutStack = document.querySelector('[data-about-stack]');
    if (aboutStack && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        var panels = Array.prototype.slice.call(aboutStack.querySelectorAll('[data-about-panel]'));
        var clampP = function (v) { return v < 0 ? 0 : (v > 1 ? 1 : v); };
        var ease = function (t) { return t * t * (3 - 2 * t); }; // smoothstep: awal & akhir pelan
        document.documentElement.classList.add('has-about-stack');

        var nilai = panels.map(function () { return { inn: 1, out: 0, txt: 1, par: 0, siap: false }; });
        var hitungTarget = function () {
            var vh = window.innerHeight;
            return panels.map(function (p, i) {
                var r = p.getBoundingClientRect();
                // Masuk: atas panel dari bawah layar ke atas layar. Keluar: bawah panel dari bawah layar ke 35% layar.
                var inn = i === 0 ? 1 : ease(clampP((vh - r.top) / vh));
                var out = ease(clampP((vh - r.bottom) / (vh * 0.65)));
                var txt = (i === 0 ? 1 : ease(clampP((vh * 0.55 - r.top) / (vh * 0.45)))) * (1 - ease(clampP((vh * 0.9 - r.bottom) / (vh * 0.4))));
                // Parallax: posisi panel sepanjang perjalanannya di layar (-1 = baru masuk dari bawah, 1 = sudah lewat ke atas).
                var par = clampP((vh - r.top) / (r.height + vh)) * 2 - 1;
                return { inn: inn, out: out, txt: clampP(txt), par: par };
            });
        };
        var stackFrame = 0;
        var runStack = function () {
            stackFrame = 0;
            var target = hitungTarget(), masihJalan = false;
            panels.forEach(function (p, i) {
                var n = nilai[i], t = target[i];
                ['inn', 'out', 'txt', 'par'].forEach(function (k) {
                    if (!n.siap) { n[k] = t[k]; return; } // pertama kali: langsung pas
                    n[k] += (t[k] - n[k]) * 0.16;          // kejar pelan-pelan
                    if (Math.abs(t[k] - n[k]) < 0.0015) { n[k] = t[k]; } else { masihJalan = true; }
                });
                n.siap = true;
                p.style.setProperty('--in', n.inn.toFixed(4));
                p.style.setProperty('--out', n.out.toFixed(4));
                p.style.setProperty('--vis', (n.inn * (1 - n.out)).toFixed(4));
                p.style.setProperty('--txt', n.txt.toFixed(4));
                p.style.setProperty('--par', n.par.toFixed(4));
            });
            if (masihJalan) stackFrame = requestAnimationFrame(runStack);
        };
        var onStack = function () { if (!stackFrame) stackFrame = requestAnimationFrame(runStack); };
        // Isi panel lebih tinggi dari layar (HP, teks panjang) -> tertahan setelah bagian bawahnya terlihat, tidak terpotong.
        var setStickyTop = function () {
            panels.forEach(function (p) {
                var st = p.querySelector('.about-panel__sticky');
                if (st) st.style.setProperty('--sticky-top', Math.min(0, window.innerHeight - st.offsetHeight) + 'px');
            });
        };
        setStickyTop();
        runStack();
        window.addEventListener('scroll', onStack, { passive: true });
        window.addEventListener('resize', function () { setStickyTop(); onStack(); });
        window.addEventListener('load', function () { setStickyTop(); onStack(); });

        // Scroll halus berinersia (desktop + mouse). Tidak aktif di HP/tablet sentuh; keyboard & scrollbar tetap normal.
        if (window.matchMedia('(pointer: fine)').matches) {
            var akar = document.documentElement;
            var tujuan = window.scrollY, posisi = window.scrollY, meluncur = false;
            var maksScroll = function () { return akar.scrollHeight - window.innerHeight; };
            var langkah = function () {
                posisi += (tujuan - posisi) * 0.085;
                if (Math.abs(tujuan - posisi) < 0.5) posisi = tujuan;
                window.scrollTo(0, posisi);
                if (posisi !== tujuan) { requestAnimationFrame(langkah); } else { meluncur = false; akar.style.scrollBehavior = ''; }
            };
            window.addEventListener('wheel', function (e) {
                if (e.ctrlKey || e.defaultPrevented || Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
                if (document.body.classList.contains('is-locked') || (e.target.closest && e.target.closest('.site-menu, [data-native-scroll]'))) return;
                e.preventDefault();
                var d = e.deltaY * (e.deltaMode === 1 ? 16 : (e.deltaMode === 2 ? window.innerHeight : 1));
                if (!meluncur) { posisi = window.scrollY; tujuan = posisi; }
                tujuan = Math.max(0, Math.min(maksScroll(), tujuan + d));
                if (!meluncur) { meluncur = true; akar.style.scrollBehavior = 'auto'; requestAnimationFrame(langkah); }
            }, { passive: false });
            window.addEventListener('scroll', function () { if (!meluncur) { tujuan = posisi = window.scrollY; } }, { passive: true });
        }
    }

    /* Tentang: teks & foto muncul halus saat digulir, foto bergeser pelan (parallax). Tanpa library. */
    var aboutPage = document.querySelector('.about-v2');
    if (aboutPage) {
        var aboutReduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var revealEls = aboutPage.querySelectorAll('[data-about-reveal]');

        if (!aboutReduce && 'IntersectionObserver' in window) {
            document.documentElement.classList.add('has-about-reveal');
            var revealObs = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) { en.target.classList.add('is-visible'); revealObs.unobserve(en.target); }
                });
            }, { rootMargin: '0px 0px -12% 0px', threshold: 0.12 });
            revealEls.forEach(function (el) { revealObs.observe(el); });

            var parallaxEls = aboutPage.querySelectorAll('[data-about-parallax]');
            // Perpindahan section ala Brume (lihat CSS "has-about-motion").
            var aboutHero = aboutPage.querySelector('[data-about-hero]');
            var aboutRows = aboutPage.querySelector('[data-about-rows]');
            var rowEls = Array.prototype.slice.call(aboutPage.querySelectorAll('[data-about-bg]'));
            var wipeEls = aboutPage.querySelectorAll('[data-about-wipe]');
            document.documentElement.classList.add('has-about-motion');
            var hexRgb = function (h) { h = h.replace('#', ''); return [0, 2, 4].map(function (i) { return parseInt(h.substr(i, 2), 16); }); };
            var rowRgb = rowEls.map(function (r) { return hexRgb(r.dataset.aboutBg); });
            var clamp01 = function (v) { return v < 0 ? 0 : (v > 1 ? 1 : v); };
            var setHeroTop = function () {
                // Hero lebih tinggi dari layar (HP) -> tertahan saat bagian bawahnya sudah terlihat, bukan memotong isinya.
                if (aboutHero) aboutHero.style.setProperty('--hero-top', Math.min(0, window.innerHeight - aboutHero.offsetHeight) + 'px');
            };
            setHeroTop();
            var runMotion = function (vh) {
                if (aboutHero && aboutRows) {
                    var rTop = aboutRows.getBoundingClientRect().top;
                    aboutHero.style.setProperty('--p', clamp01(1 - rTop / vh).toFixed(3));
                }
                // Warna latar: campuran warna baris sebelumnya -> baris yang sedang masuk layar.
                if (aboutRows && rowEls.length) {
                    var c = rowRgb[0];
                    for (var i = 1; i < rowEls.length; i++) {
                        var t = clamp01((vh * 0.85 - rowEls[i].getBoundingClientRect().top) / (vh * 0.6));
                        if (t <= 0) break;
                        c = c.map(function (v, k) { return Math.round(v + (rowRgb[i][k] - v) * t); });
                    }
                    aboutRows.style.setProperty('--rows-bg', 'rgb(' + c.join(',') + ')');
                }
                // Foto terbuka dari bawah ke atas + mengecil pelan ke ukuran normal saat masuk layar.
                wipeEls.forEach(function (fig) {
                    var b = fig.getBoundingClientRect();
                    var e = clamp01((vh - b.top) / (vh * 0.75));
                    fig.style.setProperty('--wipe', ((1 - e) * 40).toFixed(1) + '%');
                    fig.style.setProperty('--wipe-s', ((1 - e) * 0.15).toFixed(3));
                });
            };
            var pFrame = 0;
            var runParallax = function () {
                pFrame = 0;
                var vh = window.innerHeight;
                runMotion(vh);
                parallaxEls.forEach(function (img) {
                    var box = img.parentElement.getBoundingClientRect();
                    if (box.bottom < 0 || box.top > vh) return;
                    // -1 (di bawah layar) .. 1 (di atas layar) -> geser maks ±6% tinggi kotak
                    var t = ((box.top + box.height / 2) - vh / 2) / (vh / 2 + box.height / 2);
                    img.style.transform = 'translate3d(0,' + (t * -box.height * 0.06).toFixed(1) + 'px,0)';
                });
            };
            var onAboutScroll = function () { if (!pFrame) pFrame = requestAnimationFrame(runParallax); };
            window.addEventListener('scroll', onAboutScroll, { passive: true });
            window.addEventListener('resize', function () { setHeroTop(); onAboutScroll(); });
            runParallax();
        }
    }

    /* Foto lainnya (halaman semua foto highlight): tombol "Tampilkan Lebih Banyak" menambah baris foto berikutnya. */
    document.querySelectorAll('[data-photo-wall]').forEach(function (wall) {
        var more = wall.parentElement.querySelector('[data-photo-more]');
        if (!more) return;
        var step = parseInt(wall.dataset.step, 10) || 24;
        var sisa = function () { return wall.querySelectorAll('[data-lightbox-item][hidden]'); };
        var atur = function () { var ada = sisa().length > 0; wall.classList.toggle('has-more', ada); more.hidden = !ada; };
        more.querySelector('button').addEventListener('click', function () {
            Array.prototype.slice.call(sisa(), 0, step).forEach(function (a) { a.hidden = false; a.classList.add('is-new'); });
            atur();
        });
        atur();
    });

    /* Galeri popup: klik foto di [data-lightbox] -> popup slider. Panah/tombol/geser jari untuk pindah foto,
       berputar terus (setelah foto terakhir kembali ke foto pertama). Esc atau tombol X untuk menutup. */
    document.querySelectorAll('[data-lightbox]').forEach(function (gallery) {
        var items = Array.prototype.slice.call(gallery.querySelectorAll('[data-lightbox-item]'));
        if (!items.length) return;
        var srcs = items.map(function (a) { return a.getAttribute('href'); });
        var alts = items.map(function (a) { var im = a.querySelector('img'); return im ? im.alt : ''; });
        var icon = function (d) { return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="' + d + '"/></svg>'; };

        var lb = document.createElement('div');
        lb.className = 'lb';
        lb.hidden = true;
        lb.setAttribute('role', 'dialog');
        lb.setAttribute('aria-modal', 'true');
        lb.innerHTML =
            '<div class="lb__top"><span class="lb__count" aria-live="polite"></span>' +
            '<button type="button" class="lb__btn" data-lb-x aria-label="' + (gallery.dataset.lbClose || 'Close') + '">' + icon('M6 6l12 12M18 6L6 18') + '</button></div>' +
            '<div class="lb__stage">' +
            '<button type="button" class="lb__btn lb__nav lb__nav--prev" data-lb-prev aria-label="' + (gallery.dataset.lbPrev || 'Previous') + '">' + icon('M19 12H5M11 6l-6 6 6 6') + '</button>' +
            '<div class="lb__track">' + srcs.map(function (src, i) {
                return '<div class="lb__slide"><img data-src="' + src + '" alt="' + alts[i].replace(/"/g, '&quot;') + '"></div>';
            }).join('') + '</div>' +
            '<button type="button" class="lb__btn lb__nav lb__nav--next" data-lb-next aria-label="' + (gallery.dataset.lbNext || 'Next') + '">' + icon('M5 12h14M13 6l6 6-6 6') + '</button>' +
            '</div>' +
            '<div class="lb__thumbs">' + srcs.map(function (src, i) {
                return '<button type="button" data-lb-go="' + i + '" aria-label="' + (i + 1) + ' / ' + srcs.length + '"><img src="' + src + '" alt="" loading="lazy"></button>';
            }).join('') + '</div>';
        document.body.appendChild(lb);

        var track = lb.querySelector('.lb__track');
        var count = lb.querySelector('.lb__count');
        var thumbs = Array.prototype.slice.call(lb.querySelectorAll('[data-lb-go]'));
        var slides = track.children;
        var index = 0, lastFocus = null;

        function load(i) { // muat foto ini dan tetangganya saja
            [i - 1, i, i + 1].forEach(function (k) {
                var img = slides[(k + srcs.length) % srcs.length].querySelector('img');
                if (img.dataset.src) { img.src = img.dataset.src; img.removeAttribute('data-src'); }
            });
        }
        function show(i) {
            index = (i + srcs.length) % srcs.length; // berputar
            track.style.transform = 'translateX(' + (-index * 100) + '%)';
            count.textContent = (index + 1) + ' / ' + srcs.length;
            thumbs.forEach(function (t, k) { t.classList.toggle('is-active', k === index); t.setAttribute('aria-current', k === index ? 'true' : 'false'); });
            thumbs[index].scrollIntoView({ block: 'nearest', inline: 'center' });
            load(index);
        }
        function open(i) {
            lastFocus = document.activeElement;
            lb.hidden = false;
            document.body.classList.add('is-locked');
            track.style.transition = 'none';
            show(i);
            track.offsetWidth; // langsung ke foto yang diklik tanpa animasi geser
            track.style.transition = '';
            lb.querySelector('[data-lb-x]').focus();
        }
        function close() {
            lb.hidden = true;
            document.body.classList.remove('is-locked');
            if (lastFocus) lastFocus.focus();
        }

        items.forEach(function (a, i) {
            a.addEventListener('click', function (e) {
                if (e.ctrlKey || e.metaKey || e.shiftKey) return; // tetap bisa buka di tab baru
                e.preventDefault();
                open(i);
            });
        });
        lb.querySelector('[data-lb-x]').addEventListener('click', close);
        lb.querySelector('[data-lb-prev]').addEventListener('click', function () { show(index - 1); });
        lb.querySelector('[data-lb-next]').addEventListener('click', function () { show(index + 1); });
        thumbs.forEach(function (t) { t.addEventListener('click', function () { show(+t.dataset.lbGo); }); });
        var dragged = false;
        lb.querySelector('.lb__stage').addEventListener('click', function (e) {
            if (dragged) { dragged = false; return; } // selesai menggeser, bukan klik
            if (e.target.classList.contains('lb__slide')) close(); // klik area kosong di samping foto = tutup
        });
        document.addEventListener('keydown', function (e) {
            if (lb.hidden) return;
            if (e.key === 'Escape') close();
            else if (e.key === 'ArrowLeft') show(index - 1);
            else if (e.key === 'ArrowRight') show(index + 1);
            else if (e.key === 'Tab') { // fokus tetap di dalam popup
                var f = lb.querySelectorAll('button');
                if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
                else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
            }
        });

        // Geser dengan jari / mouse
        var startX = null, dx = 0;
        var stage = lb.querySelector('.lb__stage');
        stage.addEventListener('pointerdown', function (e) {
            if (e.target.closest('button')) return;
            startX = e.clientX; dx = 0; track.classList.add('is-dragging');
        });
        window.addEventListener('pointermove', function (e) {
            if (startX === null) return;
            dx = e.clientX - startX;
            track.style.transform = 'translateX(calc(' + (-index * 100) + '% + ' + dx + 'px))';
        });
        window.addEventListener('pointerup', function () {
            if (startX === null) return;
            startX = null; track.classList.remove('is-dragging');
            dragged = Math.abs(dx) > 5;
            if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1)); else show(index);
        });
    });

    /* Teks lengkap Tentang: tombol di blok membuka/menutup isi lengkap di tempat (ringkasan disembunyikan saat terbuka). */
    document.querySelectorAll('[data-about-expand]').forEach(function (box) {
        var btn = box.querySelector('[data-about-toggle]');
        var full = box.querySelector('[data-about-full]');
        var short = box.querySelector('[data-about-short]');
        if (!btn || !full) return;
        var labelOpen = btn.textContent.trim();
        var labelClose = btn.dataset.labelClose || 'Close';
        btn.addEventListener('click', function () {
            var open = btn.getAttribute('aria-expanded') !== 'true';
            full.hidden = !open;
            if (short) short.hidden = open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            btn.textContent = open ? labelClose : labelOpen;
            if (!open) box.closest('section').scrollIntoView({ block: 'start', behavior: 'smooth' });
        });
    });

    /* Video highlight: sembunyikan kontrol bawaan sampai tombol putar diklik (gambar hitam-putih + tombol di tengah). */
    document.querySelectorAll('[data-highlight-player]').forEach(function (player) {
        var video = player.querySelector('video'), btn = player.querySelector('[data-highlight-play]');
        if (!video || !btn) return;
        video.controls = false;
        btn.hidden = false;
        function mulai() {
            player.classList.add('is-playing');
            video.controls = true;
            var p = video.play(); if (p && p.catch) p.catch(function () {});
            video.focus();
        }
        btn.addEventListener('click', mulai);
        video.addEventListener('click', function () { if (!player.classList.contains('is-playing')) mulai(); });
        video.addEventListener('play', function () { player.classList.add('is-playing'); video.controls = true; });
    });

    /* Pelayanan detail & kartu DNA: teks panjang digulir di dalam kotaknya; bawahnya memudar selama masih ada lanjutan. */
    document.querySelectorAll('[data-ministry-scroll], [data-dna-scroll]').forEach(function (box) {
        var cek = function () { box.classList.toggle('is-more', box.scrollHeight - box.clientHeight - box.scrollTop > 8); };
        box.addEventListener('scroll', cek, { passive: true });
        window.addEventListener('resize', cek);
        window.addEventListener('load', cek);
        cek();
    });

    /* Salin nomor rekening (Memberi / Give): [data-copy="angka"], label "Tersalin"/"Copied" muncul sebentar. */
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        var ok = btn.querySelector('.give-copy__ok'), timer;
        btn.addEventListener('click', function () {
            var teks = btn.dataset.copy;
            var berhasil = function () {
                if (ok) ok.textContent = btn.dataset.copied || 'Copied';
                btn.classList.add('is-copied');
                clearTimeout(timer);
                timer = setTimeout(function () { btn.classList.remove('is-copied'); }, 1800);
            };
            var cadangan = function () {
                var t = document.createElement('textarea');
                t.value = teks; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0';
                document.body.appendChild(t); t.select();
                try { document.execCommand('copy'); berhasil(); } catch (e) {}
                document.body.removeChild(t);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(teks).then(berhasil, cadangan);
            } else {
                cadangan();
            }
        });
    });

    /* Popup video: tombol [data-video-popup data-type="file|youtube|vimeo" data-src="..."] (mis. "Tonton Selengkapnya" di Tentang detail).
       Tutup lewat tombol X, klik di luar video, atau Esc; video berhenti saat ditutup. */
    document.querySelectorAll('[data-video-popup]').forEach(function (btn) {
        var pop, frame, close;
        /* Hentikan unduhan video lama: tanpa ini koneksinya tetap jalan di belakang,
           dan setelah beberapa kali buka-tutup video baru macet berputar terus. */
        function lepas() {
            var lama = frame && frame.querySelector('video');
            if (lama) { lama.pause(); lama.removeAttribute('src'); lama.load(); }
            if (frame) frame.innerHTML = '';
        }
        function tutup() {
            if (!pop || pop.hidden) return;
            pop.hidden = true;
            lepas();
            document.documentElement.classList.remove('vpop-open');
            btn.focus();
        }
        btn.addEventListener('click', function () {
            var src = btn.dataset.src, el;
            if (!src) return;
            if (!pop) {
                pop = document.createElement('div');
                pop.className = 'vpop';
                pop.hidden = true;
                pop.setAttribute('role', 'dialog');
                pop.setAttribute('aria-modal', 'true');
                pop.setAttribute('aria-label', btn.dataset.title || 'Video');
                pop.innerHTML = '<button type="button" class="lb__btn vpop__close" aria-label="' + (btn.dataset.close || 'Close') + '">' +
                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>' +
                    '<div class="vpop__frame"></div>';
                document.body.appendChild(pop);
                frame = pop.querySelector('.vpop__frame');
                close = pop.querySelector('.vpop__close');
                close.addEventListener('click', tutup);
                pop.addEventListener('click', function (e) { if (e.target === pop) tutup(); });
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });
            }
            if (btn.dataset.type === 'file') {
                el = document.createElement('video');
                el.src = src; el.controls = true; el.playsInline = true; el.preload = 'metadata'; /* sama dengan halaman detail highlight: tidak menimbun unduhan, langsung diputar lewat play() */
                if (btn.dataset.poster) el.poster = btn.dataset.poster; /* gambar sampul, bukan layar hitam saat memuat */
                /* Koneksi putus di tengah (file besar / jaringan lemah): sambung lagi dari detik terakhir, maks 5x. */
                (function (v) {
                    var coba = 0;
                    v.addEventListener('error', function () {
                        if (coba++ >= 5 || !v.isConnected) return;
                        var t = v.currentTime;
                        setTimeout(function () {
                            if (!v.isConnected) return;
                            v.src = src; v.load();
                            v.addEventListener('loadedmetadata', function () { v.currentTime = t; var q = v.play(); if (q && q.catch) q.catch(function () {}); }, { once: true });
                        }, 1000);
                    });
                })(el);
            } else {
                el = document.createElement('iframe');
                el.src = src; el.title = btn.dataset.title || 'Video';
                el.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
                el.allowFullscreen = true;
            }
            lepas();
            frame.appendChild(el);
            pop.hidden = false;
            document.documentElement.classList.add('vpop-open');
            if (el.play) {
                /* Kalau browser menolak putar otomatis bersuara, putar tanpa suara (tombol suara tetap bisa dinyalakan). */
                var p = el.play();
                if (p && p.catch) p.catch(function () { el.muted = true; var q = el.play(); if (q && q.catch) q.catch(function () {}); });
            }
            close.focus();
        });
    });

    /* Pelayanan detail: putar video di dalam kotak, tombol bagikan, dan daftar pelayanan lain (panah di samping judul). */
    document.querySelectorAll('[data-ministry-player]').forEach(function (player) {
        var play = player.querySelector('[data-ministry-play]');
        if (play) {
            play.addEventListener('click', function () {
                var type = player.dataset.type, src = player.dataset.src, el;
                if (!src) return;
                if (type === 'file') {
                    el = document.createElement('video');
                    el.src = src; el.controls = true; el.autoplay = true; el.playsInline = true;
                    var poster = player.querySelector('img'); if (poster) el.poster = poster.src;
                } else {
                    el = document.createElement('iframe');
                    el.src = src; el.title = play.getAttribute('aria-label') || 'Video';
                    el.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
                    el.allowFullscreen = true;
                }
                player.insertBefore(el, player.firstChild);
                player.classList.add('is-playing');
                if (el.play) { var p = el.play(); if (p && p.catch) p.catch(function () {}); }
                el.focus && el.focus();
            });
        }
        var share = player.querySelector('[data-ministry-share]');
        if (share) {
            share.addEventListener('click', function () {
                var data = { title: share.dataset.title || document.title, url: location.href };
                if (navigator.share) { navigator.share(data).catch(function () {}); return; }
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(data.url).then(function () {
                        var old = share.title; share.title = share.dataset.copied || 'Copied';
                        share.classList.add('is-copied');
                        setTimeout(function () { share.title = old; share.classList.remove('is-copied'); }, 1800);
                    });
                }
            });
        }
    });
    document.querySelectorAll('[data-ministry-switch]').forEach(function (box) {
        var btn = box.querySelector('button'), list = box.querySelector('ul');
        function set(open) { list.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
        btn.addEventListener('click', function (e) { e.stopPropagation(); set(list.hidden); });
        document.addEventListener('click', function (e) { if (!box.contains(e.target)) set(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !list.hidden) { set(false); btn.focus(); } });
    });

    /* Tombol "Bagikan" (detail artikel): menu bagikan bawaan HP; di komputer menyalin link. */
    document.querySelectorAll('[data-share-native]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var data = { title: btn.dataset.title || document.title, text: btn.dataset.text || '', url: btn.dataset.url || location.href };
            if (navigator.share) { navigator.share(data).catch(function () {}); return; }
            if (!navigator.clipboard) { window.prompt('', data.url); return; }
            navigator.clipboard.writeText(data.url).then(function () {
                var label = btn.querySelector('span'), old = label ? label.textContent : '';
                if (label) label.textContent = btn.dataset.copied || 'Copied';
                btn.classList.add('is-copied');
                setTimeout(function () { if (label) label.textContent = old; btn.classList.remove('is-copied'); }, 1800);
            });
        });
    });

    /* Video latar: berhenti kalau pengguna memilih "kurangi gerakan". */
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('video[autoplay]').forEach(function (v) { v.pause(); });
    }
})();
