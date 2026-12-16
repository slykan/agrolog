<?php

namespace App\Support;

use App\Http\Controllers\JedinstveniZahtjevController;
use App\Models\Gnojidba;
use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\Prskanje;
use App\Models\Rad;

/**
 * Eko sheme (31.01.–31.08.) iz Lista A Jedinstvenog zahtjeva: obveze su prepisane iz „Izjave o provođenju aktivnosti
 * za Eko sheme” i „Obavezne dokumentacije” obrasca za 2026. Provjere iz evidencije su samo pomoć, mjerodavni su
 * Pravilnik i Agencija.
 */
class EkoSheme
{
    /** @var array<string, array{naziv: string, obveze: list<string>, dokumenti: array<string, string>}> */
    public const SHEME = [
        '31.01' => [
            'naziv' => 'Intenzivirana raznolikost poljoprivrednih površina',
            'obveze' => ['Provodim intenziviranu raznolikost na razini poljoprivrednog gospodarstva na svim vrstama uporabe prema pravilima propisanim člankom 34. Pravilnika.'],
            'dokumenti' => [],
        ],
        '31.02' => [
            'naziv' => 'Ekstenzivno gospodarenje pašnjacima',
            'obveze' => [
                'Održavam pašnjake i krške pašnjake ispašom stoke u vlasništvu i/ili posjedu uz pašni pritisak od 0,3 do 1,0 UG/ha (ovce, koze, goveda, kopitari); aktivnost mogu bilježiti geotagiranom fotografijom (AgroGTF).',
                'Ispašu provodim do 1. listopada godine podnošenja zahtjeva.',
                'Izrađujem godišnji Plan pašarenja u AGRONET-u (u Jedinstvenom zahtjevu) i provodim ga na površinama.',
                'Ne zasijavam pašnjake i krške pašnjake.',
                'Ne primjenjujem mineralni ni stajski gnoj.',
                'Ne primjenjujem sredstva za zaštitu bilja.',
                'Ne provodim hidromelioracijske zahvate.',
                'Neželjenu vegetaciju uklanjam ručno.',
            ],
            'dokumenti' => ['plan-pasarenja' => 'Plan pašarenja izrađen u AGRONET-u'],
        ],
        '31.03' => [
            'naziv' => 'Intenzivirano održavanje ekološki značajnih površina',
            'obveze' => ['Uspostavljam, održavam i čuvam obilježja krajobraza: živice, pojedinačna stabla, drvorede, šumarke, jezerca, jarke, suhozide i zaštitne pojaseve uz vodotoke i šume.'],
            'dokumenti' => [],
        ],
        '31.04' => [
            'naziv' => 'Uporaba stajskog gnoja na oraničnim površinama',
            'obveze' => [
                'Analiza tla u proizvodnoj godini za svaku ARKOD parcelu na kojoj se primjenjuje stajski gnoj (uzorke uzimam nakon izobrazbe ili ih uzima ovlašteni laboratorij).',
                'Analiza stajskog gnoja.',
                'Plan gnojidbe u skladu s analizom tla i analizom stajskog gnoja.',
                'Primjena adsorbensa za vezanje amonijaka.',
                'Stajski gnoj držim pokriven u spremištu.',
                'Stajski gnoj iznosim od 1. siječnja do 31. prosinca na oraničnu površinu i inkorporiram ga u tlo, po mogućnosti odmah, što dokazujem upisom u Obrazac 1. iz Priloga 4. Pravilnika (može i geotagirana fotografija u AgroGTF).',
            ],
            'dokumenti' => [
                'plan-gnojidbe' => 'Godišnji Plan gnojidbe',
                'analiza-tla' => 'Analiza tla po ARKOD parceli iz ove godine + račun',
                'analiza-gnoja' => 'Analiza stajskog gnoja + račun',
                'obrazac-1' => 'Obrazac 1. iz Priloga 4. Pravilnika (primjena stajskog gnoja)',
                'adsorbensi' => 'Račun za anorganske tvari za vezanje amonijaka (ako imate stoku)',
                'kupljeni-gnoj' => 'Račun za kupljeni stajski gnoj (ako ste ga kupili)',
                'uzorkovanje' => 'Račun laboratorija za uzorkovanje tla (ako je uzorke uzimao laboratorij)',
            ],
        ],
        '31.05' => [
            'naziv' => 'Minimalni udio leguminoza od 20 % unutar poljoprivrednih površina',
            'obveze' => [
                'Leguminoze uzgajam na najmanje 20 % oraničnih površina.',
                'Odgođena košnja ekološke leguminoze za pčelinju pašu (od 1. kolovoza).',
                'Površine pod leguminozama u intervenciji ne gnojim mineralnim gnojivima.',
            ],
            'dokumenti' => [],
        ],
        '31.06' => [
            'naziv' => 'Konzervacijska poljoprivreda',
            'obveze' => [
                'Reducirana obrada tla bez prevrtanja i/ili izravna sjetva u neobrađeno tlo (može se bilježiti geotagiranom fotografijom u AgroGTF).',
                'Tlo oranične površine pokriveno usjevima najmanje 70 % godine, a ostatak vremena biljnim ostacima ili zelenim pokrovom.',
                'Nakon glavnih usjeva uzgajam sekundarne usjeve (uspostavu glavnog i sekundarnog usjeva mogu dokazati geotagiranom fotografijom).',
                'Korove suzbijam prema načelima integrirane zaštite bilja, uz obveznu primjenu mehaničkih mjera.',
            ],
            'dokumenti' => ['gtf-usjevi' => 'Geotagirane fotografije uspostave glavnog i sekundarnog usjeva (AgroGTF)'],
        ],
        '31.07' => [
            'naziv' => 'Očuvanje travnjaka velike prirodne vrijednosti (TVPV)',
            'obveze' => [
                'Odgođena košnja (najviše jedna), ručno ili strižnim kosilicama: kontinentalna nizinska regija 1.8.–15.9., brdsko-planinska 20.7.–15.9., mediteranska 15.7.–15.9.',
                'Ispaša nakon košnje do kraja godine na cijeloj površini, 0,3 do 1,0 UG/ha.',
                'Uklanjanje čivitnjače, svilenice i dikice najkasnije do 1. kolovoza.',
                'Bez mineralnog i stajskog gnoja, bez sredstava za zaštitu bilja, bez zasijavanja i hidromelioracije.',
            ],
            'dokumenti' => [],
        ],
        '31.08' => [
            'naziv' => 'Primjena ekoloških gnojiva u trajnim nasadima',
            'obveze' => [
                'Koristim isključivo ekološka gnojiva i poboljšivače tla odobrene za ekološku proizvodnju (Prilog II. Provedbene uredbe (EU) 2021/1165).',
                'Analiza tla najmanje svake četiri godine za svaku ARKOD parcelu na kojoj se primjenjuje ekološko gnojivo.',
                'Plan gnojidbe u skladu s analizom tla; gnojidba prema planu od 1. siječnja do 31. prosinca.',
                'Ne upotrebljavam sintetska mineralna gnojiva.',
            ],
            'dokumenti' => [
                'plan-gnojidbe' => 'Plan gnojidbe',
                'analiza-tla' => 'Analiza tla ne starija od četiri godine',
                'racun-gnojiva' => 'Preslika računa za kupnju ekološkog gnojiva',
                'obrazac-2' => 'Obrazac 2. iz Priloga 4. Pravilnika',
            ],
        ],
    ];

    /**
     * Provjere iz AgroLog evidencije za odabranu shemu i godinu.
     *
     * @return list<array{0: string, 1: string}> [vrsta (ok|upozorenje|info), tekst]
     */
    public static function provjere(int $userId, string $sifra, int $godina): array
    {
        return match ($sifra) {
            '31.04' => self::stajskiGnoj($userId, $godina),
            '31.05' => self::leguminoze($userId, $godina),
            '31.06' => self::konzervacijska($userId, $godina),
            '31.08' => self::ekoloskaGnojiva($userId, $godina),
            '31.02', '31.07' => self::bezGnojidbe($userId, $godina),
            default => [],
        };
    }

    /** Kulture godine na aktivnim parcelama (uključivo trajne nasade upisane ranije). */
    private static function kulture(int $userId, int $godina)
    {
        return Kultura::where('kulture.user_id', $userId)
            ->where(fn ($q) => $q->where('godina', $godina)->orWhere('trajni', true))
            ->whereHas('parcela', fn ($q) => $q->aktivne())
            ->with('parcela')
            ->get();
    }

    private static function jeOranica(?Parcela $p): bool
    {
        $v = mb_strtolower((string) $p?->arkod_vrsta_uporabe);

        return $v === '' || str_contains($v, 'oranic') || str_contains($v, 'oranič');
    }

    private static function gnojidbe(int $userId, int $godina)
    {
        return Gnojidba::where('gnojidbe.user_id', $userId)->whereYear('datum', $godina)->with('kultura.parcela')->get();
    }

    private static function ha(float $v): string
    {
        return JedinstveniZahtjevController::ha($v);
    }

    private static function stajskiGnoj(int $userId, int $godina): array
    {
        $stajski = self::gnojidbe($userId, $godina)->where('organsko', true);
        if ($stajski->isEmpty()) {
            return [['upozorenje', 'U Gnojidbi još nema primjene stajskog gnoja za ' . $godina . '. Upisujte svaku primjenu (datum, parcela, količina): to su podaci za Obrazac 1.']];
        }
        $parcele = $stajski->map(fn (Gnojidba $g) => $g->kultura?->parcela)->filter()->unique('id');
        $out = [['ok', 'Stajski gnoj upisan ' . $stajski->count() . ' puta na ' . $parcele->count() . ' parcela: za svaku od njih treba analiza tla iz ' . $godina . '.']];
        foreach ($parcele->reject(fn ($p) => self::jeOranica($p)) as $p) {
            $out[] = ['upozorenje', 'Parcela ' . Parcela::kratko($p->arkod_broj, $p->naziv) . ' nije oranica (' . $p->arkod_vrsta_uporabe . '): shema 31.04 vrijedi samo za oranice.'];
        }
        foreach ($stajski->groupBy('kultura_id') as $upisi) {
            $n = (float) $upisi->sum('kg_n_ha');
            if ($n > Gnojiva::GRANICA_STAJSKI_N) {
                $k = $upisi->first()->kultura;
                $out[] = ['upozorenje', $k->naziv . ' (' . Parcela::kratko($k->parcela?->arkod_broj, $k->parcela?->naziv) . '): ' . number_format($n, 0, ',', '.') . ' kg N/ha iz stajskog gnoja u ' . $godina . '., više od ' . Gnojiva::GRANICA_STAJSKI_N . ' kg N/ha.'];
            }
        }

        return $out;
    }

    private static function leguminoze(int $userId, int $godina): array
    {
        $oranice = self::kulture($userId, $godina)->filter(fn (Kultura $k) => ! $k->trajni && self::jeOranica($k->parcela));
        $ukupno = (float) $oranice->sum(fn (Kultura $k) => (float) ($k->posadjena_povrsina_ha ?: $k->parcela->povrsina_ha));
        if ($ukupno <= 0) {
            return [['upozorenje', 'Za ' . $godina . '. nema upisanih kultura na oranicama, pa se udio leguminoza ne može izračunati.']];
        }
        $leg = $oranice->filter(fn (Kultura $k) => JedinstveniZahtjevController::jeLeguminoza($k->naziv));
        $haLeg = (float) $leg->sum(fn (Kultura $k) => (float) ($k->posadjena_povrsina_ha ?: $k->parcela->povrsina_ha));
        $udio = $haLeg / $ukupno * 100;
        $out = [[$udio >= 20 ? 'ok' : 'upozorenje', 'Leguminoze: ' . self::ha($haLeg) . ' od ' . self::ha($ukupno) . ' ha oranica (' . number_format($udio, 1, ',', '.') . ' %, potrebno najmanje 20 %).']];
        $mineralno = self::gnojidbe($userId, $godina)->where('organsko', false)->filter(fn (Gnojidba $g) => $leg->contains('id', $g->kultura_id));
        foreach ($mineralno->unique('kultura_id') as $g) {
            $out[] = ['upozorenje', $g->kultura->naziv . ' (' . Parcela::kratko($g->kultura->parcela?->arkod_broj, $g->kultura->parcela?->naziv) . '): upisana gnojidba ' . $g->tip_gnojiva . '. Leguminoze u shemi ne smiju se gnojiti mineralnim gnojivima.'];
        }

        return $out;
    }

    private static function konzervacijska(int $userId, int $godina): array
    {
        $oranje = Rad::where('user_id', $userId)->whereYear('datum', $godina)
            ->where(fn ($q) => $q->where('vrsta', 'like', '%oranje%')->orWhere('vrsta', 'like', '%plug%'))
            ->with('kultura.parcela')->get();
        if ($oranje->isEmpty()) {
            return [['ok', 'U Ostalim radovima nema oranja za ' . $godina . '.']];
        }

        return $oranje->map(fn (Rad $r) => ['upozorenje', $r->datum?->format('d.m.Y.') . ' ' . $r->vrsta . ' na ' . Parcela::kratko($r->kultura?->parcela?->arkod_broj, $r->kultura?->parcela?->naziv)
            . ': oranje prevrće tlo, a konzervacijska poljoprivreda dopušta samo reduciranu obradu ili izravnu sjetvu.'])->values()->all();
    }

    private static function ekoloskaGnojiva(int $userId, int $godina): array
    {
        $nasadi = self::gnojidbe($userId, $godina)->filter(fn (Gnojidba $g) => $g->kultura?->trajni);
        if ($nasadi->isEmpty()) {
            return [['info', 'U Gnojidbi nema upisa na trajnim nasadima za ' . $godina . '. Upisujte gnojidbu prema Planu gnojidbe.']];
        }
        $out = [['info', 'Gnojiva na trajnim nasadima: ' . $nasadi->pluck('tip_gnojiva')->unique()->implode(', ') . '. Smiju biti samo gnojiva dopuštena u ekološkoj proizvodnji.']];
        foreach ($nasadi->filter(fn (Gnojidba $g) => (($s = Gnojiva::prepoznaj((string) $g->tip_gnojiva)) && ! $s['organsko']))->unique('tip_gnojiva') as $g) {
            $out[] = ['upozorenje', $g->tip_gnojiva . ' je sintetsko mineralno gnojivo i nije dopušteno u shemi 31.08.'];
        }

        return $out;
    }

    private static function bezGnojidbe(int $userId, int $godina): array
    {
        $n = self::gnojidbe($userId, $godina)->count();
        $p = Prskanje::where('user_id', $userId)->whereYear('datum_tretiranja', $godina)->count();
        if ($n === 0 && $p === 0) {
            return [['info', 'Shema ne dopušta gnojidbu ni sredstva za zaštitu bilja na tim površinama. U evidenciji za ' . $godina . '. nema ni jednog ni drugog.']];
        }

        return [['info', 'Shema ne dopušta gnojidbu ni sredstva za zaštitu bilja na tim površinama. Provjerite da upisi u Gnojidbi (' . $n . ') i Prskanju (' . $p . ') nisu na pašnjacima i travnjacima iz sheme.']];
    }
}
