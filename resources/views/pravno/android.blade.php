@extends('layouts.pravno')
@section('naslov', 'AgroLog za Android')
@section('opis', 'Preuzmite AgroLog aplikaciju za Android s Google Playa. Ažuriranja stižu automatski.')
@section('noindex', '1')

{{-- stranica za push obavijesti (push smije voditi samo na agro-log.app), gumb odavde otvara Google Play; od 01.01.2027. produkcija, bez koraka za testere --}}
@section('sadrzaj')
    @php $g = 'flex items-center justify-center gap-2 w-full sm:w-auto rounded-xl px-5 py-3 text-base font-semibold'; @endphp

    <p>AgroLog aplikacija za Android sada je na Google Playu. Ažuriranja s Playa stižu automatski, a vaši podaci ostaju spremljeni: nakon instalacije samo se ponovno prijavite.</p>

    <section class="space-y-4">
        <div class="rounded-xl border border-gray-200 p-4">
            <p class="font-semibold text-gray-800">Preuzmite s Google Playa</p>
            <p class="text-sm text-gray-600 mt-1">Besplatno, bez pretplate. Prijavite se istim računom (e-mail ili Google) kao na webu i svi su vaši podaci tu.</p>
            <a href="https://play.google.com/store/apps/details?id=app.agro_log.mobile" target="_blank" rel="noopener" class="{{ $g }} mt-3 bg-green-700 text-white hover:bg-green-800">Preuzmi aplikaciju</a>
        </div>
        <div class="rounded-xl border border-gray-200 p-4">
            <p class="font-semibold text-gray-800">Imate AgroLog instaliran s web stranice?</p>
            <p class="text-sm text-gray-600 mt-1">Stara verzija s weba ne ažurira se s Playa. Uklonite je s mobitela (dugi pritisak na ikonu → Deinstaliraj), pa instalirajte AgroLog s Google Playa. Podaci ostaju spremljeni na vašem računu.</p>
        </div>
    </section>

    <p class="text-sm text-gray-600">Pomoć: <a href="mailto:info@agro-log.app" class="text-green-700 hover:underline">info@agro-log.app</a></p>
@endsection
