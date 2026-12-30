@php
    $povrsine = \App\Support\PlaviDizel::POVRSINE;
    $stoka = \App\Support\PlaviDizel::STOKA;
    $jsPov = collect($povrsine)->map(fn ($p) => ['l' => $p['l'], 'n' => $p['kratko']]);
    $jsSto = collect($stoka)->map(fn ($s) => ['l' => $s['l'], 'n' => $s['naziv'], 'k' => $s['kljunova'] ?? null, 'j' => $s['kosnica'] ?? null]);
@endphp
@extends('layouts.public', [
    'title' => 'Kalkulator plavog dizela 2027: koliko litara po hektaru i grlu',
    'description' => 'Izračunajte koliko plavog dizela pripada vašem gospodarstvu za 2027.: litre po hektaru za oranice, povrće, voćnjake, vinograde i livade te po grlu stoke, s usporedbom s 2026.',
    'active' => 'alati',
    'ads' => true,
])

@section('content')
    <a href="{{ route('alati') }}" class="text-sm text-gray-500 hover:text-green-700 no-print">← Svi alati</a>
    <h1 class="text-4xl font-bold text-gray-900 mt-3 mb-3">⛽ Kalkulator plavog dizela</h1>
    <p class="text-lg text-gray-500 mb-8">Upišite hektare iz Jedinstvenog zahtjeva i broj grla. Kalkulator zbroji litre po normama iz pravilnika i pokaže koliko vam okvirno pripada za 2027.</p>

    <div class="border border-gray-200 rounded-2xl p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Površine (ha)</h2>
        <div class="grid sm:grid-cols-2 gap-x-6 gap-y-3">
            @foreach($povrsine as $k => $p)
                <div class="fld"><label for="p-{{ $k }}">{{ $p['kratko'] }} <span class="text-gray-400 font-normal">· {{ $p['l'] }} l/ha</span></label>
                    <input id="p-{{ $k }}" data-pov="{{ $k }}" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0"></div>
            @endforeach
        </div>

        <details class="mt-6" id="stoka-box">
            <summary class="cursor-pointer text-lg font-semibold text-gray-900">Stoka, perad i pčele <span class="text-sm font-normal text-gray-500">(otvori ako imate)</span></summary>
            <div class="grid sm:grid-cols-2 gap-x-6 gap-y-3 mt-3">
                @foreach($stoka as $k => $s)
                    <div class="fld"><label for="s-{{ $k }}">{{ $s['naziv'] }} <span class="text-gray-400 font-normal">· {{ $s['l'] }} l{{ isset($s['kljunova']) ? ' po UG (' . $s['kljunova'] . ' kljunova)' : (isset($s['kosnica']) ? ' po 30 košnica' : ' po grlu') }}</span></label>
                        <input id="s-{{ $k }}" data-stoka="{{ $k }}" type="number" min="0" step="1" inputmode="numeric" placeholder="{{ $s['jed'] === 'grla' ? 'broj grla' : 'broj ' . $s['jed'] }}"></div>
                @endforeach
            </div>
        </details>

        <div class="result" id="rez"></div>
    </div>

    <div class="mt-6 rounded-2xl bg-green-50 border border-green-200 p-5 no-print">
        <p class="font-semibold text-green-900">U AgroLogu se ovo izračuna samo iz vaših parcela</p>
        <p class="text-sm text-green-900 mt-1">AgroLog zna vaše parcele i kulture, pa izračun dobijete bez upisivanja hektara. Upišete odobrenu količinu s kartice, a potrošnja se zbraja iz evidencije goriva. Kad potrošite 80 % i 90 % kvote, stiže obavijest na mobitel.</p>
        <a href="{{ route('register') }}" class="inline-block mt-3 rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800">Besplatna registracija</a>
    </div>

    <div class="prose-agro mt-10">
        <h2>Kako se računa količina plavog dizela</h2>
        <p>
            Pravo na plavi dizel za poljoprivredu određuje se iz <strong>površina i grla prijavljenih u Jedinstvenom zahtjevu
            prethodne godine</strong>. Za 2027. to je zahtjev predan 2026. Svaka površina množi se s brojem litara po hektaru za
            svoju skupinu, svako grlo s litrama po grlu, a zbroj je godišnja količina. Agencija za plaćanja izračunava je
            za svakog korisnika do 15. siječnja.
        </p>
        <p>Primjer: 30 ha pšenice i kukuruza, 3 ha šećerne repe i 2 ha livade:</p>
        <table class="tbl">
            <tr><th>Skupina</th><th>Izračun</th><th>Litara</th></tr>
            <tr><td>Oranice (žitarice, kukuruz)</td><td>30 ha × 200 l</td><td>6.000</td></tr>
            <tr><td>Šećerna repa</td><td>3 ha × 300 l</td><td>900</td></tr>
            <tr><td>Livada</td><td>2 ha × 50 l</td><td>100</td></tr>
        </table>
        <p><strong>Ukupno za 2027.: 7.000 litara.</strong></p>

        <h2>Litre po hektaru</h2>
        <p>Norme iz Priloga 1 pravilnika (NN 114/23), za površine u programu izravnih plaćanja:</p>
        <table class="tbl">
            <tr><th>Površina</th><th>Litara po ha</th></tr>
            @foreach($povrsine as $p)<tr><td>{{ $p['naziv'] }}</td><td>{{ $p['l'] }}</td></tr>@endforeach
        </table>

        <h2>Litre po grlu stoke, peradi i pčela</h2>
        <table class="tbl">
            <tr><th>Vrsta</th><th>Litara</th></tr>
            @foreach($stoka as $s)<tr><td>{{ $s['naziv'] }}</td><td>{{ $s['l'] }} {{ isset($s['kljunova']) ? 'po uvjetnom grlu (1 UG = ' . $s['kljunova'] . ' kljunova)' : (isset($s['kosnica']) ? 'po selećoj jedinici (30 košnica)' : 'po grlu') }}</td></tr>@endforeach
        </table>
        <p>
            IP su izravna plaćanja, IOS potpora za iznimno osjetljive sektore, a IZP potpora za ugrožene izvorne pasmine.
            Za krave, krmače, ovce i koze broje se grla za koja je tražena potpora, a za tovljenike i perad grla
            evidentirana u prethodnoj godini. Kalkulator perad i pčele računa samo u punim uvjetnim grlima i selećim jedinicama.
        </p>

        <h2>Zašto je za 2027. manje litara nego za 2026.</h2>
        <p>
            Izmjenom pravilnika u rujnu 2026. (NN 107/26) količine su povećane za <strong>17,5 %</strong>, ali samo za
            2026. i samo korisnicima koji su do 15. srpnja 2026. imali evidentiranu potrošnju plavog dizela. Za 2027. to
            povećanje nije propisano, pa se količina vraća na osnovne norme. Gospodarstvo s 20 ha žitarica imalo je
            2026. 4.700 litara, a za 2027. ima 4.000.
        </p>
        <p>
            Količina se mijenja i kad se promijeni sjetva. Hektar povrća nosi 600 litara, a isti hektar pod pšenicom 200,
            pa prelazak s povrća na žitarice smanjuje kvotu za iduću godinu.
        </p>

        <h2>Tko ima pravo na plavi dizel</h2>
        <ul>
            <li>Korisnici upisani u Upisnik poljoprivrednika ili Upisnik OPG-ova koji su na vrijeme predali Jedinstveni zahtjev u prethodnoj ili tekućoj godini.</li>
            <li>Bez Jedinstvenog zahtjeva: tov svinja, brojlera, pura, pataka i gusaka, uzgoj konja i magaraca, pčelarstvo, kokoši nesilice i izvorne pasmine, uz najmanje 50 tovljenika, 500 brojlera, pura, pataka ili gusaka, 350 nesilica, 3 konja ili magarca ili jednu seleću jedinicu od 30 košnica.</li>
            <li>Tko zahtjev predaje prvi put ili u tekućoj godini prijavi više površine i grla, može dobiti <strong>dodatnu količinu</strong> za razliku. Agencija je izračunava do 30. rujna.</li>
        </ul>

        <h2>Kartica goriva ili ePI</h2>
        <p>
            Plavi dizel toči se karticom „Gorivo za poljoprivredu i ribarstvo” (GPR) ili e-iskaznicom poljoprivrednika
            (ePI), koju benzinske postaje s plavim dizelom moraju prihvaćati. Zahtjev za GPR karticu predaje se Agenciji
            za plaćanja, a nakon odobrenja plaća se izrada Fini: redovna (30 dana) 6,64 €, žurna (7 do 10 dana) 19,91 €.
            Uz karticu se na postaji pokazuje i iskaznica ili rješenje o upisu u upisnik.
        </p>
        <p>
            Plavi dizel smije se točiti <strong>samo u poljoprivredne strojeve i registrirana vozila za pčelarske
            potrebe</strong>. Osobni automobil, kombi ili kamion za prijevoz robe nisu dopušteni. Kod zlouporabe kartica se
            blokira, a za potrošene litre obračunava se trošarina.
        </p>

        <h2>Kako provjeriti koliko je litara ostalo</h2>
        <ul>
            <li>Fina govorni automat <strong>01 6128 877</strong>, 0 do 24 h: za GPR treba broj kartice, a za ePI broj poljoprivredne iskaznice.</li>
            <li>Izgubljenu ili ukradenu GPR karticu odmah blokirajte na <strong>0800 8880</strong> (6 do 22 h). Blokirana kartica ne može se ponovno aktivirati.</li>
            <li>U AgroLogu: upišite odobrenu količinu i točenja (ili samo litre po danu rada). Ostatak vidite odmah, a stanje s Fininog automata možete jednim upisom uskladiti.</li>
        </ul>

        <h2>Što ako potrošite više, a što ako ostane</h2>
        <p>
            <strong>Neiskorištene litre ne prenose se</strong> u sljedeću godinu: što ostane 31. prosinca, propada. Ako
            potrošite više od odobrenog, višak se oduzima od količine za sljedeću godinu, a ako to nije moguće, plaća se
            trošarina. Pravilnik pritom navodi da višak koji se oduzima ne može biti veći od deset litara, pa veću
            potrošnju od odobrene treba izbjegavati.
        </p>

        <h2>Česta pitanja</h2>
        <h3>Kad je poznata količina za 2027.?</h3>
        <p>Agencija za plaćanja izračunava osnovnu količinu do 15.01.2027., a dodatnu do 30.09.2027. Mjerodavno je ono što piše na kartici, a ovaj kalkulator daje okvirni izračun.</p>
        <h3>Koliko litara ide po hektaru žitarica?</h3>
        <p>200 litara po hektaru, isto kao za kukuruz, uljarice i ostale oranične kulture osim šećerne repe, krumpira i duhana (300 l) i povrća (600 l).</p>
        <h3>Računa li se postrni usjev?</h3>
        <p>Računa se površina iz Jedinstvenog zahtjeva. Isti hektar ne broji se dvaput, pa drugi usjev na istoj parceli ne povećava količinu.</p>
        <h3>Mogu li neiskorišteni plavi dizel prenijeti u 2028.?</h3>
        <p>Ne. Pravo vrijedi za kalendarsku godinu i ne prenosi se.</p>
        <h3>Mogu li plavi dizel točiti u kombi?</h3>
        <p>Ne, osim registriranih vozila za pčelarske potrebe. Dopušteni su samo poljoprivredni strojevi.</p>

        <div class="box-warn">
            Kalkulator daje okvirnu količinu po normama iz pravilnika. Agencija računa iz podataka iz svojih evidencija,
            pa je mjerodavna količina koju ona odobri i koja je na kartici goriva.
        </div>

        <h2>Izvori</h2>
        <ul>
            <li>Pravilnik o primjeni Zakona o trošarinama koji se odnosi na plavi dizel, <a href="https://narodne-novine.nn.hr/clanci/sluzbeni/2019_01_1_2.html" rel="noopener" target="_blank">NN 1/19</a>, izmjene NN 80/20, 125/22, <a href="https://narodne-novine.nn.hr/clanci/sluzbeni/2023_10_114_1634.html" rel="noopener" target="_blank">NN 114/23</a> (Prilog 1) i <a href="https://narodne-novine.nn.hr/eli/sluzbeni/2026/107/1286" rel="noopener" target="_blank">NN 107/26</a> (povećanje za 2026.).</li>
            <li><a href="https://www.fina.hr/javne-usluge-za-poslovne-subjekte/ostale-usluge/plavi-dizel" rel="noopener" target="_blank">Fina: plavi dizel</a> (kartica, cijene izrade, provjera stanja).</li>
        </ul>
    </div>

    @include('alati._ostali')
@endsection

@push('scripts')
<script>
(function () {
    var POV = @json($jsPov),
        STO = @json($jsSto),
        POV26 = {{ \App\Support\PlaviDizel::POVECANJE_2026 }};
    var fmt = function (n, d) { return n.toLocaleString('hr-HR', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); };
    var broj = function (el) { var v = parseFloat(String(el.value).replace(',', '.')); return isFinite(v) && v > 0 ? v : 0; };
    var inputi = document.querySelectorAll('[data-pov],[data-stoka]');
    function calc() {
        var uk = 0, ha = 0, redovi = [];
        document.querySelectorAll('[data-pov]').forEach(function (el) {
            var h = broj(el), p = POV[el.dataset.pov]; if (!h) return;
            var l = h * p.l; uk += l; ha += h; redovi.push(p.n + ': ' + fmt(h, 2) + ' ha × ' + p.l + ' l = ' + fmt(Math.round(l)) + ' l');
        });
        document.querySelectorAll('[data-stoka]').forEach(function (el) {
            var b = broj(el), s = STO[el.dataset.stoka]; if (!b) return;
            var jed = s.k ? Math.floor(b / s.k) : (s.j ? Math.floor(b / s.j) : b), l = jed * s.l; uk += l;
            redovi.push(s.n + ': ' + (s.k ? fmt(jed) + ' UG' : (s.j ? fmt(jed) + ' SJ' : fmt(b) + ' grla')) + ' × ' + s.l + ' l = ' + fmt(l) + ' l');
        });
        uk = Math.round(uk);
        var r = document.getElementById('rez');
        if (!uk) { r.innerHTML = '<div class="lbl">Upišite hektare ili broj grla.</div>'; return; }
        r.innerHTML = '<div class="lbl">Okvirno pripada za 2027.</div><div class="big">' + fmt(uk) + ' litara</div>' +
            '<div class="lbl mt-2">' + redovi.join('<br>') + '</div>' +
            '<div class="lbl mt-2">Za usporedbu, uz povećanje od 17,5 % za 2026. bilo bi ' + fmt(Math.round(uk * (1 + POV26))) + ' l' + (ha ? ' · prosječno ' + fmt(uk / ha) + ' l/ha' : '') + '.</div>';
        try { localStorage.setItem('agrolog-dizel', JSON.stringify([].map.call(inputi, function (el) { return el.value; }))); } catch (e) {}
    }
    try { var spremljeno = JSON.parse(localStorage.getItem('agrolog-dizel') || '[]'); [].forEach.call(inputi, function (el, i) { if (spremljeno[i]) el.value = spremljeno[i]; }); } catch (e) {}
    if ([].some.call(document.querySelectorAll('[data-stoka]'), function (el) { return el.value; })) document.getElementById('stoka-box').open = true;
    inputi.forEach(function (el) { el.addEventListener('input', calc); });
    calc();
})();
</script>
@endpush
