{{-- Panggilan Kami (Figma "Homepage"). Teks & tombol diatur di admin GBI Gatsu → Panggilan Kami (App\Support\Situs::panggilan()). --}}
@php $panggilan = \App\Support\Situs::panggilan(); @endphp
<section class="home-calling">
    <h2>{{ $panggilan['judul'] }}</h2>
    <p class="home-calling__lead">{{ $panggilan['pembuka'] }}</p>
    <p class="home-calling__text">{!! nl2br(e($panggilan['isi'])) !!}</p>
    <a href="{{ $panggilan['url'] }}" class="btn-pill btn-sm" @if (preg_match('#^https?://#i', $panggilan['url']) && ! str_starts_with($panggilan['url'], url('/'))) target="_blank" rel="noopener" @endif>{{ $panggilan['tombol'] }}</a>
</section>
