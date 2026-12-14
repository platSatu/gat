@extends('layouts.frontend')

@section('title', 'Give')
@section('body_class', 'page-giving page-fit')

@section('content')
    {{-- Figma "Giving 2" (English). --}}
    {{-- Pas satu layar termasuk footer (body.page-fit), ukuran proporsional (.fit-page). --}}
    <section class="fit-page contact-page giving-page">
        <div class="contact-grid">
            <div>
                <h1>GIVE</h1>
                <p class="verse">Each of you <strong>should give what you have decided in your heart to give</strong>, not reluctantly or under compulsion, for God loves a cheerful giver.<br>2 Corinthians 9:7 NIV</p>
                <p class="verse">Thank you for giving cheerfully unto the Lord!</p>
            </div>

            <div class="card-cream give-card give-card--detail">
                <span class="bank-pill">BCA</span>
                <span>Beneficiary Name GBI JL GATOT SUBROTO</span>
                <span>Beneficiary Account Number 6350070778</span>
                <span>Beneficiary Bank PT Bank Central Asia Tbk (BCA)</span>
                <span>SWIFT/BIC Code CENAIDJA</span>
                <span>Bank Country Indonesia</span>
                <span>Branch BCA KCP Menara Ancol</span>
                <span>Branch Address Jl. Pasir Putih Raya, North Jakarta 14430</span>
                <span>Purpose of Transfer Church Offering / Donation</span>
                <span>Beneficiary Address Sentul City, Jl. Akses Convention Center No.1, Cipambuan, Kec. Babakan Madang, Kabupaten Bogor, Jawa Barat 16810</span>
                <span>Beneficiary Email otp@hmministry.com</span>
            </div>
        </div>
    </section>
@endsection
