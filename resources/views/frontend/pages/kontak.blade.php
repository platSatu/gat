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
                {{-- Tiap baris: hanya teks utamanya (nomor, email, alamat, "klik disini") yang bisa diklik. --}}
                @if ($kontak['telepon'])
                    <div class="contact-card__row">@include('frontend.partials.icon', ['name' => 'phone']) <span><a href="{{ $kontak['telepon']['url'] }}" class="contact-card__value">{{ $kontak['telepon']['nomor'] }}</a>@if ($kontak['telepon']['jam'] !== '')<span class="contact-card__note">{{ $kontak['telepon']['jam'] }}</span>@endif</span></div>
                @endif
                @if ($kontak['whatsapp'])
                    <div class="contact-card__row">@include('frontend.partials.icon', ['name' => 'whatsapp']) <span><a href="{{ $kontak['whatsapp']['url'] }}" target="_blank" rel="noopener" class="contact-card__value">{{ $kontak['whatsapp']['teks'] }}</a></span></div>
                @endif
                @if ($kontak['email'])
                    <div class="contact-card__row">@include('frontend.partials.icon', ['name' => 'mail']) <span><a href="{{ $kontak['email']['url'] }}" class="contact-card__value">{{ $kontak['email']['teks'] }}</a></span></div>
                @endif
                @if ($kontak['alamat'])
                    <div class="contact-card__row">@include('frontend.partials.icon', ['name' => 'pin']) <span><a href="{{ $kontak['alamat']['url'] }}" target="_blank" rel="noopener" class="contact-card__value">{{ $kontak['alamat']['teks'] }}</a></span></div>
                @endif
                @if ($bagian = $kontak['memberi_bagian'])
                    {{-- Hanya teks link (mis. "klik disini") yang bisa diklik; diatur di admin Kontak dengan [kurung siku]. --}}
                    <div class="contact-card__row">@include('frontend.partials.icon', ['name' => 'give']) <span>{{ $bagian[0] }}<a href="{{ route('giving') }}" class="contact-card__link">{{ $bagian[1] }}</a>{{ $bagian[2] }}</span></div>
                @else
                    <div class="contact-card__row">@include('frontend.partials.icon', ['name' => 'give']) <span><a href="{{ route('giving') }}" class="contact-card__value">{{ $kontak['memberi'] }}</a></span></div>
                @endif
            </div>
        </div>
    </section>
@endsection
