{{-- Satu baris keterangan rekening di kartu Memberi/Give. Baris yang berisi nomor (min. 8 angka, mis. nomor rekening)
     mendapat tombol salin; yang disalin hanya angkanya. Teks tombol ikut bahasa ($kode: 'id' / 'en'). --}}
@php
    $en = ($kode ?? app()->getLocale()) === 'en';
    $nomor = preg_match('/\d[\d\s.\-]{6,}\d/u', $baris, $m) ? preg_replace('/\D/', '', $m[0]) : null;
@endphp
@if ($nomor && strlen($nomor) >= 8)
    <span class="give-line">{{ $baris }}<button type="button" class="give-copy" data-copy="{{ $nomor }}"
        data-copied="{{ $en ? 'Copied' : 'Tersalin' }}" title="{{ $en ? 'Copy account number' : 'Salin nomor rekening' }}"
        aria-label="{{ $en ? 'Copy account number' : 'Salin nomor rekening' }} {{ $nomor }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg><span class="give-copy__ok" aria-hidden="true"></span></button></span>
@else
    <span>{{ $baris }}</span>
@endif
