@extends('layouts.frontend')

@php $memberi = \App\Support\Situs::memberi(); @endphp

@section('title', $memberi['judul'])
@section('body_class', 'page-giving page-fit')

@section('content')
    {{-- Figma "Giving": halaman Memberi, ikut bahasa pengunjung (versi Inggris lengkap: /give).
         Judul, ayat, kalimat penutup, keterangan rekening, logo & nama bank diatur di admin GBI Gatsu → Memberi (Situs::memberi()).
         Pas satu layar termasuk footer (body.page-fit), ukuran proporsional (.fit-page). --}}
    <section class="fit-page contact-page giving-page">
        <div class="contact-grid">
            <div>
                <h1>{{ $memberi['judul'] }}</h1>
                <p class="verse">{!! nl2br(e($memberi['ayat'])) !!}</p>
                @if (filled($memberi['penutup']))<p class="verse">{!! nl2br(e($memberi['penutup'])) !!}</p>@endif
            </div>

            @php $rekeningPanjang = count($memberi['rekening']) > 4; @endphp
            <div @class(['card-cream', 'give-card', 'give-card--detail' => $rekeningPanjang])>
                @if ($memberi['logo'])
                    <img class="give-logo" src="{{ $memberi['logo'] }}" alt="{{ $memberi['bank'] }}">
                @elseif ($rekeningPanjang)
                    <span class="bank-pill">{{ $memberi['bank'] }}</span>
                @else
                    <span class="bank-name">{{ $memberi['bank'] }}</span>
                @endif
                @foreach ($memberi['rekening'] as $baris)
                    @include('frontend.partials.rekening-baris', ['baris' => $baris, 'kode' => app()->getLocale()])
                @endforeach
            </div>
        </div>
    </section>
@endsection
