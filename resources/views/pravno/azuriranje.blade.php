@extends('layouts.pravno')
@section('naslov', 'Nova verzija AgroLoga')
@section('opis', 'Na Google Playu je nova verzija AgroLog aplikacije za Android.')
@section('noindex', '1')

{{-- stranica za push "nova verzija": push smije voditi samo na agro-log.app, gumb odavde otvara Google Play --}}
@section('sadrzaj')
    @php $g = 'flex items-center justify-center gap-2 w-full sm:w-auto rounded-xl px-5 py-3 text-base font-semibold'; @endphp

    @if (\App\Support\Uredjaj::iosAplikacija())
    {{-- iPhone aplikacija: bez Androida i Google Playa (App Store pravila); nova verzija je bila samo za Android --}}
    <p>Vaša AgroLog aplikacija je ažurna. Hvala što koristite AgroLog!</p>
    <a href="{{ route('dashboard') }}" class="{{ $g }} bg-green-700 text-white hover:bg-green-800">Na početnu</a>
    @else

    <p>Na Google Playu je nova verzija AgroLoga (0.5.9). Play je obično ažurira sam, a ako ne želite čekati, kliknite gumb ispod pa <strong>Ažuriraj</strong>.</p>

    <a href="https://play.google.com/store/apps/details?id=app.agro_log.mobile" target="_blank" rel="noopener" class="{{ $g }} bg-green-700 text-white hover:bg-green-800">Ažuriraj na Google Playu</a>

    <section class="rounded-xl border border-gray-200 p-4 space-y-2">
        <p class="font-semibold text-gray-800">Što je novo</p>
        <ul class="list-disc pl-5 text-sm text-gray-700 space-y-1">
            <li><strong>Prečaci na ikoni:</strong> dugo pritisnite ikonu AgroLoga pa odaberite Na parceli sam, Novo prskanje, Nova gnojidba ili Kalendar radova. Prečac možete povući i na početni zaslon.</li>
            <li><strong>Sjeme na skladištu i sjetva</strong> koja ga sama skida, uz trošak sjemena po kulturi.</li>
            <li><strong>Rad i strojevi po hektaru</strong> u prskanju i gnojidbi.</li>
            <li><strong>Recenzije:</strong> ocijenite AgroLog od 1 do 5 biljaka.</li>
        </ul>
    </section>

    <p class="text-sm text-gray-600">Ako Play ne nudi ažuriranje, pričekajte sat-dva pa pokušajte ponovno. Pomoć: <a href="mailto:info@agro-log.app" class="text-green-700 hover:underline">info@agro-log.app</a></p>
    @endif
@endsection
