@extends('layouts.pravno')
@section('naslov', 'Izvori podataka i napomena')
@section('opis', 'Odakle AgroLog preuzima službene podatke (ARKOD, FIS, AGRONET, Narodne novine) i napomena da AgroLog nije državna aplikacija.')

@section('sadrzaj')
    @php
        $n = 'text-xl font-semibold text-gray-800 mb-3';
        $lista = 'list-disc pl-6 space-y-3';
        $a = 'text-green-700 hover:underline break-words';
    @endphp

    <section class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-amber-900">
        <h2 class="text-lg font-semibold mb-2">⚠️ AgroLog nije državna aplikacija</h2>
        <p>AgroLog je privatna, neovisna aplikacija. <strong>Ne predstavlja Ministarstvo poljoprivrede, šumarstva i ribarstva, Agenciju za plaćanja u poljoprivredi, ribarstvu i ruralnom razvoju (APPRRR) niti bilo koje drugo tijelo državne uprave</strong>, i s njima nije povezana. Preko AgroLoga ne predajete nikakve zahtjeve državi. Jedinstveni zahtjev, prijave i evidencije koje ste dužni predati predajete sami, u službenim sustavima.</p>
        <p class="mt-3">Podaci iz službenih izvora u AgroLogu služe samo za lakše vođenje vlastite evidencije. Izračuni (potpore, plavi dizel, gnojidba, karenca) su okvirni. Prije odluke uvijek provjerite podatke u službenom izvoru ispod.</p>
    </section>

    <section>
        <h2 class="{{ $n }}">Službeni izvori koje koristimo</h2>
        <ul class="{{ $lista }}">
            <li><strong>ARKOD parcele, površine i vrste uporabe</strong>: javni ARKOD preglednik APPRRR-a, <a href="https://preglednik.arkod.hr/" class="{{ $a }}" target="_blank" rel="noopener">preglednik.arkod.hr</a>, i <a href="https://www.apprrr.hr/arkod/" class="{{ $a }}" target="_blank" rel="noopener">apprrr.hr/arkod</a>.</li>
            <li><strong>Sredstva za zaštitu bilja, registracija, doze i karence</strong>: Fitosanitarni informacijski sustav Ministarstva poljoprivrede, <a href="https://fis.mps.hr/trazilicaszb/" class="{{ $a }}" target="_blank" rel="noopener">fis.mps.hr</a>.</li>
            <li><strong>AGRONET i evidencije za potpore</strong>: <a href="https://agronet.apprrr.hr/" class="{{ $a }}" target="_blank" rel="noopener">agronet.apprrr.hr</a> i <a href="https://www.apprrr.hr/" class="{{ $a }}" target="_blank" rel="noopener">apprrr.hr</a>.</li>
            <li><strong>Iznosi potpora, eko sheme, plavi dizel i propisi</strong>: Narodne novine, <a href="https://narodne-novine.nn.hr/" class="{{ $a }}" target="_blank" rel="noopener">narodne-novine.nn.hr</a> (npr. NN 102/2026 za izravna plaćanja 2027., NN 114/2023 i NN 107/2026 za plavi dizel), te <a href="https://poljoprivreda.gov.hr/" class="{{ $a }}" target="_blank" rel="noopener">poljoprivreda.gov.hr</a>.</li>
            <li><strong>Savjeti o gnojidbi i zaštiti bilja</strong>: Savjetodavna služba Ministarstva poljoprivrede, <a href="https://savjetodavna.mps.hr/" class="{{ $a }}" target="_blank" rel="noopener">savjetodavna.mps.hr</a>, i HAPIH, <a href="https://www.hapih.hr/" class="{{ $a }}" target="_blank" rel="noopener">hapih.hr</a>.</li>
            <li><strong>Plava dizelska kartica</strong>: Fina, <a href="https://www.fina.hr/" class="{{ $a }}" target="_blank" rel="noopener">fina.hr</a>.</li>
        </ul>
    </section>

    <section>
        <h2 class="{{ $n }}">Ostali izvori</h2>
        <ul class="{{ $lista }}">
            <li><strong>Vremenska prognoza</strong>: Open-Meteo, <a href="https://open-meteo.com/" class="{{ $a }}" target="_blank" rel="noopener">open-meteo.com</a>.</li>
            <li><strong>Satelitske snimke i NDVI</strong>: program Copernicus Europske unije (Sentinel-2), <a href="https://dataspace.copernicus.eu/" class="{{ $a }}" target="_blank" rel="noopener">dataspace.copernicus.eu</a>.</li>
            <li><strong>Granice županija</strong> (za preporuke Savjetodavne službe po županiji): geoBoundaries, CC BY 4.0, <a href="https://www.geoboundaries.org/" class="{{ $a }}" target="_blank" rel="noopener">geoboundaries.org</a>. Županija se određuje na našem serveru, koordinate se nikamo ne šalju.</li>
        </ul>
    </section>

    <section>
        <h2 class="{{ $n }}">Pogreška u podacima?</h2>
        <p>Ako primijetite da se podatak u AgroLogu razlikuje od službenog izvora, vrijedi službeni izvor. Javite nam na <a href="mailto:info@agro-log.app" class="{{ $a }}">info@agro-log.app</a> pa ćemo ga ispraviti.</p>
    </section>
@endsection
