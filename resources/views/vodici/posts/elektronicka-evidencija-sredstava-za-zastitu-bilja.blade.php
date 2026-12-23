<p>
    Svaki profesionalni korisnik sredstava za zaštitu bilja — poljoprivrednik koji prska svoje ili tuđe
    površine — dužan je voditi evidenciju o svakoj primjeni. Ta obveza postoji godinama, ali se mijenja
    <strong>oblik</strong>: umjesto bilježnice ili papirnatog evidencijskog lista evidencija se mora voditi
    <strong>elektronički i u strojno čitljivom obliku</strong>.
</p>

<h2>Odakle obveza</h2>
<ul>
    <li><strong>Uredba (EZ) br. 1107/2009</strong>, članak 67. — profesionalni korisnici vode evidenciju o sredstvima za zaštitu bilja koja upotrebljavaju.</li>
    <li><strong>Provedbena uredba Komisije (EU) 2023/564</strong> — propisuje sadržaj i format te evidencije, uključujući elektronički i strojno čitljiv oblik.</li>
    <li><strong>Zakon o održivoj uporabi pesticida</strong> (NN 46/2022) — nacionalni okvir za profesionalne korisnike.</li>
</ul>

<h2>Rokovi</h2>
<table class="tbl">
    <tr><th>Od kada</th><th>Što</th></tr>
    <tr><td>1. siječnja 2026.</td><td>Evidencija u elektroničkom i strojno čitljivom obliku postaje obveza.</td></tr>
    <tr><td>do 1. siječnja 2027.</td><td>Prijelazno razdoblje za potpunu prilagodbu novom načinu vođenja evidencije.</td></tr>
</table>
<p>
    Ministarstvo poljoprivrede najavilo je da će elektroničko vođenje evidencije biti omogućeno i kroz
    Fitosanitarni informacijski sustav (FIS) na portalu ePoljoprivreda. Do tada se evidencija može voditi u
    drugim elektroničkim alatima koji omogućuju strojno čitljiv izvoz podataka.
</p>
<p>
    Ministarstvo je objavilo i prijedlog tablice „Evidencija SBZ.xlsx” s popisom usjeva (EPPO kodovi) i fenofaza (BBCH).
    AgroLog izvozi evidenciju izravno u tu tablicu — vidi novost
    <a href="{{ route('novost', 'evidencija-szb-format-ministarstva-2027') }}">Evidencija prskanja u formatu Ministarstva</a>.
</p>

<h2>Što evidencija mora sadržavati</h2>
<p>Za <strong>svaku pojedinačnu primjenu</strong> evidencija mora biti točna, potpuna i ažurna, a uključuje najmanje:</p>
<ul>
    <li>puni <strong>trgovački naziv</strong> sredstva, kako piše na etiketi,</li>
    <li><strong>registracijski broj</strong> (broj rješenja o registraciji) sredstva,</li>
    <li><strong>datum</strong> (i po potrebi vrijeme) primjene,</li>
    <li>primijenjenu <strong>dozu</strong>,</li>
    <li><strong>površinu</strong> i lokaciju — parcelu — na kojoj je sredstvo primijenjeno,</li>
    <li><strong>kulturu</strong> na kojoj je sredstvo primijenjeno.</li>
</ul>
<div class="box-note">
    Najlakše je evidenciju voditi po <strong>ARKOD parcelama</strong>: površina i identifikacija parcele tada su uvijek
    iste kao u zahtjevu za potporu, pa ih ne treba svaki put iznova upisivati.
</div>

<h2>Što se smatra „elektroničkim i strojno čitljivim"</h2>
<p>
    Fotografija ili sken papirnatog lista nije strojno čitljiv zapis. Strojno čitljivi su podaci koje računalo može
    izravno obraditi — npr. zapisi u aplikaciji ili tablici koji se mogu izvesti kao CSV, Excel ili XML. Konačni
    propisani format objavit će nadležno ministarstvo.
</p>

<h2>Koliko dugo čuvati</h2>
<p>
    Uredba 1107/2009 propisuje čuvanje evidencije najmanje <strong>tri godine</strong>. Savjetodavna služba u svojim
    uputama navodi i rok od <strong>pet godina</strong> — za svaki slučaj, čuvaj evidenciju pet godina.
</p>

<h2>Kako to rješava AgroLog</h2>
<p>Sve o tome kako izgleda <a href="{{ route('evidencija.prskanje') }}">evidencija prskanja u AgroLogu</a>, sa snimkama zaslona, imaš na posebnoj stranici. Ukratko:</p>
<ul>
    <li>Prskanja se upisuju po ARKOD parcelama, s nazivom i <strong>registracijskim brojem</strong> sredstva, dozom, kulturom, površinom, datumom i vremenom.</li>
    <li>Registracijski broj se predlaže sam kad ponovno koristiš isto sredstvo.</li>
    <li>Cijela evidencija izvozi se jednim klikom u <strong>CSV</strong> — strojno čitljiv oblik koji se otvara u Excelu.</li>
    <li>Za kontrolu na terenu evidencija se može i ispisati.</li>
</ul>
<p>Uz evidenciju korisni su i <a href="{{ route('alat', 'kalkulator-skropiva') }}">kalkulator škropiva</a> i <a href="{{ route('alat', 'kalkulator-karence') }}">kalkulator karence</a>.</p>

<p class="text-sm text-gray-400">
    Izvori:
    <a href="https://savjetodavna.mps.hr/2026/02/02/obavijest-o-elektronskom-vodenju-evidencije-o-uporabi-sredstava-za-zastitu-bilja/" target="_blank" rel="nofollow noopener">Savjetodavna služba — obavijest o elektroničkom vođenju evidencije</a>;
    <a href="https://gospodarski.hr/rubrike/pitanja-i-odgovori/pravni-savjeti/elektronicko-vodenje-evidencije-upotrebe-pesticida/" target="_blank" rel="nofollow noopener">Gospodarski list</a>;
    <a href="https://narodne-novine.nn.hr/clanci/sluzbeni/2022_04_46_573.html" target="_blank" rel="nofollow noopener">Zakon o održivoj uporabi pesticida (NN 46/2022)</a>;
    Uredba (EZ) 1107/2009, Provedbena uredba (EU) 2023/564. Stanje na dan 13. listopada 2026.
</p>

<h2>Česte pogreške</h2>
<ul>
    <li><strong>Skenirana bilježnica.</strong> Fotografija ili PDF rukom pisane evidencije nije strojno čitljiv zapis.</li>
    <li><strong>Nepotpun upis.</strong> Bez parcele, kulture, doze ili datuma evidencija ne ispunjava svrhu, ma koliko bila „elektronička".</li>
    <li><strong>Upis tek na kraju sezone.</strong> Evidencija se vodi uz rad, a ne naknadno po sjećanju.</li>
    <li><strong>Evidencija samo na jednom računalu bez kopije.</strong> Kvar ili krađa računala znači gubitak godina zapisa.</li>
</ul>

<h2>Česta pitanja</h2>
<h3>Je li Excel tablica dovoljna?</h3>
<p>
    Tablica s uredno popunjenim stupcima strojno je čitljiva. Važno je da sadrži sve propisane podatke i da je
    vodiš redovito. Aplikacija tu pomaže jer ne dopušta da ostane prazno obavezno polje.
</p>
<h3>Kome se evidencija pokazuje?</h3>
<p>
    Fitosanitarnoj i poljoprivrednoj inspekciji pri kontroli, a često je traže i otkupljivači, trgovački lanci i
    certifikacijska tijela.
</p>
<h3>Što ako netko drugi prska umjesto mene?</h3>
<p>
    Evidenciju o primjeni vodi korisnik sredstava, a podaci moraju odgovarati onome što je stvarno primijenjeno. Ako
    radi usluga, traži od izvođača podatke o sredstvu, dozi i datumu i upiši ih.
</p>