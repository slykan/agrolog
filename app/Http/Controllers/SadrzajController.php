<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Javni sadržaj AgroLoga — besplatni alati i vodiči (bez prijave).
 */
class SadrzajController extends Controller
{
    /** Česta pitanja o evidenciji (stranica Novosti + FAQPage JSON-LD). */
    public const PITANJA = [
        ['Tko mora voditi evidenciju prskanja?', 'Svaki profesionalni korisnik sredstava za zaštitu bilja, odnosno poljoprivrednik koji prska svoje ili tuđe površine, mora voditi evidenciju o svakoj primjeni (Uredba (EZ) 1107/2009, čl. 67.). Od 1. siječnja 2026. evidencija se vodi elektronički i u strojno čitljivom obliku, uz prijelazno razdoblje do 1. siječnja 2027.'],
        ['Tko mora voditi evidenciju gnojidbe?', 'Gospodarstva na ranjivim područjima moraju je voditi prema Akcijskom programu zaštite voda od onečišćenja nitratima (NN 95/25). I izvan ranjivih područja evidencija gnojidbe traži se kod kontrola potpora i u certificiranoj proizvodnji.'],
        ['Što se upisuje u evidenciju prskanja?', 'Za svaku primjenu: puni naziv sredstva i registracijski broj, datum primjene, dozu, parcelu i površinu te kulturu. Od 2027. Ministarstvov format traži i EPPO kod kulture i fenofazu (BBCH).'],
        ['Što se upisuje u evidenciju gnojidbe?', 'Gospodarstvo i MIBPG, ARKOD parcelu ili katastarsku česticu, površinu i kulturu, a za svako gnojivo datum, vrstu (formulaciju ili vrstu stajskog gnoja) te količinu po hektaru i ukupno.'],
        ['Koliko dugo se evidencija čuva?', 'Uredba 1107/2009 traži najmanje tri godine, a savjetodavna služba preporučuje pet. U AgroLogu evidencija ostaje spremljena i kad na parceli zamijenite kulturu.'],
        ['Je li AgroLog besplatan?', 'Da. Registracija, evidencija prskanja i gnojidbe, ispis PDF-a i izvoz u Excel su besplatni. AgroLog radi u pregledniku na mobitelu, tabletu i računalu.'],
    ];

    public const ALATI = [
        'kalkulator-potpora' => ['naziv' => 'Kalkulator potpora 2027', 'ico' => '💶', 'opis' => 'Okvirni iznos izravnih plaćanja, eko shema i vezane potpore iz Jedinstvenog zahtjeva po iznosima iz pravilnika za 2027.'],
        'kalkulator-plavog-dizela' => ['naziv' => 'Kalkulator plavog dizela', 'ico' => '⛽', 'opis' => 'Koliko litara plavog dizela pripada za 2027.: upiši hektare po kulturi i broj grla, dobiješ zbroj po normama iz pravilnika.'],
        'kalkulator-skropiva' => ['naziv' => 'Kalkulator škropiva', 'ico' => '💧', 'opis' => 'Koliko sredstva i vode ide u spremnik prskalice i koliko punjenja treba za tvoju površinu.'],
        'kalkulator-gnojiva' => ['naziv' => 'Kalkulator gnojiva', 'ico' => '🌱', 'opis' => 'Iz željenih kg dušika, fosfora ili kalija po hektaru izračunaj koliko KAN-a, UREE ili NPK gnojiva treba.'],
        'kalkulator-karence' => ['naziv' => 'Kalkulator karence', 'ico' => '📅', 'opis' => 'Upiši datum tretiranja i karencu sredstva — dobiješ najraniji dopušteni datum berbe.'],
        'pretvornik-povrsina' => ['naziv' => 'Pretvornik površina', 'ico' => '📐', 'opis' => 'Hektari, ari, m², katastarska jutra i četvorni hvati — preračunaj u svim smjerovima.'],
    ];

    public static function vodici(): array
    {
        return [
            ['slug' => 'agro-gtf-geotagirane-fotografije-parcela', 'title' => 'Agro GTF: kad Agencija traži fotografiju parcele i kako je poslati', 'excerpt' => 'Jeste li dužni fotografirati parcele za potpore, kada stiže zadatak iz Monitoringa, kako se u aplikaciji Agro GTF snima i šalje fotografija, rok i najčešće pogreške.', 'date' => '2026-12-27', 'read' => '6 min'],
            ['slug' => 'jedinstveni-zahtjev-2027-rok-i-priprema', 'title' => 'Jedinstveni zahtjev 2027: rok od 7. siječnja do 17. svibnja i što pripremiti', 'excerpt' => 'Rokovi iz pravilnika za 2027., tko može podnijeti zahtjev (1 ha, 0,5 ha), kako se predaje u AGRONET-u, koje potpore postoje i popis za pripremu, uz radni list s parcelama iz AgroLoga.', 'date' => '2026-12-03', 'read' => '7 min'],
            ['slug' => 'zimsko-prskanje-vocnjaka', 'title' => 'Zimsko (plavo) prskanje voćnjaka: kada, čime i kako', 'excerpt' => 'Termini po fenofazama za jabuku, krušku, breskvu i marelicu, bakreni pripravci i mineralna ulja, uvjeti za prskanje, količina vode s primjerom izračuna i priprema nasada.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'rezidba-jabuke-i-kruske', 'title' => 'Rezidba jabuke i kruške: kada rezati i kako ostaviti pravi broj rodnih pupova', 'excerpt' => 'Osnovni rezovi, razlika između rodnog i lisnog pupa, rezidba mladog stabla i stabla u punoj rodnosti, razlike između jabuke i kruške te najčešće pogreške.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'rezidba-vinove-loze', 'title' => 'Zimska rezidba vinove loze: opterećenje, reznik i lucanj', 'excerpt' => 'Kada rezati, kako iz broja trsova i pupova procijeniti prinos, mješovita rezidba na reznik i lucanj, uzgojni oblici i zaštita od bolesti drva.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'kalendar-zastite-vinove-loze', 'title' => 'Kalendar zaštite vinove loze po fenofazama', 'excerpt' => 'Peronospora, pepelnica i siva plijesan: kada su opasne, pravilo 10-10-10, razmaci tretiranja, antirezistentna strategija i planiranje količine sredstava za sezonu.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'kalendar-zastite-jabuke', 'title' => 'Kalendar zaštite jabuke: krastavost, pepelnica i jabučni savijač', 'excerpt' => 'Zaštita po fenofazama od mirovanja do berbe, Millsova tablica za krastavost, feromonske lovke za savijača i koliko tretiranja ima jedna sezona.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'ozima-psenica-sjetva-gnojidba-zastita', 'title' => 'Ozima pšenica: sjetva, gnojidba dušikom i zaštita od bolesti', 'excerpt' => 'Rok i gustoća sjetve s izračunom kilograma sjemena iz MTZ-a, raspored prihrane dušikom po fenofazama, korovi, bolesti i okvirni kalendar radova.', 'date' => '2026-11-30', 'read' => '7 min'],
            ['slug' => 'uljana-repica-uzgoj', 'title' => 'Uljana repica: sjetva, gnojidba sumporom i dušikom, štetnici', 'excerpt' => 'Rok sjetve i stanje biljke pred zimu, gustoća za hibride, gnojidba dušikom, sumporom i borom, štetnici od nicanja do cvatnje i žetva bez gubitaka.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'kukuruz-sjetva-gnojidba-zastita', 'title' => 'Kukuruz: FAO grupe, gustoća sjetve, prihrana i žetva', 'excerpt' => 'Izbor hibrida po FAO grupi, izračun razmaka zrna u redu, gnojidba i prihrana dušikom, korovi i kukuruzna zlatica te preračun prinosa na standardnu vlagu.', 'date' => '2026-11-30', 'read' => '7 min'],
            ['slug' => 'soja-uzgoj-i-inokulacija', 'title' => 'Soja: inokulacija sjemena, sjetva i gnojidba', 'excerpt' => 'Zašto i kako cijepiti sjeme kvržičnim bakterijama, grupe zriobe, izračun sjemena po hektaru, skromna gnojidba dušikom, korovi, bolesti i žetva.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'suncokret-uzgoj', 'title' => 'Suncokret: hibridi, sklop, gnojidba i bolesti', 'excerpt' => 'Plodored kao glavna mjera, izbor hibrida i tolerantnost na herbicide, gustoća sjetve s izračunom, bor, bolesti i žetva.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'plodored-zasto-i-kako', 'title' => 'Plodored: zašto djeluje i kako ga složiti', 'excerpt' => 'Skupine kultura, preporučeni razmaci za pšenicu, kukuruz, soju, suncokret i repicu, kombinacije koje treba izbjegavati i primjer četveropoljnog plodoreda.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'arkod-i-jedinstveni-zahtjev', 'title' => 'ARKOD i jedinstveni zahtjev: kako održavati parcele i izbjeći umanjenja', 'excerpt' => 'Što je ARKOD parcela i po čemu se razlikuje od katastarske čestice, kada prijaviti promjene, godišnji ciklus jedinstvenog zahtjeva, satelitski monitoring i česte pogreške.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'bbch-fenofaze-sto-su-i-kako-ih-upisati', 'title' => 'BBCH fenofaze: kako čitati ljestvicu i upisati fazu u evidenciju', 'excerpt' => 'Kako je složen BBCH kod, najvažnije faze za žitarice, kukuruz, vinovu lozu, jabuku i uljarice te zašto se od 2027. faza upisuje u evidenciju prskanja.', 'date' => '2026-11-30', 'azurirano' => '2026-12-23', 'read' => '5 min'],
            ['slug' => 'kalcizacija-kiselih-tala', 'title' => 'Kalcizacija kiselih tala: koliko vapna i kada', 'excerpt' => 'Kako iz nalaza pH znati treba li kalcizacija, optimalni pH za kulture, materijali (vapnenac, dolomit, saturacijski mulj), izračun količine i isplativost.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'stajski-gnoj-i-gnojovka-hraniva', 'title' => 'Stajski gnoj i gnojovka: koliko hraniva daju i koliko smije po hektaru', 'excerpt' => 'Sadržaj dušika, fosfora i kalija u gnoju i gnojovci, iskoristivost dušika, izračun do granice od 170 kg N/ha, smanjenje gubitaka i vrijednost gnoja u eurima.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'otpornost-na-pesticide-izmjena-djelatnih-tvari', 'title' => 'Otpornost na sredstva za zaštitu bilja: FRAC, IRAC i HRAC skupine', 'excerpt' => 'Kako nastaje otpornost gljiva, kukaca i korova, gdje je danas problem, kako je prepoznati i kako složiti program zaštite s izmjenom skupina djelatnih tvari.', 'date' => '2026-11-30', 'read' => '6 min'],
            ['slug' => 'zastita-vocnjaka-od-proljetnog-mraza', 'title' => 'Zaštita voćnjaka od proljetnog mraza: kritične temperature i mjere', 'excerpt' => 'Radijacijski i advekcijski mraz, kritične temperature po fenofazama, orošavanje s izračunom vode, vjetrenjače i grijači te procjena štete nakon mraza.', 'date' => '2026-11-30', 'read' => '7 min'],
            ['slug' => 'pregled-prskalice-svake-tri-godine', 'title' => 'Pregled prskalice: svake tri godine u ovlaštenu ispitnu stanicu', 'excerpt' => 'Koji strojevi moraju na pregled, rokovi za nove i rabljene prskalice, izuzeća za leđne prskalice, kako pripremiti stroj i što se provjerava prema HRN EN ISO 16122.', 'date' => '2026-10-26', 'azurirano' => '2026-12-23', 'read' => '5 min'],
            ['slug' => 'kalibracija-prskalice-korak-po-korak', 'title' => 'Kalibracija prskalice korak po korak: koliko litara po hektaru', 'excerpt' => 'Izmjeri brzinu i protok sapnica i izračunaj stvarni utrošak vode po hektaru. Formula s primjerima za ratarske prskalice i atomizere u voćnjaku i vinogradu.', 'date' => '2026-10-26', 'azurirano' => '2026-12-23', 'read' => '6 min'],
            ['slug' => 'izobrazba-za-pesticide-obnova-znanja', 'title' => 'Izobrazba za primjenu pesticida: ispit, potvrda i obnova svakih 5 godina', 'excerpt' => 'Tko mora imati izobrazbu, kako izgledaju osnovni i dopunski modul i ispit, što je potvrda u FIS-u i kako na vrijeme obnoviti znanje.', 'date' => '2026-10-26', 'azurirano' => '2026-12-23', 'read' => '5 min'],
            ['slug' => 'zastita-pcela-pri-prskanju', 'title' => 'Zaštita pčela pri prskanju: cvatnja, obavijest pčelarima i dobra praksa', 'excerpt' => 'Zabrana sredstava opasnih za pčele u cvatnji, obavještavanje pčelara, košnja cvatućeg pokrova u nasadima i praktični savjeti kako izbjeći trovanje pčela.', 'date' => '2026-10-26', 'azurirano' => '2026-12-23', 'read' => '5 min'],
            ['slug' => 'nitrati-ranjiva-podrucja-zabrana-gnojidbe', 'title' => 'Nitrati i ranjiva područja: kada je gnojidba zabranjena i koliko dušika smije', 'excerpt' => 'Razdoblja zabrane za gnojnicu i gnojovku, udaljenosti od voda, granica od 170 kg N/ha iz stajskog gnoja, najveće količine dušika po kulturi i skladištenje gnoja (NN 95/25).', 'date' => '2026-10-26', 'azurirano' => '2026-12-23', 'read' => '7 min'],
            ['slug' => 'evidencija-gnojidbe-sto-upisati', 'title' => 'Evidencija gnojidbe: što upisati i kako je voditi', 'excerpt' => 'Podaci koje evidencija gnojidbe mora sadržavati prema Akcijskom programu, primjer izračuna kilograma dušika po hektaru i savjeti za urednu evidenciju.', 'date' => '2026-10-26', 'azurirano' => '2026-12-23', 'read' => '5 min'],
            ['slug' => 'analiza-tla-uzimanje-uzorka', 'title' => 'Analiza tla: kako pravilno uzeti uzorak i čitati nalaz', 'excerpt' => 'Kada i na kojoj dubini uzorkovati, koliko poduzoraka uzeti, kako označiti uzorak i što znače pH, humus, fosfor i kalij u nalazu.', 'date' => '2026-10-26', 'azurirano' => '2026-12-23', 'read' => '6 min'],
            ['slug' => 'skladistenje-pesticida-i-ambalaza', 'title' => 'Skladištenje sredstava za zaštitu bilja, ostaci škropiva i prazna ambalaža', 'excerpt' => 'Kako čuvati pesticide na gospodarstvu, gdje pripremati škropivo, zaštitni pojas uz vode, što s ostacima u prskalici i kako zbrinuti praznu ambalažu.', 'date' => '2026-10-26', 'azurirano' => '2026-12-23', 'read' => '6 min'],
            ['slug' => 'elektronicka-evidencija-sredstava-za-zastitu-bilja', 'title' => 'Elektronička evidencija sredstava za zaštitu bilja: što se mijenja 2026. i 2027.', 'excerpt' => 'Profesionalni korisnici sredstava za zaštitu bilja evidenciju moraju voditi elektronički i u strojno čitljivom obliku. Što mora pisati u evidenciji i do kada se treba prilagoditi.', 'date' => '2026-10-13', 'azurirano' => '2026-12-23', 'read' => '6 min'],
            ['slug' => 'kako-izracunati-skropivo-za-prskalicu', 'title' => 'Kako izračunati sredstvo i vodu za prskalicu', 'excerpt' => 'Doza po hektaru, utrošak vode i volumen spremnika — formula korak po korak, s primjerima za ratare, voćare i vinogradare.', 'date' => '2026-10-13', 'azurirano' => '2026-12-23', 'read' => '5 min'],
            ['slug' => 'karenca-sto-je-i-kako-je-racunati', 'title' => 'Karenca: što je, kako se računa i zašto je važna', 'excerpt' => 'Karenca je najkraće vrijeme od zadnjeg tretiranja do berbe. Gdje je pronaći, kako je izračunati i što ako se tretira više puta.', 'date' => '2026-10-13', 'azurirano' => '2026-12-23', 'read' => '4 min'],
            ['slug' => 'gnojidba-dusikom-kan-urea-npk-izracun', 'title' => 'Gnojidba dušikom: kako iz kg hraniva izračunati KAN, UREU ili NPK', 'excerpt' => 'Preporuke gnojidbe izražene su u kg čistog hraniva po hektaru. Kako ih pretvoriti u vreće gnojiva i na što paziti u ranjivim područjima.', 'date' => '2026-10-13', 'azurirano' => '2026-12-23', 'read' => '6 min'],
        ];
    }

    /**
     * Novosti o propisima i potporama koje Google smije indeksirati. Ostale novosti opisuju mogućnosti
     * aplikacije (kratke, za korisnike), pa su noindex i nisu u sitemapu (AdSense: low value content).
     */
    public const NOVOSTI_INDEKS = [
        'secerna-repa-potpora-2026-2027',
        'povrce-novi-program-potpora-2027',
        'evidencija-szb-format-ministarstva-2027',
    ];

    public static function novostIndeksira(string $slug): bool
    {
        return in_array($slug, self::NOVOSTI_INDEKS, true);
    }

    /** Novosti o AgroLogu i propisima, najnovija prva (prva se ističe na naslovnici). */
    public static function novosti(): array
    {
        return [
            ['slug' => 'analiza-tla-podsjetnik', 'title' => 'Analiza tla u AgroLogu: datum, rezultati i podsjetnik prije isteka', 'kratko' => 'Analiza tla s podsjetnikom', 'opis' => 'Uz svaku parcelu upišite datum i rezultate zadnje analize tla, a AgroLog vas 90 dana prije isteka roka od četiri godine podsjeti u zvonu, na mobitelu i u kalendaru.', 'excerpt' => 'Novi gumb 🧪 na svakoj parceli: datum zadnje analize, rezultati (pH, humus, P₂O₅, K₂O, dušik, CaCO₃) s okvirnom ocjenom, jedan uzorak za više parcela i podsjetnik 90 dana prije isteka.', 'date' => '2027-01-01', 'read' => '2 min'],
            ['slug' => 'preporuke-savjetodavne-po-zupaniji', 'title' => 'Preporuke Savjetodavne službe za vašu županiju, odmah na mobitelu', 'kratko' => 'Preporuke Savjetodavne po županiji', 'opis' => 'AgroLog prati preporuke za zaštitu bilja Savjetodavne službe i šalje obavijest kad izađe preporuka za županiju u kojoj imate parcele i za ono što uzgajate.', 'excerpt' => 'Nove preporuke za zaštitu bilja sa savjetodavna.mps.hr stižu kao obavijest na mobitel, samo za vašu županiju i vaše kulture, a sve su na novoj stranici Preporuke Savjetodavne.', 'date' => '2027-01-01', 'read' => '2 min'],
            ['slug' => 'procjena-potpora-2027', 'title' => 'Procjena potpora 2027: koliko donosi vaš Jedinstveni zahtjev', 'kratko' => 'Procjena potpora iz vaših parcela', 'opis' => 'AgroLog iz parcela, kultura, eko shema i grla izračuna okvirne potpore za 2027. po iznosima iz pravilnika, s rasponom od najmanjeg do najvećeg mogućeg iznosa.', 'excerpt' => 'Nova stranica Procjena potpora: osnovna i preraspodijeljena potpora, mladi poljoprivrednici, eko sheme, povrće, voće, šećerna repa, proteinski usjevi, stoka i ANC iz vaših podataka, uz besplatni kalkulator bez prijave.', 'date' => '2026-12-30', 'read' => '2 min'],
            ['slug' => 'plavi-dizel-kvota-i-potrosnja', 'title' => 'Plavi dizel u AgroLogu: koliko vam pripada i koliko je ostalo', 'kratko' => 'Plavi dizel: kvota i potrošnja', 'opis' => 'AgroLog iz vaših parcela izračuna koliko plavog dizela pripada za 2027., zbraja točenja iz evidencije goriva i javlja kad potrošite 80 % i 90 % kvote.', 'excerpt' => 'Nova stranica Plavi dizel: izračun litara iz parcela i stoke po normama iz pravilnika, odobrena količina s kartice, potrošnja iz evidencije goriva, usklađenje s karticom i obavijest na 80 % i 90 %. Uz to besplatni kalkulator bez prijave.', 'date' => '2026-12-30', 'read' => '2 min'],
            ['slug' => 'agrolog-za-iphone-app-store', 'title' => 'AgroLog za iPhone: aplikacija je na App Storeu', 'kratko' => 'AgroLog za iPhone na App Storeu', 'opis' => 'AgroLog aplikacija za iPhone besplatno je dostupna na App Storeu: donja traka, Na parceli sam, prijava Appleom i obavijesti na mobitel.', 'excerpt' => 'Besplatna AgroLog aplikacija za iPhone: brzi unos s donje trake, Na parceli sam po GPS-u, prijava Appleom ili Googleom i obavijesti o karenci, vremenu i NDVI-ju.', 'date' => '2026-12-22', 'read' => '1 min'],
            ['slug' => 'ndvi-sa-satelita-stanje-usjeva', 'title' => 'NDVI sa satelita: koliko je usjev zelen, bez obilaska polja', 'kratko' => 'NDVI sa satelita za svaku parcelu', 'opis' => 'AgroLog svake noći preuzme snimke satelita Sentinel-2 i za svaku parcelu pokaže NDVI, obojanu snimku polja, usporedbu s prošlom godinom i upozorenje na nagli pad.', 'excerpt' => 'Novo: stanje vegetacije sa satelita Sentinel-2 za sve parcele. Obojana snimka na karti, graf kroz godinu, usporedba s lani i obavijest kad vegetacija naglo padne. Besplatno.', 'date' => '2026-12-22', 'read' => '2 min'],
            ['slug' => 'na-parceli-sam-brzi-unos-po-lokaciji', 'title' => 'Na parceli sam: AgroLog po lokaciji prepozna parcelu i otvori unos', 'kratko' => 'Na parceli sam: brzi unos po lokaciji', 'opis' => 'Na mobitelu kliknite Na parceli sam: AgroLog prepozna parcelu, otvori prskanje, gnojidbu, rad ili berbu, ponovi zadnje prskanje i pokaže smijete li sada prskati.', 'excerpt' => 'Novo na mobitelu: prepoznavanje parcele po GPS-u, brzi unos s već odabranom parcelom, gumb Ponovi zadnje prskanje, trenutni vjetar i kiša za prskanje te karenca na parceli.', 'date' => '2026-12-18', 'read' => '2 min'],
            ['slug' => 'eko-sheme-obveze-i-dokumenti', 'title' => 'Eko sheme: obveze, provjere iz evidencije i dokumenti za Agenciju', 'kratko' => 'Eko sheme na jednom mjestu', 'opis' => 'Označite eko sheme iz Jedinstvenog zahtjeva i dobijte obveze, provjere iz svoje evidencije i popis dokumenata za Agenciju do 31.12.', 'excerpt' => 'Nova stranica Eko sheme: obveze iz Lista A, provjera udjela leguminoza, stajskog gnoja, oranja i gnojiva u trajnim nasadima te popis dokumenata s kvačicama za Agenciju.', 'date' => '2026-12-16', 'read' => '2 min'],
            ['slug' => 'uvoz-parcela-iz-jedinstvenog-zahtjeva', 'title' => 'Sve parcele odjednom: uvoz iz Jedinstvenog zahtjeva (PDF)', 'kratko' => 'Uvoz parcela iz Jedinstvenog zahtjeva', 'opis' => 'Preuzmite PDF zahtjeva iz AGRONET-a, učitajte ga u AgroLog i sve ARKOD parcele dodajte jednim klikom, s nazivom i površinom.', 'excerpt' => 'Više ne morate upisivati parcele jednu po jednu: AgroLog pročita sve ARKOD parcele iz predispisa Jedinstvenog zahtjeva, pokaže pregled i uveze ih odjednom. PDF se odmah briše.', 'date' => '2026-12-16', 'read' => '2 min'],
            ['slug' => 'secerna-repa-potpora-2026-2027', 'title' => 'Šećerna repa: veća potpora po hektaru i obvezna isporuka na preradu od 2027.', 'kratko' => 'Nova potpora za šećernu repu', 'opis' => 'Za 2026. i 2027. potpora raste na 720, 620 i 120 €/ha po razredima površine, a za 2027. cijeli urod mora ići šećerani, uz ugovor i potvrdu o preuzimanju.', 'excerpt' => 'Izmjene Pravilnika u NN 143/26: ukupno 2 milijuna eura godišnje, novi iznosi po hektaru za 2026. i 2027. i obveza isporuke cijele količine repe u preradu za potporu za 2027.', 'date' => '2026-12-14', 'read' => '2 min'],
            ['slug' => 'povrce-novi-program-potpora-2027', 'title' => 'Povrće: novi program potpora od 2027. i prvi natječaj od 8 milijuna eura', 'kratko' => 'Novi program potpora za voće i povrće', 'opis' => 'Ministarstvo najavljuje trogodišnji program za skladišta, preradu, plastenike i staklenike, s prvim natječajem od 8 milijuna eura u prvom tromjesečju 2027.', 'excerpt' => 'Na 10. konferenciji Hrvatsko povrće najavljen je novi nacionalni program potpore sektoru voća i povrća od 2027., uz poziv proizvođačima na udruživanje u proizvođačke organizacije.', 'date' => '2026-12-14', 'read' => '2 min'],
            ['slug' => 'priprema-za-jedinstveni-zahtjev', 'title' => 'Priprema za Jedinstveni zahtjev 2027: radni list s vašim parcelama', 'kratko' => 'Priprema za Jedinstveni zahtjev', 'opis' => 'Jednim klikom popis svih ARKOD parcela s površinom i kulturom za prepisivanje u AGRONET, uz upozorenja što treba srediti prije roka.', 'excerpt' => 'Jedinstveni zahtjev za 2027. podnosi se od 7. siječnja do 17. svibnja. AgroLog složi radni list s parcelama, kulturama, provjerama i podsjetnicima za ispis ili PDF.', 'date' => '2026-12-03', 'read' => '2 min'],
            ['slug' => 'trznica-kupujmo-hrvatsko', 'title' => 'Tržnica i Gospodarstva: kupujmo hrvatsko, izravno od proizvođača', 'kratko' => 'Tržnica domaćih proizvoda', 'opis' => 'Gospodarstva se besplatno predstave s opisom, slikom, kontaktom i lokacijom, a proizvode stave na Tržnicu s cijenom. Kupac vidi tko prodaje i javi se izravno.', 'excerpt' => 'Novi javni popis gospodarstava i Tržnica s oglasima za med, voće, povrće, vino, ulje i drugo. Podržimo domaće, uživajmo lokalno, vjerujmo u naše ljude.', 'date' => '2026-11-09', 'read' => '2 min'],
            ['slug' => 'preporuke-savjetnika', 'title' => 'Preporuke savjetnika: od agronomove poruke do zapisa u evidenciji', 'kratko' => 'Preporuke od agronoma, izravno u evidenciju', 'opis' => 'Agronom šalje preporuku za prskanje ili gnojidbu svim klijentima s tom kulturom. Gospodarstvo odgovara, a kad obavi posao, popunjen zapis samo provjeri i spremi.', 'excerpt' => 'Preporuka za prskanje ili gnojidbu s provjerom u registru FIS-a, odgovor gospodarstva i popunjen unos u evidenciju kad je posao obavljen.', 'date' => '2026-11-06', 'read' => '2 min'],
            ['slug' => 'berba-i-trajni-nasadi', 'title' => 'Berba, žetva i trajni nasadi: AgroLog i za voćnjake i vinograde', 'kratko' => 'Berba i trajni nasadi', 'opis' => 'Upisujte svaku berbu s količinom i cijenom, uz upozorenje ako karenca nije prošla. Voćnjak, vinograd i maslinik sada ostaju na parceli iz godine u godinu.', 'excerpt' => 'Nova aktivnost Berba i žetva s provjerom karence i prihodom u Troškovima te trajni nasadi sa sortom, godinom sadnje i troškovima po godinama.', 'date' => '2026-11-06', 'read' => '2 min'],
            ['slug' => 'savjetnik-pristup', 'title' => 'Pozovite savjetnika: zajednička evidencija s agronomom ili zadrugom', 'kratko' => 'Pristup savjetniku', 'opis' => 'Pozovite savjetnika e-mailom da vidi ili vodi vašu evidenciju. Svaka njegova izmjena bilježi se, a pristup ukidate jednim klikom.', 'excerpt' => 'Gospodarstvo sada može pozvati savjetnika, agronoma ili zadrugu: samo pregled ili pregled i unos, s poviješću svih izmjena. Savjetnik vidi sve svoje klijente na jednom mjestu.', 'date' => '2026-11-05', 'read' => '2 min'],
            ['slug' => 'troskovi-po-parceli', 'title' => 'Troškovi: koliko vas stoji hektar svake kulture', 'kratko' => 'Troškovi po parceli i hektaru', 'opis' => 'Iz cijena nabave na skladištu i evidencije prskanja i gnojidbe AgroLog izračuna trošak zaštite i gnojidbe po parceli i po hektaru, s nabavom po mjesecima.', 'excerpt' => 'Nova stranica Troškovi: nabava sredstava i gnojiva po mjesecima i vrsti te trošak zaštite bilja i gnojidbe po parceli, kulturi i hektaru, izračunat iz skladišta i evidencije.', 'date' => '2026-11-05', 'read' => '2 min'],
            ['slug' => 'mehanizacija-rokovi-i-podsjetnici', 'title' => 'Mehanizacija: registracije, osiguranja i servisi s podsjetnikom mailom', 'kratko' => 'Mehanizacija i podsjetnici', 'opis' => 'Upišite traktore, priključke i vozila te do kada vrijedi registracija, osiguranje, servis ili pregled prskalice. AgroLog vas podsjeti mailom prije isteka.', 'excerpt' => 'Nova Mehanizacija: rokovi za registraciju, tehnički pregled, osiguranje, servis i pregled prskalice, s podsjetnikom mailom prije isteka i servisnom knjigom. Usput: skladište sada može imati više lokacija.', 'date' => '2026-11-05', 'read' => '3 min'],
            ['slug' => 'skladiste-sredstava-i-gnojiva', 'title' => 'Skladište: AgroLog sam oduzima što ste poprskali i pognojili', 'kratko' => 'Skladište sredstava i gnojiva', 'opis' => 'Upišite nabavu sredstava i gnojiva, a potrošnju iz prskanja i gnojidbe AgroLog oduzima sam. Uz upozorenje kad je nečega malo. Neobavezno: počinje kad dodate prvo skladište.', 'excerpt' => 'Novo neobavezno skladište: unesete nabavu, a AgroLog iz evidencije prskanja i gnojidbe sam računa potrošnju (doza × površina) i pokazuje stanje, vrijednost zalihe i što je pri kraju. Može više skladišta.', 'date' => '2026-11-05', 'read' => '3 min'],
            ['slug' => 'prognoza-i-dani-za-prskanje', 'title' => 'Prognoza za vaše parcele i dani povoljni za prskanje', 'kratko' => 'Prognoza i dani za prskanje', 'opis' => 'Na početnoj stranici je prognoza za 5 dana za područje vaših parcela, s oznakom koji su dani povoljni za prskanje — vjetar, kiša, mraz i temperatura.', 'excerpt' => 'AgroLog sada na početnoj stranici prikazuje prognozu za pet dana točno za područje vaših parcela i za svaki dan označi je li povoljan za prskanje: bez jačeg vjetra, kiše i mraza, na temperaturi od 5 do 30 °C. Usput: brži unos kultura s popisom najčešćih kultura.', 'date' => '2026-11-04', 'read' => '3 min'],
            ['slug' => 'arkod-parcele-na-karti', 'title' => 'ARKOD parcele na karti: upišite broj, AgroLog pronađe parcelu i površinu', 'kratko' => 'Parcele na karti iz ARKOD-a', 'opis' => 'Upišite ARKOD broj i parcela se odmah pokaže na satelitskoj karti, sa službenom površinom iz ARKOD-a. Na početnoj stranici je karta svih vaših parcela.', 'excerpt' => 'Pri unosu nove parcele dovoljno je upisati ARKOD broj: AgroLog je pronađe u javnom ARKOD-u, pokaže na satelitskoj karti i preuzme službenu površinu. Uz svaku parcelu je ikona karte, a na početnoj stranici karta svih vaših parcela.', 'date' => '2026-11-04', 'read' => '3 min'],
            ['slug' => 'sredstva-iz-registra-fis', 'title' => 'Sredstva za zaštitu bilja iz registra FIS-a i automatski registracijski broj', 'kratko' => 'Sredstva iz registra FIS-a', 'opis' => 'Pri unosu prskanja AgroLog nudi sva registrirana sredstva iz FIS-a i sam upisuje registracijski broj.', 'excerpt' => 'U evidenciji prskanja AgroLog sada nudi sva sredstva registrirana u Hrvatskoj (registar FIS-a Ministarstva) i sam upisuje registracijski broj. Upozorava i kad registracija sredstva nije aktivna.', 'date' => '2026-11-04', 'read' => '3 min'],
            ['slug' => 'gnojidba-kg-dusika-i-granica-170', 'title' => 'Gnojidba: kilogrami dušika po hektaru i granica od 170 kg N/ha', 'kratko' => 'Izračun dušika u gnojidbi', 'opis' => 'Odaberite gnojivo s popisa i AgroLog izračuna kg dušika po hektaru te prati granicu od 170 kg N/ha iz stajskog gnoja.', 'excerpt' => 'Evidencija gnojidbe sada zna sastav uobičajenih gnojiva (KAN, UREA, NPK, MAP, DAP, stajski gnoj, gnojovka…), sama računa kilograme dušika po hektaru i upozorava kad dušik iz stajskog gnoja prijeđe 170 kg N/ha.', 'date' => '2026-11-04', 'read' => '4 min'],
            ['slug' => 'evidencija-szb-format-ministarstva-2027', 'title' => 'Evidencija prskanja u formatu Ministarstva: AgroLog je spreman za 2027.', 'kratko' => 'Evidencija SZB u formatu Ministarstva za 2027.', 'opis' => 'EPPO kod uz svaku kulturu, fenofaza (BBCH) pri prskanju i izvoz evidencije izravno u Ministarstvovu Excel tablicu — obvezni format od 1.1.2027.', 'excerpt' => 'Od 1. siječnja 2027. evidencija o uporabi sredstava za zaštitu bilja vodi se u propisanom elektroničkom formatu. AgroLog sada bilježi EPPO kod, fenofazu (BBCH), vrstu uporabe i sustav proizvodnje te izvozi evidenciju izravno u Ministarstvovu Excel tablicu.', 'date' => '2026-11-04', 'read' => '4 min'],
        ];
    }

    public function novostiIndex(\Illuminate\Http\Request $request): View
    {
        $sve = collect(self::novosti());
        $str = max(1, (int) $request->query('page', 1));
        $novosti = new \Illuminate\Pagination\LengthAwarePaginator($sve->forPage($str, 10)->values(), $sve->count(), 10, $str, ['path' => route('novosti')]);
        abort_if($str > 1 && $novosti->isEmpty(), 404);

        return view('novosti.index', ['novosti' => $novosti, 'pitanja' => self::PITANJA]);
    }

    public function novost(string $slug): View
    {
        $n = collect(self::novosti())->firstWhere('slug', $slug);
        abort_unless($n && view()->exists('novosti.posts.'.$slug), 404);

        return view('novosti.show', ['n' => $n, 'ostali' => collect(self::novosti())->where('slug', '!=', $slug)->values()->all()]);
    }

    public function alati(): View
    {
        return view('alati.index', ['alati' => self::ALATI]);
    }

    public function alat(string $slug): View
    {
        abort_unless(isset(self::ALATI[$slug]) && view()->exists('alati.'.$slug), 404);

        return view('alati.'.$slug, ['alat' => self::ALATI[$slug], 'ostali' => array_diff_key(self::ALATI, [$slug => true])]);
    }

    /** Javni kalkulator potpora: isti izračun kao u aplikaciji (App\Support\Potpore). */
    public function potporeIzracun(\Illuminate\Http\Request $r): \Illuminate\Http\JsonResponse
    {
        $d = $r->validate([
            'oranice' => 'nullable|numeric|min:0|max:100000', 'trajni' => 'nullable|numeric|min:0|max:100000', 'travnjaci' => 'nullable|numeric|min:0|max:100000',
            'pasnjaci' => 'nullable|numeric|min:0|max:100000', 'prava' => 'nullable|numeric|min:0|max:100000', 'mladi' => 'nullable|boolean',
            'vezana' => 'nullable|array', 'vezana.*' => 'nullable|numeric|min:0|max:1000000',
            'eko' => 'nullable|array', 'eko.*' => 'nullable|numeric|min:0|max:100000',
            'eca' => 'nullable|boolean', 'ranjivo' => 'nullable|boolean', 'tvpv_zona' => 'nullable|in:kontinentalna,brdsko,mediteranska',
            'anc_zona' => 'nullable|in:gpp,zpo,ppo', 'anc_ha' => 'nullable|numeric|min:0|max:100000',
        ]);
        $d['vezana'] = array_intersect_key($d['vezana'] ?? [], \App\Support\Potpore::VEZANA);
        $d['eko'] = array_intersect_key($d['eko'] ?? [], \App\Support\Potpore::EKO);
        $d['mladi'] = $r->boolean('mladi');
        $d['eca'] = $r->boolean('eca');
        $d['ranjivo'] = $r->boolean('ranjivo');

        return response()->json(\App\Support\Potpore::izracun($d));
    }

    /** Slika za dijeljenje (og:image) vodiča, novosti ili alata; izrađuje se jednom i čuva u storage/app/og. */
    public function ogSlika(string $vrsta, string $slug)
    {
        $putanja = \App\Support\OgSlika::putanja($vrsta, $slug);
        abort_unless($putanja, 404);

        return response()->file($putanja, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=604800']);
    }

    public function vodiciIndex(): View
    {
        return view('vodici.index', ['vodici' => self::vodici()]);
    }

    public function vodic(string $slug): View
    {
        $v = collect(self::vodici())->firstWhere('slug', $slug);
        abort_unless($v && view()->exists('vodici.posts.'.$slug), 404);

        return view('vodici.show', ['v' => $v, 'ostali' => collect(self::vodici())->where('slug', '!=', $slug)->values()->all()]);
    }
}
