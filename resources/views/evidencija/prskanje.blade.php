@php
    $pitanja = [
        ['Mogu li evidenciju prskanja i dalje voditi u bilježnici?', 'Od 1. siječnja 2026. evidencija o uporabi sredstava za zaštitu bilja vodi se elektronički i u strojno čitljivom obliku, a do 1. siječnja 2027. traje prijelazno razdoblje. Fotografija ili sken bilježnice nije strojno čitljiv zapis, pa je najkasnije do 2027. treba prebaciti u aplikaciju ili tablicu.'],
        ['Upisuje se svako prskanje ili samo jednom godišnje?', 'Svaka pojedinačna primjena. Ako istog dana poprskate tri parcele, to su tri zapisa. Kad u prskalici miješate dva ili više sredstava, svako sredstvo je svoj red, s istim datumom, parcelom i kulturom.'],
        ['Što ako prskam tuđe površine kao uslugu?', 'Evidenciju vodi profesionalni korisnik koji primjenjuje sredstvo. Dogovorite s vlasnikom parcele tko upisuje i da on dobije kopiju zapisa, jer je kontrola traži i od gospodarstva.'],
        ['Kako AgroLog zna registracijski broj sredstva?', 'Pri unosu birate sredstvo s popisa od oko 900 sredstava registriranih u Fitosanitarnom informacijskom sustavu (FIS) Ministarstva poljoprivrede. Registracijski broj upiše se sam, a AgroLog upozori ako registracija sredstva više nije aktivna.'],
        ['Mogu li predati evidenciju u formatu Ministarstva?', 'Da. Izvoz popunjava Ministarstvovu Excel tablicu evidencije SZB s EPPO kodom kulture, fenofazom (BBCH), vrstom uporabe i sustavom proizvodnje. Za kontrolu na terenu evidenciju možete ispisati i kao PDF na A4 listu.'],
        ['Što se događa s evidencijom kad promijenim kulturu na parceli?', 'Ništa se ne briše. Stari zapisi ostaju vezani uz kulturu koja je tada bila na parceli, pa je evidencija za prošle godine i dalje točna.'],
    ];
@endphp
@extends('layouts.public', [
    'title' => 'Evidencija prskanja: besplatna aplikacija za evidenciju SZB',
    'description' => 'Besplatna evidencija prskanja po ARKOD parcelama: sredstva i registracijski brojevi iz FIS-a, doza, fenofaza (BBCH), karenca, ispis PDF-a i izvoz u format Ministarstva za 2027.',
    'jsonLd' => [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'WebPage', 'name' => 'Evidencija prskanja', 'url' => route('evidencija.prskanje'), 'inLanguage' => 'hr',
             'about' => 'Evidencija o uporabi sredstava za zaštitu bilja', 'isPartOf' => ['@type' => 'WebSite', 'name' => 'AgroLog', 'url' => route('home')]],
            ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($p) => ['@type' => 'Question', 'name' => $p[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $p[1]]], $pitanja)],
        ],
    ],
])

@section('content')
    <span class="text-xs font-bold uppercase tracking-[0.3em] text-green-700">Evidencija SZB</span>
    <h1 class="text-3xl md:text-[2.6rem] font-extrabold text-gray-900 mt-3 mb-4 leading-tight tracking-tight">Evidencija prskanja bez bilježnice i bez prepisivanja</h1>
    <p class="text-lg text-gray-600 leading-relaxed mb-8">AgroLog je besplatna aplikacija za evidenciju prskanja, odnosno evidenciju o uporabi sredstava za zaštitu bilja. Zapis upišete na mobitelu odmah nakon prskanja, a na kraju sezone imate gotovu evidenciju za kontrolu, savjetnika i Ministarstvo.</p>

    @include('evidencija._slika', ['ime' => 'prskanje-tablica', 'alt' => 'Evidencija o upotrebi sredstava za zaštitu bilja u AgroLogu: datum, ARKOD broj, kultura, sredstvo s registracijskim brojem, količina, vrijeme, voda i fenofaza', 'opis' => 'Evidencija prskanja u AgroLogu: uz sredstvo iz FIS-a registracijski broj upiše se sam.'])

    <article class="prose-agro">
        <h2>Tko mora voditi evidenciju prskanja</h2>
        <p>Svaki <strong>profesionalni korisnik sredstava za zaštitu bilja</strong> mora voditi evidenciju o svakoj primjeni. To je poljoprivrednik koji prska svoje ili tuđe površine. Obveza dolazi iz članka 67. Uredbe (EZ) br. 1107/2009 i Zakona o održivoj uporabi pesticida (NN 46/2022), a način vođenja propisuje Provedbena uredba Komisije (EU) 2023/564.</p>
        <p>Novost je oblik. Od <strong>1. siječnja 2026.</strong> evidencija se vodi elektronički i u strojno čitljivom obliku, uz prijelazno razdoblje do <strong>1. siječnja 2027.</strong> Bilježnica, papirnati evidencijski list ili njihova fotografija više nisu dovoljni.</p>

        <h2>Što se upisuje za svako prskanje</h2>
        <p>Za svaku pojedinačnu primjenu evidencija mora biti točna, potpuna i ažurna. U tablici je što se upisuje i kako to radi AgroLog:</p>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Podatak</th><th>Kako ga upisujete u AgroLogu</th></tr></thead>
                <tbody>
                    <tr><td>Puni trgovački naziv sredstva</td><td>Birate s popisa registriranih sredstava iz FIS-a</td></tr>
                    <tr><td>Registracijski broj</td><td>Upiše se sam uz odabrano sredstvo</td></tr>
                    <tr><td>Datum i vrijeme primjene</td><td>Današnji datum je predložen, vrijeme po želji</td></tr>
                    <tr><td>Doza i količina vode</td><td>Količina sredstva i vode po hektaru</td></tr>
                    <tr><td>Parcela i površina</td><td>ARKOD parcela sa službenom površinom, tretirana površina predloži se sama</td></tr>
                    <tr><td>Kultura (EPPO kod)</td><td>Kultura je vezana uz parcelu, EPPO kod prepozna se iz naziva kulture</td></tr>
                    <tr><td>Fenofaza (BBCH)</td><td>Upis s ponuđenim BBCH fazama</td></tr>
                    <tr><td>Vrsta uporabe i sustav proizvodnje</td><td>Odabir s popisa, kako traži format Ministarstva</td></tr>
                </tbody>
            </table>
        </div>
        <p>Parcele i kulture upisujete samo jednom, na početku. Uz svako prskanje ih samo odaberete, pa se površina, ARKOD broj i EPPO kod ne prepisuju iz godine u godinu. Kako se čita BBCH ljestvica, opisano je u vodiču <a href="{{ route('vodic', 'bbch-fenofaze-sto-su-i-kako-ih-upisati') }}">BBCH fenofaze</a>.</p>

        <h3>Primjer jednog zapisa</h3>
        <div class="overflow-x-auto">
            <table class="tbl">
                <tbody>
                    <tr><th>Datum</th><td>12.05.2026., 7:30</td></tr>
                    <tr><th>Parcela</th><td>ARKOD 1234567, 3,20 ha</td></tr>
                    <tr><th>Kultura</th><td>vinova loza (VITVI)</td></tr>
                    <tr><th>Fenofaza</th><td>BBCH 57, cvjetni grozdovi potpuno razvijeni</td></tr>
                    <tr><th>Sredstvo</th><td>fungicid protiv peronospore, naziv i broj s etikete</td></tr>
                    <tr><th>Doza</th><td class="num">2,0 kg/ha</td></tr>
                    <tr><th>Voda</th><td class="num">400 l/ha</td></tr>
                </tbody>
            </table>
        </div>
        <p>Za cijelu parcelu to je 2,0 kg/ha × 3,20 ha = 6,4 kg sredstva i 1.280 l vode. Ako ste u prskalici miješali fungicid i insekticid, svako sredstvo je svoj red s istim datumom i parcelom. Kad isto sredstvo istog dana ide na više parcela s istom kulturom, zapis spremite za sve odjednom, a postojeći zapis možete kopirati.</p>

        @include('evidencija._slika', ['ime' => 'prskanje-unos', 'alt' => 'Unos prskanja u AgroLogu: sredstvo iz registra FIS-a, doza, parcela i fenofaza', 'opis' => 'Unos prskanja: sredstvo s popisa FIS-a.'])

        <h2>Provjera prema registru, karenca i dani za prskanje</h2>
        <p>Evidencija je korisna i prije prskanja, ne samo poslije:</p>
        <ul>
            <li><strong>Registar FIS-a.</strong> Oko 900 sredstava registriranih u Hrvatskoj. AgroLog upozori kad registracija sredstva nije aktivna i prikaže dozvoljene doze iz registra.</li>
            <li><strong>Karenca.</strong> Iz zadnjeg prskanja vidite do kada traje karenca. Pri upisu berbe AgroLog upozori ako još nije prošla. Kako se karenca računa, piše u vodiču <a href="{{ route('vodic', 'karenca-sto-je-i-kako-je-racunati') }}">Karenca: što je i kako je računati</a>.</li>
            <li><strong>Prognoza.</strong> Prognoza za pet dana za područje vaših parcela, s oznakom koji su dani povoljni za prskanje: bez jačeg vjetra, kiše i mraza.</li>
            <li><strong>Upozorenja za parcelu.</strong> Ako je parcela u zoni zaštite izvorišta ili u području Natura 2000, AgroLog vas upozori već pri unosu.</li>
        </ul>
        <p>Sve to vidite i u <strong>kalendaru</strong>: obavljena prskanja i gnojidbe po danima, karence, planirani poslovi, rokovi za strojeve i prognoza s oznakom povoljnih dana. Klikom na dan upišete obavljeni posao ili ga isplanirate unaprijed.</p>
        @include('evidencija._slika', ['ime' => 'kalendar', 'alt' => 'Kalendar evidencije u AgroLogu: prskanje, gnojidba, berba, karence, rokovi i prognoza po danima', 'opis' => 'Kalendar: obavljeno, planirano, karence i prognoza za prskanje na jednom mjestu.'])
        <p>Količinu sredstva i vode za spremnik izračunajte <a href="{{ route('alat', 'kalkulator-skropiva') }}">kalkulatorom škropiva</a>.</p>

        @include('evidencija._cta', ['naslov' => 'Evidencija prskanja za ovu sezonu', 'tekst' => 'Registracija traje manje od minute: naziv gospodarstva, MIBPG i OIB, pa ARKOD parcele.'])

        <h2>Ispis i izvoz: PDF, Excel i format Ministarstva</h2>
        <p>Kad evidenciju treba pokazati ili predati, birate razdoblje i oblik:</p>
        <ul>
            <li><strong>PDF na A4 listu.</strong> Cijela tablica, spremna za ispis ili za kontrolu na terenu.</li>
            <li><strong>Excel u formatu Ministarstva.</strong> Popunjava Ministarstvovu tablicu evidencije SZB s EPPO kodovima i BBCH fazama, za obvezni format od 2027.</li>
            <li><strong>Excel i CSV.</strong> Za savjetnika, zadrugu ili vlastitu arhivu.</li>
        </ul>
        <p>Evidenciju čuvajte najmanje tri godine, koliko traži Uredba 1107/2009. Savjetodavna služba preporučuje pet. U AgroLogu stari zapisi ostaju i kad na parceli promijenite kulturu.</p>

        @include('evidencija._slika', ['ime' => 'prskanje-izvoz', 'alt' => 'Ispis evidencije prskanja u PDF-u i izvoz u Excel tablicu Ministarstva', 'opis' => 'Ispis za kontrolu i izvoz u tablicu Ministarstva.'])

        <h2>Skladište i savjetnik</h2>
        <p>Ako uz evidenciju vodite i skladište, AgroLog iz svakog prskanja sam oduzme potrošeno sredstvo (doza × površina) i javi kad je nečega malo. Agronom, savjetodavna služba ili zadruga mogu vidjeti ili voditi vašu evidenciju kad ih pozovete. Svaka njihova izmjena bilježi se, a pristup ukidate jednim klikom. Preporuka za prskanje koju pošalje agronom postaje popunjen zapis kad je posao stvarno obavljen.</p>

        <h2>Evidencija prskanja i gnojidbe na jednom mjestu</h2>
        <p>Na istim parcelama vodite i <a href="{{ route('evidencija.gnojidba') }}">evidenciju gnojidbe</a> s izračunom kilograma dušika po hektaru. Tako na kraju godine imate obje evidencije za kontrolu i potpore u jednoj aplikaciji.</p>

        @include('evidencija._pitanja', ['pitanja' => $pitanja])

        <h2>Vodiči uz evidenciju prskanja</h2>
        <ul>
            <li><a href="{{ route('vodic', 'elektronicka-evidencija-sredstava-za-zastitu-bilja') }}">Elektronička evidencija sredstava za zaštitu bilja: što se mijenja 2026. i 2027.</a></li>
            <li><a href="{{ route('vodic', 'kako-izracunati-skropivo-za-prskalicu') }}">Kako izračunati sredstvo i vodu za prskalicu</a></li>
            <li><a href="{{ route('vodic', 'kalibracija-prskalice-korak-po-korak') }}">Kalibracija prskalice korak po korak</a></li>
            <li><a href="{{ route('vodic', 'zastita-pcela-pri-prskanju') }}">Zaštita pčela pri prskanju</a></li>
            <li><a href="{{ route('vodic', 'izobrazba-za-pesticide-obnova-znanja') }}">Izobrazba za primjenu pesticida</a></li>
        </ul>

        @include('evidencija._cta', ['naslov' => 'Počnite voditi evidenciju prskanja', 'tekst' => 'Besplatno, u pregledniku na mobitelu, tabletu i računalu.'])

        <p class="text-sm text-gray-400">Pregled je informativnog karaktera i ne zamjenjuje propis, etiketu sredstva ni savjet savjetodavne službe.</p>
    </article>
@endsection
