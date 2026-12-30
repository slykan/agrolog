@php
    $P = \App\Support\Potpore::class;
    $eko = $P::EKO;
    $vezana = $P::VEZANA;
    $anc = $P::ANC;
    $e = fn ($v) => number_format((float) $v, 2, ',', '.');
@endphp
@extends('layouts.public', [
    'title' => 'Kalkulator potpora 2027: izravna plaćanja, eko sheme i vezana potpora',
    'description' => 'Okvirni iznos potpora iz Jedinstvenog zahtjeva za 2027.: osnovna i preraspodijeljena potpora, mladi poljoprivrednici, eko sheme, povrće, voće, šećerna repa, stoka i ANC, po iznosima iz NN 102/26.',
    'active' => 'alati',
    'ads' => true,
])

@section('content')
    <a href="{{ route('alati') }}" class="text-sm text-gray-500 hover:text-green-700 no-print">← Svi alati</a>
    <h1 class="text-4xl font-bold text-gray-900 mt-3 mb-3">💶 Kalkulator potpora 2027</h1>
    <p class="text-lg text-gray-500 mb-8">Upišite površine iz Jedinstvenog zahtjeva, eko sheme i grla. Kalkulator zbroji potpore po planiranim iznosima iz pravilnika za 2027. i pokaže mogući raspon.</p>

    <form id="pk" class="border border-gray-200 rounded-2xl p-6" onsubmit="return false">
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Površine (ha)</h2>
        <div class="grid sm:grid-cols-3 gap-x-6 gap-y-3">
            <div class="fld"><label for="oranice">Oranice</label><input id="oranice" name="oranice" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0"></div>
            <div class="fld"><label for="trajni">Trajni nasadi</label><input id="trajni" name="trajni" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0"><div class="hint">voćnjaci, vinogradi, maslinici</div></div>
            <div class="fld"><label for="travnjaci">Livade i pašnjaci</label><input id="travnjaci" name="travnjaci" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0"></div>
        </div>
        <div class="grid sm:grid-cols-3 gap-x-6 gap-y-3 mt-3">
            <div class="fld"><label for="prava">Prava na plaćanje</label><input id="prava" name="prava" type="number" min="0" step="0.01" inputmode="decimal" placeholder="= hektari"><div class="hint">prazno: jednako hektarima</div></div>
            <div class="sm:col-span-2 flex items-center"><label class="flex items-start gap-2 text-sm text-gray-800"><input type="checkbox" name="mladi" value="1" class="mt-1 h-4 w-4"> <span><b>Mladi poljoprivrednik</b> (do 40 godina, prvi put nositelj gospodarstva)</span></label></div>
        </div>

        <h2 class="text-lg font-semibold text-gray-900 mt-6 mb-1">Eko sheme</h2>
        <p class="text-sm text-gray-500 mb-3">Označite sheme iz Lista A. Površinu upišite samo ako shemu ne provodite na cijeloj prihvatljivoj površini.</p>
        <div class="space-y-2">
            @foreach($eko as $kod => $s)
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 px-3 py-2">
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" data-eko="{{ $kod }}" class="mt-1"> <span><b class="font-mono text-gray-500">{{ $kod }}</b> {{ $s['naziv'] }} <span class="text-gray-400">· {{ $e($s['iznos']) }} €/ha</span></span></label>
                    <input type="number" data-eko-ha="{{ $kod }}" min="0" step="0.01" inputmode="decimal" placeholder="sve, ha" class="w-28 rounded-md border border-gray-300 px-2 py-1 text-sm" aria-label="Površina za {{ $kod }}">
                    @if($kod === '31.03')<label class="w-full pl-6 text-xs text-gray-600"><input type="checkbox" name="eca" value="1"> najmanje 10 % ekološki značajnih površina na oranicama (160 €/ha)</label>@endif
                    @if($kod === '31.04')<label class="w-full pl-6 text-xs text-gray-600"><input type="checkbox" name="ranjivo" value="1"> parcele u ranjivom području (169 €/ha)</label>@endif
                    @if($kod === '31.07')<select name="tvpv_zona" class="ml-6 rounded-md border border-gray-300 px-2 py-1 text-xs"><option value="kontinentalna">kontinentalna nizinska (361 €/ha)</option><option value="brdsko">brdsko-planinska (255 €/ha)</option><option value="mediteranska">mediteranska (113 €/ha)</option></select>@endif
                </div>
            @endforeach
        </div>

        <h2 class="text-lg font-semibold text-gray-900 mt-6 mb-3">Proizvodno vezana potpora</h2>
        <div class="grid sm:grid-cols-2 gap-x-6 gap-y-3">
            @foreach($vezana as $k => $v)
                <div class="fld"><label for="v-{{ $k }}">{{ $v['naziv'] }} <span class="text-gray-400 font-normal">· {{ $e($v['iznos']) }} €/{{ $v['jed'] === 'ha' ? 'ha' : 'grlu' }}</span></label>
                    <input id="v-{{ $k }}" data-vezana="{{ $k }}" type="number" min="0" step="{{ $v['jed'] === 'ha' ? '0.01' : '1' }}" inputmode="decimal" placeholder="{{ $v['jed'] === 'ha' ? 'ha' : 'broj grla' }}"></div>
            @endforeach
        </div>

        <h2 class="text-lg font-semibold text-gray-900 mt-6 mb-3">Područja s ograničenjima (ANC)</h2>
        <div class="grid sm:grid-cols-2 gap-x-6 gap-y-3">
            <div class="fld"><label for="anc_zona">Područje</label><select id="anc_zona" name="anc_zona"><option value="">Nije u području</option>@foreach($anc as $k => $a)<option value="{{ $k }}">{{ $a['naziv'] }}</option>@endforeach</select></div>
            <div class="fld"><label for="anc_ha">Ha u području</label><input id="anc_ha" name="anc_ha" type="number" min="0" step="0.01" inputmode="decimal" placeholder="sve"></div>
        </div>

        <div class="result" id="rez"></div>
    </form>

    <div class="mt-6 rounded-2xl bg-green-50 border border-green-200 p-5 no-print">
        <p class="font-semibold text-green-900">U AgroLogu se procjena složi iz vaših parcela</p>
        <p class="text-sm text-green-900 mt-1">AgroLog zna vaše parcele i kulture, pa sam razvrsta oranice, trajne nasade i travnjake, prepozna povrće, voće, šećernu repu i proteinske usjeve i pazi na najmanje površine po vrsti. Eko sheme su iste kao na stranici s obvezama i dokumentima za Agenciju.</p>
        <a href="{{ route('register') }}" class="inline-block mt-3 rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800">Besplatna registracija</a>
    </div>

    <div class="prose-agro mt-10">
        <h2>Od čega se sastoje potpore iz Jedinstvenog zahtjeva</h2>
        <p>
            Izravna plaćanja za 2027. propisana su Pravilnikom o provedbi izravne potpore poljoprivredi i IAKS mjera
            ruralnog razvoja za 2027. godinu (NN 102/26). Zahtjev se podnosi u AGRONET-u od 7. siječnja do 17. svibnja 2027.
            Za izravna plaćanja treba najmanje <strong>1 ha</strong> prihvatljive površine, a za IAKS mjere ruralnog razvoja 0,5 ha.
        </p>
        <table class="tbl">
            <tr><th>Potpora</th><th>Planirani iznos 2027.</th><th>Napomena</th></tr>
            <tr><td>21.01 Osnovna potpora dohotku</td><td>130,00 € po pravu na plaćanje</td><td>±10 %; prava se aktiviraju prijavljenim hektarima</td></tr>
            <tr><td>26.01 Preraspodijeljena potpora</td><td>110,22 €/ha</td><td>za prvih 30 ha, ±10 %</td></tr>
            <tr><td>30.01 Mladi poljoprivrednici</td><td>85,42 €/ha</td><td>do 50 ha, do 5 godina, ±20 %</td></tr>
        </table>

        <h2>Eko sheme 2027.</h2>
        <table class="tbl">
            <tr><th>Shema</th><th>€/ha</th><th>Površina</th></tr>
            <tr><td>31.01 Intenzivirana raznolikost</td><td>62</td><td>sve površine gospodarstva</td></tr>
            <tr><td>31.02 Ekstenzivno gospodarenje pašnjacima</td><td>100</td><td>pašnjaci i krški pašnjaci</td></tr>
            <tr><td>31.03 Ekološki značajne površine</td><td>130, ili 160 uz ≥ 10 % na oranicama</td><td>sve površine</td></tr>
            <tr><td>31.04 Stajski gnoj na oranicama</td><td>215, u ranjivim područjima 169</td><td>oranice</td></tr>
            <tr><td>31.05 Leguminoze najmanje 20 %</td><td>161, uz 31.04 117</td><td>oranice</td></tr>
            <tr><td>31.06 Konzervacijska poljoprivreda</td><td>250 (±30 %)</td><td>oranice</td></tr>
            <tr><td>31.07 Travnjaci velike prirodne vrijednosti</td><td>361 kontinentalna, 255 brdsko-planinska, 113 mediteranska</td><td>TVPV travnjaci</td></tr>
            <tr><td>31.08 Ekološka gnojiva u trajnim nasadima</td><td>250</td><td>vinogradi, maslinici, voćnjaci</td></tr>
        </table>
        <p>Obveze svake sheme i dokumente za Agenciju opisali smo u novosti <a href="{{ route('novost', 'eko-sheme-obveze-i-dokumenti') }}">Eko sheme: obveze, provjere iz evidencije i dokumenti</a>.</p>

        <h2>Proizvodno vezana potpora</h2>
        <table class="tbl">
            <tr><th>Potpora</th><th>Planirano</th><th>Mogući raspon</th><th>Uvjet</th></tr>
            @foreach($vezana as $vk => $v)
                <tr><td>{{ $v['kod'] }} {{ $v['naziv'] }}</td><td>{{ $e($v['iznos']) }} €/{{ $v['jed'] === 'ha' ? 'ha' : 'grlu' }}</td><td>{{ $e($v['od']) }} – {{ $e($v['do']) }}</td>
                    <td>{{ ['ovce_koze' => 'najmanje 10 grla', 'povrce' => 'najmanje 0,5 ha po vrsti, za prvih 20 ha', 'voce' => 'najmanje po vrsti (orah, lijeska 2 ha; jabuka, kruška 1 ha; bobičasto 0,25 ha; ostalo 0,5 ha), za prvih 20 ha', 'repa' => 'najmanje 1 ha', 'proteinske' => 'najmanje 1 ha i 1 UG po ha', 'krave_mlijeko' => 'od 5 krava u kontroli mliječnosti', 'prvotelke' => 'prvo teljenje u godini zahtjeva', 'junad' => 'u sustavu kvalitete, 12 do 30 mjeseci', 'dojilje' => 'teljenje u 18 mjeseci'][$vk] ?? '' }}</td></tr>
            @endforeach
        </table>
        <p>
            Povrće iz 32.05 su rajčica, paprika, kupus, mrkva, luk, češnjak, krastavac, tikva, grah, grašak, salate, blitva,
            špinat, kelj, cikla, peršin, cvjetača, patlidžan, celer, brokula, šparoga i bob. <strong>Krumpir nije na popisu.</strong>
            Krmno proteinski usjevi su soja za stočnu hranu, stočni grašak, grahorice, djeteline, lucerne, stočni bob,
            smiljkita, lupine i esparzeta.
        </p>

        <h2>Područja s ograničenjima (ANC)</h2>
        <p>Plaćanje po hektaru smanjuje se s veličinom površine:</p>
        <table class="tbl">
            <tr><th>Područje</th><th>Iznos po razredima</th></tr>
            <tr><td>Gorsko-planinska (GPP)</td><td>do 50 ha 190 €, 50 do 100 ha 95 €, iznad 100 ha 19 €</td></tr>
            <tr><td>Značajna prirodna ograničenja (ZPO)</td><td>do 20 ha 132 €, 20 do 50 ha 66 €, 50 do 100 ha 19,80 €, iznad 100 ha 13,20 €</td></tr>
            <tr><td>Posebna ograničenja (PPO)</td><td>do 50 ha 79 €, 50 do 100 ha 39,50 €, iznad 100 ha 7,90 €</td></tr>
        </table>

        <h2>Zašto je rezultat raspon</h2>
        <p>
            Pravilnik propisuje <strong>planirane</strong> jedinične iznose. Kad zahtjeva bude više od predviđenog, iznos se
            smanji, a kad ih bude manje, poveća se, najčešće do 10 % (za mlade i vezanu potporu i do 20 %). Zato kalkulator
            uz planirani iznos pokazuje najmanji i najveći mogući. Konačne iznose Agencija utvrdi nakon obrade svih zahtjeva.
        </p>

        <h2>Česta pitanja</h2>
        <h3>Je li osnovna potpora 130 € po hektaru?</h3>
        <p>Plaća se po pravu na plaćanje, a prava se aktiviraju prihvatljivim hektarima. Kod većine gospodarstava broj prava jednak je broju hektara, pa je to otprilike 130 €/ha. Vrijednost pojedinog prava može se malo razlikovati od prosjeka.</p>
        <h3>Imam 0,8 ha, mogu li dobiti potporu?</h3>
        <p>Za izravna plaćanja treba najmanje 1 ha. Ispod toga mogu se dobiti vezane potpore za stoku (tada je najmanja isplata 200 €) i IAKS mjere ruralnog razvoja od 0,5 ha.</p>
        <h3>Mogu li kombinirati eko sheme?</h3>
        <p>Većinu da. Kod kombinacije 31.04 i 31.05 leguminoze se plaćaju 117 €/ha umjesto 161 €/ha. Za 31.01, 31.03, 31.05, 31.06 i 31.07 treba godišnja izobrazba ili savjetovanje.</p>
        <h3>Kad stiže isplata?</h3>
        <p>Predujam se obično isplaćuje krajem godine zahtjeva, a ostatak početkom sljedeće godine, nakon kontrola.</p>

        <div class="box-warn">
            Kalkulator je okvirna procjena po planiranim iznosima iz pravilnika. Ne uključuje IAKS mjere ruralnog razvoja
            (ekološki uzgoj, dobrobit životinja, izvorne pasmine i druge), potporu za sjeme ni umanjenja nakon kontrola.
        </div>

        <h2>Izvori</h2>
        <ul>
            <li><a href="https://narodne-novine.nn.hr/clanci/sluzbeni/2026_09_102_1239.html" rel="noopener" target="_blank">Pravilnik o provedbi izravne potpore poljoprivredi i IAKS mjera ruralnog razvoja za 2027. godinu, NN 102/26</a> (čl. 17., 28., 30., 31., 33.–60., 142.–151.)</li>
        </ul>
    </div>

    @include('alati._ostali')
@endsection

@push('scripts')
<script>
(function () {
    var forma = document.getElementById('pk'), rez = document.getElementById('rez'), t = null, kljuc = 'agrolog-potpore';
    var eur = function (v) { return Math.round(v).toLocaleString('hr-HR') + ' €'; };
    var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; };
    var skupine = { izravna: 'Izravna plaćanja', eko: 'Eko sheme', vezana: 'Proizvodno vezana potpora', anc: 'Područja s ograničenjima' };
    function params() {
        var p = new URLSearchParams();
        ['oranice', 'trajni', 'travnjaci', 'prava', 'anc_zona', 'anc_ha', 'tvpv_zona'].forEach(function (n) { var el = forma.elements[n]; if (el && el.value !== '') p.set(n, el.value); });
        ['mladi', 'eca', 'ranjivo'].forEach(function (n) { if (forma.elements[n].checked) p.set(n, 1); });
        p.set('pasnjaci', forma.elements.travnjaci.value || 0);
        forma.querySelectorAll('[data-eko]').forEach(function (c) {
            if (!c.checked) return;
            var ha = forma.querySelector('[data-eko-ha="' + c.dataset.eko + '"]').value;
            p.set('eko[' + c.dataset.eko + ']', ha !== '' ? ha : 100000);
        });
        forma.querySelectorAll('[data-vezana]').forEach(function (el) { if (el.value !== '') p.set('vezana[' + el.dataset.vezana + ']', el.value); });
        return p;
    }
    function spremi() {
        var s = {}; [].forEach.call(forma.elements, function (el, i) { if (el.type === 'checkbox') s[i] = el.checked ? 1 : 0; else if (el.value !== '') s[i] = el.value; });
        try { localStorage.setItem(kljuc, JSON.stringify(s)); } catch (e) {}
    }
    function ucitaj() {
        try { var s = JSON.parse(localStorage.getItem(kljuc) || '{}'); [].forEach.call(forma.elements, function (el, i) { if (!(i in s)) return; if (el.type === 'checkbox') el.checked = !!s[i]; else el.value = s[i]; }); } catch (e) {}
    }
    function prikazi(d) {
        if (!d.redovi.length) { rez.innerHTML = '<div class="lbl">Upišite površine, eko sheme ili grla.</div>' + (d.napomene || []).map(function (n) { return '<div class="lbl mt-2">⚠ ' + esc(n) + '</div>'; }).join(''); return; }
        var h = '<div class="lbl">Okvirno za 2027.</div><div class="big">' + eur(d.ukupno) + '</div><div class="lbl">raspon ' + eur(d.od) + ' – ' + eur(d.do) + (d.po_ha ? ' · prosječno ' + eur(d.po_ha) + '/ha' : '') + '</div>';
        (d.napomene || []).forEach(function (n) { h += '<div class="lbl mt-2">⚠ ' + esc(n) + '</div>'; });
        var zadnja = '';
        h += '<table class="tbl mt-3">';
        d.redovi.forEach(function (r) {
            if (r.skupina !== zadnja) { zadnja = r.skupina; h += '<tr><th colspan="2">' + skupine[r.skupina] + '</th></tr>'; }
            h += '<tr><td>' + esc(r.kod) + ' ' + esc(r.naziv) + '<br><small>' + esc(r.osnova) + (r.napomena ? ' · ' + esc(r.napomena) : '') + '</small></td><td>' + eur(r.iznos) + '</td></tr>';
        });
        rez.innerHTML = h + '</table>';
    }
    function racunaj() {
        clearTimeout(t);
        t = setTimeout(function () {
            spremi();
            fetch(@json(route('alat.potpore')) + '?' + params().toString(), { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
                .then(prikazi)
                .catch(function () { rez.innerHTML = '<div class="lbl">Izračun trenutno nije dostupan, pokušajte ponovno.</div>'; });
        }, 250);
    }
    ucitaj();
    forma.addEventListener('input', racunaj);
    forma.addEventListener('change', racunaj);
    racunaj();
})();
</script>
@endpush
