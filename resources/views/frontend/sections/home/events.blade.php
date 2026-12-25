{{-- Highlights (slider kartu). Data dari tabel `highlights` (status 1, terbaru dulu), dikirim oleh Frontend\HighlightController@home. --}}
@php $highlights = $highlights ?? collect(); @endphp

@if ($highlights->isNotEmpty())
{{-- Judul di atas kotak biru (Figma "Homepage" desktop). Di HP judul tampil di dalam kotak (lihat .home-events__title). --}}
<div class="home-events-head">
    <h2>{{ __('APA YANG TERJADI DI GATSU?') }}</h2>
</div>

<section class="home-events" data-scroller aria-label="{{ __('Highlights') }}">
    {{-- Judul ini hanya tampil di HP (sesuai frame mobile Figma); di layar lebih besar judul ada di atas kotak. --}}
    <h2 class="home-events__title">{{ __('APA YANG TERJADI DI GATSU?') }}</h2>

    <div class="home-events__track" data-scroll-track>
        @foreach ($highlights as $highlight)
            {{-- Langsung ke galeri foto. Halaman detail tetap ada; untuk kembali: route('highlights.show', $highlight) --}}
            <a href="{{ route('highlights.photos', $highlight) }}" class="event-card">
                <img src="{{ $highlight->image_url ?? asset('images/home/event-1.jpg') }}" alt="{{ $highlight->tr('title') }}" loading="lazy">
                <h3>{{ $highlight->tr('title') }}</h3>
            </a>
        @endforeach
    </div>

    <div class="home-events__nav">
        <button type="button" class="round-btn" data-scroll-prev aria-label="{{ __('Sebelumnya') }}">
            <svg viewBox="0 0 36 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M34 12H3M11 4l-8 8 8 8"/></svg>
        </button>
        <a href="{{ route('events') }}" class="btn-pill home-events__all">{{ __('Lihat Semua Kegiatan') }}</a>
        <button type="button" class="round-btn" data-scroll-next aria-label="{{ __('Berikutnya') }}">
            <svg viewBox="0 0 36 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12h31M25 4l8 8-8 8"/></svg>
        </button>
    </div>
</section>
@endif
