<?php

use App\Support\FisRegistar;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('szb:registar', function () {
    try {
        $this->info('Sredstava u registru: ' . FisRegistar::sinkroniziraj());
    } catch (\Throwable $e) {
        $this->error($e->getMessage());   // postojeći registar ostaje
        return 1;
    }
})->purpose('Preuzmi registar sredstava za zaštitu bilja iz FIS-a');

Schedule::command('szb:registar')->weeklyOn(1, '04:30');

Artisan::command('szb:detalji {--najvise=60 : koliko ostalih aktivnih sredstava iz registra osvježiti}', function () {
    // detalji registracije (kulture, karenca, broj tretmana) za sredstva iz evidencije zadnjih 150 dana
    $nazivi = \App\Models\Prskanje::where('datum_tretiranja', '>=', now()->subDays(150)->toDateString())->whereNotNull('trgovacki_naziv_sredstva')->distinct()->pluck('trgovacki_naziv_sredstva');
    $n = 0;
    foreach ($nazivi as $naziv) {
        $s = \App\Models\SzbSredstvo::poNazivu($naziv);
        if ($s && (! $s->detalji_at || $s->detalji_at->lt(now()->subDays(25))) && \App\Support\ProvjeraSzb::detalji($s) !== null) { $n++; usleep(300000); }
    }
    // ostala aktivna sredstva (najprije ona bez detalja, pa najstarija): za prijedloge "registrirano za odabranu kulturu"
    $ostala = \App\Models\SzbSredstvo::where('aktivno', true)
        ->where(fn ($q) => $q->whereNull('detalji_at')->orWhere('detalji_at', '<', now()->subDays(25)))
        ->orderByRaw('detalji_at IS NOT NULL')->orderBy('detalji_at')->limit(max(0, (int) $this->option('najvise')))->get();
    foreach ($ostala as $s) {
        if (\Illuminate\Support\Facades\Cache::has('fis-nedostupan')) {
            break;
        }
        if (\App\Support\ProvjeraSzb::detalji($s) !== null && $s->detalji_at?->gt(now()->subMinute())) { $n++; }
        usleep(300000);
    }
    $this->info("Osvježeno sredstava: $n");
})->purpose('Dohvati iz FIS-a detalje registracije za sredstva iz evidencije i dio ostalih iz registra');

Schedule::command('szb:detalji')->dailyAt('05:00');

Artisan::command('mehanizacija:podsjetnici', function () {
    $this->info('Poslano podsjetnika: ' . \App\Support\Mehanizacija::posaljiPodsjetnike());
})->purpose('Pošalji mailom podsjetnike na rokove mehanizacije (registracija, osiguranje, servis...)');

Schedule::command('mehanizacija:podsjetnici')->dailyAt('07:00');

Artisan::command('push:upozorenja', function () {
    $this->info('Poslano korisnicima: ' . \App\Support\PushUpozorenja::posalji());
})->purpose('Push obavijest o novim stavkama iz zvona: karence i skladište');

Schedule::command('push:upozorenja')->dailyAt('07:30');

// Primjeri oglasa za naslovnicu ("Izdvajamo proizvode") na prezentaciji jednog korisnika; --obrisi ih makne (po nazivu)
Artisan::command('trznica:primjeri {email} {--obrisi}', function (string $email) {
    $primjeri = [
        ['Bagremov med', 'Med', 9.50, 'staklenka', 'Domaći bagremov med, staklenka 900 g.'],
        ['Jabuke Idared', 'Jabuke', 1.20, 'kg', 'Jabuke iz vlastitog voćnjaka, ručno brane.'],
        ['Graševina 2025.', 'Vino', 7.00, 'boca', 'Suha graševina, boca 0,75 L.'],
        ['Domaća jaja', 'Jaja', 0.35, 'kom', 'Jaja kokoši s ispaše.'],
        ['Ekstra djevičansko maslinovo ulje', 'Maslinovo ulje', 16.00, 'L', 'Hladno prešano, berba 2025.'],
        ['Kravlji sir', 'Mlijeko i sir', 8.00, 'kg', 'Svježi domaći sir.'],
        ['Krumpir', 'Povrće', 0.80, 'kg', 'Mladi krumpir, pakiranje po 10 kg.'],
        ['Šljivovica', 'Rakija i likeri', 15.00, 'boca', 'Domaća šljivovica, boca 0,5 L.'],
    ];
    $user = \App\Models\User::where('email', $email)->first();
    $prez = $user ? \App\Models\Prezentacija::where('user_id', $user->id)->first() : null;
    if (! $prez) {
        $this->error('Korisnik nema prezentaciju gospodarstva (Profil → Predstavite gospodarstvo).');
        return 1;
    }
    $nazivi = array_column($primjeri, 0);
    if ($this->option('obrisi')) {
        $n = 0;
        foreach (\App\Models\Proizvod::where('prezentacija_id', $prez->id)->whereIn('naziv', $nazivi)->get() as $p) {
            \App\Models\Prezentacija::obrisiSliku($p->slika);
            $p->delete();
            $n++;
        }
        $this->info("Obrisano primjera: $n");
        return 0;
    }
    $n = 0;
    foreach ($primjeri as [$naziv, $vrsta, $cijena, $jedinica, $opis]) {
        $p = \App\Models\Proizvod::firstOrCreate(['prezentacija_id' => $prez->id, 'naziv' => $naziv],
            ['vrsta' => $vrsta, 'cijena' => $cijena, 'jedinica' => $jedinica, 'opis' => $opis, 'dostupno' => true]);
        $n += $p->wasRecentlyCreated ? 1 : 0;
    }
    $this->info("Dodano primjera: $n (prezentacija: {$prez->naziv}, " . ($prez->jeJavna() ? 'javna' : 'NIJE javna: ' . $prez->status() . ', proizvodi se neće vidjeti') . ')');
})->purpose('Dodaj (ili --obrisi) 8 primjera proizvoda na Tržnici za korisnika');

Artisan::command('kalendar:jutro', function () {
    $this->info('Poslano korisnicima: ' . \App\Support\KalendarObavijesti::jutro());
})->purpose('Push: što je danas planirano u kalendaru');

Artisan::command('kalendar:vecer', function () {
    $this->info('Poslano korisnicima: ' . \App\Support\KalendarObavijesti::vecer());
})->purpose('Push: je li sutra povoljno za prskanje koje čeka (plan ili preporuka)');

Schedule::command('kalendar:jutro')->dailyAt('06:30')->timezone('Europe/Zagreb');
Schedule::command('kalendar:vecer')->dailyAt('18:00')->timezone('Europe/Zagreb');

// dnevnik aktivnosti stariji od godinu dana
Schedule::command('model:prune', ['--model' => [\App\Models\Aktivnost::class]])->dailyAt('03:40');

// red čekanja (obavijesti mailom): obrađuje se svake minute preko cron schedule:run
Schedule::command('queue:work database --queue=jz,default --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();

// NDVI parcela iz Sentinel-2 (Copernicus, App\Support\NdviDohvat); ključevi CDSE_* u .env
Artisan::command('ndvi:dohvati {--parcela= : samo ova parcela (id)}', function () {
    if (! \App\Support\Copernicus::ukljuceno()) {
        $this->warn('CDSE_CLIENT_ID / CDSE_CLIENT_SECRET nisu postavljeni.');

        return;
    }
    $upit = \App\Models\Parcela::whereNull('arhivirana_at')->whereNotNull('arkod_poligon')->orderBy('id');
    if ($this->option('parcela')) {
        $upit->whereKey($this->option('parcela'));
    }
    $parcela = $mjerenja = $greske = 0;
    foreach ($upit->cursor() as $p) {
        try {
            $mjerenja += \App\Support\NdviDohvat::za($p);
            $parcela++;
            // zadnja snimka unaprijed, da se NDVI na karti nadzorne ploče odmah prikaže
            if ($p->ndvi_datum) {
                \App\Support\NdviDohvat::slika($p, $p->ndvi_datum->toDateString());
            }
        } catch (\Throwable $e) {
            $greske++;
            report($e);
        }
        usleep(1_000_000);   // pristojno prema besplatnoj kvoti (statistika + snimka po parceli)
    }
    $this->info("NDVI: {$parcela} parcela, {$mjerenja} mjerenja, {$greske} grešaka.");
})->purpose('Dohvati NDVI parcela iz Sentinel-2 snimaka');

Schedule::command('ndvi:dohvati')->dailyAt('03:15')->timezone('Europe/Zagreb')->withoutOverlapping(180)->runInBackground();

Artisan::command('savjetodavna:dohvati', function () {
    // županije parcela, nove preporuke Savjetodavne službe i push korisnicima iz iste županije
    $z = \App\Support\Savjetodavna::popuniZupanije();
    $n = \App\Support\Savjetodavna::uvezi();
    $p = \App\Support\Savjetodavna::posalji();
    $this->info("Županija parcela: $z, novih preporuka: $n, push korisnicima: $p");
})->purpose('Preporuke za zaštitu bilja sa savjetodavna.mps.hr i push po županiji');

Schedule::command('savjetodavna:dohvati')->hourlyAt(20)->between('07:00', '21:00')->timezone('Europe/Zagreb')->withoutOverlapping();
