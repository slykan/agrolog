@extends('layouts.pravno')
@section('naslov', 'AgroLog za Android')
@section('opis', 'Preuzmite AgroLog aplikaciju za Android s Google Playa. Ažuriranja stižu automatski.')
@section('noindex', '1')

{{-- stranica za push obavijest testerima (18.12.2026): push smije voditi samo na agro-log.app, gumbi odavde otvaraju Google Play --}}
@section('sadrzaj')
    @php $g = 'flex items-center justify-center gap-2 w-full sm:w-auto rounded-xl px-5 py-3 text-base font-semibold'; @endphp

    <p>AgroLog aplikacija za Android sada je na Google Playu. Ažuriranja s Playa stižu automatski, a vaši podaci ostaju spremljeni: nakon instalacije samo se ponovno prijavite.</p>

    <section class="space-y-4">
        <div class="rounded-xl border border-gray-200 p-4">
            <p class="font-semibold text-gray-800">1. Postanite tester</p>
            <p class="text-sm text-gray-600 mt-1">Prijavljeni Google računom s kojim koristite AgroLog kliknite <strong>Postani tester</strong>.</p>
            <a href="https://play.google.com/apps/testing/app.agro_log.mobile" target="_blank" rel="noopener" class="{{ $g }} mt-3 border border-green-700 text-green-800 hover:bg-green-50">Postani tester</a>
        </div>
        <div class="rounded-xl border border-gray-200 p-4">
            <p class="font-semibold text-gray-800">2. Uklonite postojeću aplikaciju</p>
            <p class="text-sm text-gray-600 mt-1">Ako ste AgroLog instalirali s web stranice, uklonite ga s mobitela (dugi pritisak na ikonu → Deinstaliraj).</p>
        </div>
        <div class="rounded-xl border border-gray-200 p-4">
            <p class="font-semibold text-gray-800">3. Preuzmite s Google Playa</p>
            <a href="https://play.google.com/store/apps/details?id=app.agro_log.mobile" target="_blank" rel="noopener" class="{{ $g }} mt-3 bg-green-700 text-white hover:bg-green-800">Preuzmi aplikaciju</a>
        </div>
    </section>

    <p class="text-sm text-gray-600">Ako aplikacija na Playu javlja da nije dostupna, prvo napravite korak 1 i pričekajte nekoliko minuta. Pomoć: <a href="mailto:info@agro-log.app" class="text-green-700 hover:underline">info@agro-log.app</a></p>
@endsection
