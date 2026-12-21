@extends('layouts.frontend')

@php($kontak = \App\Support\Situs::kontak())

@section('title', __('Kontak'))
@section('body_class', 'page-fit')

@section('content')
    {{-- Figma "Contact". Isi diatur di admin GBI Gatsu → Kontak (Situs::kontak()); baris yang dikosongkan admin tidak tampil. --}}

    {{-- Pas satu layar termasuk footer (body.page-fit), ukuran proporsional (.fit-page). --}}
    <section class="fit-page contact-page">
        <div class="contact-grid">
            <div>
                <h1>{{ $kontak['judul'] }}</h1>
                <p>{{ $kontak['intro'] }}</p>
            </div>

            <div class="card-cream contact-card">
                @if ($kontak['telepon'])
                    <a href="{{ $kontak['telepon']['url'] }}">@include('frontend.partials.icon', ['name' => 'phone']) <span>{{ $kontak['telepon']['teks'] }}</span></a>
                @endif
                @if ($kontak['whatsapp'])
                    <a href="{{ $kontak['whatsapp']['url'] }}" target="_blank" rel="noopener">@include('frontend.partials.icon', ['name' => 'whatsapp']) <span>{{ $kontak['whatsapp']['teks'] }}</span></a>
                @endif
                @if ($kontak['email'])
                    <a href="{{ $kontak['email']['url'] }}">@include('frontend.partials.icon', ['name' => 'mail']) <span>{{ $kontak['email']['teks'] }}</span></a>
                @endif
                @if ($kontak['alamat'])
                    <a href="{{ $kontak['alamat']['url'] }}" target="_blank" rel="noopener">@include('frontend.partials.icon', ['name' => 'pin']) <span>{{ $kontak['alamat']['teks'] }}</span></a>
                @endif
                <a href="{{ route('giving') }}">@include('frontend.partials.icon', ['name' => 'give']) <span>{{ $kontak['memberi'] }}</span></a>
            </div>
        </div>
    </section>
@endsection
