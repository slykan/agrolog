@php
    $pitanja = [
        ['Moram li voditi evidenciju gnojidbe ako nisam na ranjivom području?', 'Akcijski program zaštite voda od onečišćenja nitratima (NN 95/25) izričito je propisuje na ranjivim područjima. I izvan njih evidencija se traži kod kontrola potpora i u certificiranoj, primjerice ekološkoj, proizvodnji. Uredna evidencija je ujedno i dokaz da niste prešli dopuštene količine dušika.'],
        ['Upisuje se i stajski gnoj i mineralno gnojivo?', 'Da, oboje. Za stajski gnoj i gnojovku upisuje se vrsta životinje i vrsta gnoja, a za mineralno gnojivo formulacija s vreće, na primjer KAN 27 % N ili NPK 7-20-30. Za svako gnojivo upisuje se količina po hektaru.'],
        ['Kako AgroLog računa kilograme dušika?', 'Iz količine gnojiva po hektaru i udjela dušika u njemu. Za uobičajena gnojiva udjeli su već upisani. Za stajski gnoj i gnojovku koriste se prosječni udjeli, a ako imate analizu, upišete svoje.'],
        ['Što je granica od 170 kg N/ha?', 'To je najveća količina dušika iz stajskog gnoja koja se smije unijeti na hektar godišnje, kao prosjek gospodarstva. AgroLog je prati i upozori kad je prijeđete. Odvojeno od nje vrijede i najveće ukupne količine dušika po kulturi.'],
        ['Mogu li evidenciju gnojidbe ispisati za kontrolu?', 'Da. Evidenciju za odabrano razdoblje ispišete kao PDF na A4 listu ili izvezete u CSV koji se otvara u Excelu, za savjetnika ili zadrugu.'],
        ['Mogu li isti zapis upisati za više parcela?', 'Mogu. Kad isto gnojivo istog dana ide na više parcela s istom kulturom, zapis spremite za sve odjednom, a postojeći zapis možete i kopirati pa promijeniti samo ono što je drukčije.'],
    ];
@endphp
@extends('layouts.public', [
    'title' => 'Evidencija gnojidbe: besplatna aplikacija s izračunom dušika',
    'description' => 'Besplatna evidencija gnojidbe po ARKOD parcelama: stajski gnoj i mineralna gnojiva, kg dušika po ha, granica od 170 kg N/ha, ispis PDF-a i izvoz za Excel.',
    'jsonLd' => [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'WebPage', 'name' => 'Evidencija gnojidbe', 'url' => route('evidencija.gnojidba'), 'inLanguage' => 'hr',
             'about' => 'Evidencija gnojidbe prema Akcijskom programu zaštite voda od nitrata', 'isPartOf' => ['@type' => 'WebSite', 'name' => 'AgroLog', 'url' => route('home')]],
            ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($p) => ['@type' => 'Question', 'name' => $p[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $p[1]]], $pitanja)],
        ],
    ],
])

@section('content')
    <span class="text-xs font-bold uppercase tracking-[0.3em] text-green-700">Evidencija gnojidbe</span>
    <h1 class="text-3xl md:text-[2.6rem] font-extrabold text-gray-900 mt-3 mb-4 leading-tight tracking-tight">Evidencija gnojidbe koja sama računa dušik</h1>
    <p class="text-lg text-gray-600 leading-relaxed mb-8">AgroLog je besplatna aplikacija za evidenciju gnojidbe po ARKOD parcelama. Upišete datum, gnojivo i količinu po hektaru, a AgroLog izračuna kilograme dušika po parceli i prati granicu od 170 kg N/ha iz stajskog gnoja.</p>

    @include('evidencija._slika', ['ime' => 'gnojidba-tablica', 'alt' => 'Evidencija korištenja gnojiva u AgroLogu: datum, ARKOD parcela, kultura, površina, gnojivo, količina po hektaru, N-P-K i kg N/ha, s pregledom dušika po parcelama', 'opis' => 'Evidencija gnojidbe: uz svaki zapis N-P-K i kg N/ha, a iznad tablice zbroj dušika po parceli.'])

    <article class="prose-agro">
        <h2>Tko mora voditi evidenciju gnojidbe</h2>
        <p>Na <strong>ranjivim područjima</strong> evidencija gnojidbe obveza je iz Akcijskog programa zaštite voda od onečišćenja uzrokovanog nitratima poljoprivrednog podrijetla (NN 95/25). Izvan njih evidenciju traže kontrole potpora i certifikacija, a gospodarstvu služi kao dokaz da je gnojilo unutar dopuštenih količina dušika.</p>
        <p>Program ne propisuje oblik evidencije. Dovoljna je i bilježnica ako su upisani svi podaci. Aplikacija ima tu prednost da parcele i kulture upisujete jednom, kilograme dušika ne računate ručno, a na kontroli evidenciju ispišete za nekoliko sekundi.</p>

        <h2>Što se upisuje u evidenciju gnojidbe</h2>
        <p>Prema Dodatku III. Akcijskog programa evidencija sadrži:</p>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Podatak</th><th>Primjer</th></tr></thead>
                <tbody>
                    <tr><td>Naziv gospodarstva i MIBPG</td><td>OPG Horvat, 123456</td></tr>
                    <tr><td>ARKOD ID ili katastarska čestica</td><td>ARKOD 1234567</td></tr>
                    <tr><td>Površina (ha) i kultura</td><td>3,20 ha, ozima pšenica</td></tr>
                    <tr><td colspan="2"><strong>Stajski gnoj i gnojovka</strong></td></tr>
                    <tr><td>Datum, vrsta životinje, vrsta gnoja</td><td>12.10.2026., goveda, kruti stajski gnoj</td></tr>
                    <tr><td>Količina po ha i ukupno</td><td>25 t/ha, ukupno 80 t</td></tr>
                    <tr><td colspan="2"><strong>Mineralno gnojivo</strong></td></tr>
                    <tr><td>Datum i vrsta (formulacija)</td><td>05.03.2026., KAN 27 % N</td></tr>
                    <tr><td>Količina po ha i ukupno</td><td>200 kg/ha, ukupno 640 kg</td></tr>
                </tbody>
            </table>
        </div>
        <p>U AgroLogu se naziv gospodarstva i MIBPG upisuju jednom pri registraciji, a ARKOD parcela, površina i kultura jednom na početku. Uz svaku gnojidbu birate parcelu i kulturu, gnojivo s popisa i upisujete količinu po hektaru. Više o pojedinim podacima piše u vodiču <a href="{{ route('vodic', 'evidencija-gnojidbe-sto-upisati') }}">Evidencija gnojidbe: što upisati</a>.</p>

        <h2>Kilogrami dušika po hektaru</h2>
        <p>Preporuke i ograničenja izražena su u kilogramima čistog dušika (N) po hektaru, a gnojivo se kupuje u kilogramima proizvoda. AgroLog to preračunava sam: za uobičajena gnojiva (KAN, UREA, NPK, MAP, DAP, kalijeva i fosforna gnojiva) udjeli N-P-K su već upisani, a za stajski gnoj i gnojovku koriste se prosječni udjeli ako ne upišete svoje iz analize.</p>
        <h3>Primjer izračuna</h3>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Gnojivo</th><th class="num">Količina</th><th class="num">Udio N</th><th class="num">kg N/ha</th></tr></thead>
                <tbody>
                    <tr><td>Goveđi kruti stajski gnoj</td><td class="num">25 t/ha</td><td class="num">0,5 %</td><td class="num">125</td></tr>
                    <tr><td>KAN</td><td class="num">200 kg/ha</td><td class="num">27 %</td><td class="num">54</td></tr>
                    <tr><th>Ukupno</th><th></th><th></th><th class="num">179</th></tr>
                </tbody>
            </table>
        </div>
        <p>Dušik iz stajskog gnoja (125 kg N/ha) ispod je granice od <strong>170 kg N/ha</strong>, a ukupno 179 kg N/ha je na samoj granici od 180 kg N/ha koja vrijedi za pšenicu. U AgroLogu iznad tablice gnojidbe stoji zbroj dušika za svaku parcelu u godini i prosjek dušika iz stajskog gnoja za cijelo gospodarstvo, pa granicu vidite prije nego što je prijeđete.</p>
        <p>Granice za druge kulture, razdoblja zabrane gnojidbe i udaljenosti od voda opisani su u vodiču <a href="{{ route('vodic', 'nitrati-ranjiva-podrucja-zabrana-gnojidbe') }}">Nitrati i ranjiva područja</a>. Koliko vreća KAN-a, uree ili NPK treba za preporučene kilograme hraniva, izračunajte <a href="{{ route('alat', 'kalkulator-gnojiva') }}">kalkulatorom gnojiva</a>.</p>

        @include('evidencija._cta', ['naslov' => 'Evidencija gnojidbe za ovu godinu', 'tekst' => 'Registracija traje manje od minute: naziv gospodarstva, MIBPG i OIB, pa ARKOD parcele.'])

        <h2>Brži unos tijekom sezone</h2>
        <ul>
            <li><strong>Više parcela odjednom.</strong> Kad isto gnojivo istog dana ide na više parcela s istom kulturom, zapis spremite za sve odjednom.</li>
            <li><strong>Kopiranje zapisa.</strong> Prihrana je često ista kao prošli put, pa kopirate zapis i promijenite samo datum.</li>
            <li><strong>Kalendar.</strong> Gnojidbe, prskanja, berbe i planirani poslovi po danima. Klikom na dan upišete obavljeno ili isplanirate posao.</li>
            <li><strong>Skladište.</strong> Ako vodite skladište, potrošeno gnojivo oduzima se samo, a vi vidite što je pri kraju.</li>
        </ul>

        @include('evidencija._slika', ['ime' => 'kalendar', 'alt' => 'Kalendar evidencije u AgroLogu s gnojidbom, prskanjem, berbom, rokovima i prognozom po danima', 'opis' => 'Kalendar: gnojidba, prskanje, berba i planirani poslovi po danima.'])

        <h2>Ispis, izvoz i troškovi</h2>
        <p>Evidenciju gnojidbe za odabrano razdoblje ispišete kao PDF na A4 listu ili izvezete u CSV koji se otvara u Excelu. Ako uz nabavu upisujete cijene, AgroLog iz evidencije izračuna i trošak gnojidbe po parceli i po hektaru svake kulture. Evidenciju čuvajte nekoliko godina. U AgroLogu stari zapisi ostaju i kad na parceli promijenite kulturu.</p>

        @include('evidencija._slika', ['ime' => 'gnojidba-izvoz', 'alt' => 'Ispis evidencije gnojidbe u PDF-u', 'opis' => 'Ispis evidencije gnojidbe za kontrolu.'])

        <h2>Evidencija gnojidbe i prskanja zajedno</h2>
        <p>Na istim parcelama vodite i <a href="{{ route('evidencija.prskanje') }}">evidenciju prskanja</a>, sa sredstvima iz registra FIS-a i izvozom u format Ministarstva za 2027. Obje evidencije su tako na jednom mjestu, za kontrolu i za potpore.</p>

        @include('evidencija._pitanja', ['pitanja' => $pitanja])

        <h2>Vodiči uz evidenciju gnojidbe</h2>
        <ul>
            <li><a href="{{ route('vodic', 'gnojidba-dusikom-kan-urea-npk-izracun') }}">Gnojidba dušikom: kako iz kg hraniva izračunati KAN, UREU ili NPK</a></li>
            <li><a href="{{ route('vodic', 'stajski-gnoj-i-gnojovka-hraniva') }}">Stajski gnoj i gnojovka: koliko hraniva daju</a></li>
            <li><a href="{{ route('vodic', 'analiza-tla-uzimanje-uzorka') }}">Analiza tla: kako uzeti uzorak i čitati nalaz</a></li>
            <li><a href="{{ route('vodic', 'kalcizacija-kiselih-tala') }}">Kalcizacija kiselih tala</a></li>
        </ul>

        @include('evidencija._cta', ['naslov' => 'Počnite voditi evidenciju gnojidbe', 'tekst' => 'Besplatno, u pregledniku na mobitelu, tabletu i računalu.'])

        <p class="text-sm text-gray-400">Pregled je informativnog karaktera i ne zamjenjuje propis ni savjet savjetodavne službe.</p>
    </article>
@endsection
