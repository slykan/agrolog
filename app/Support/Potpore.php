<?php

namespace App\Support;

use App\Models\DizelKvota;
use App\Models\EkoShema;
use App\Models\PotporaProcjena;
use Illuminate\Support\Collection;

/**
 * Okvirna procjena izravnih potpora po Pravilniku o provedbi izravne potpore poljoprivredi i IAKS mjera ruralnog
 * razvoja za 2027. godinu (NN 102/26): planirani jedinični iznosi i dopuštena odstupanja. Konačne iznose utvrđuje
 * Agencija za plaćanja nakon obrade svih zahtjeva. IAKS mjere ruralnog razvoja (70.xx) nisu uključene, osim ANC (71.01).
 */
class Potpore
{
    public const GODINA = 2027;
    public const IZVOR = 'NN 102/26';

    /** Izravna plaćanja nevezana uz proizvodnju: €/jedinica, odstupanje (−, +), gornja granica ha. */
    public const IZRAVNA = [
        '21.01' => ['naziv' => 'Osnovna potpora dohotku za održivost', 'iznos' => 130.00, 'jed' => 'pravo na plaćanje', 'min' => 0.10, 'max' => 0.10],
        '26.01' => ['naziv' => 'Dodatna preraspodijeljena potpora dohotku', 'iznos' => 110.22, 'jed' => 'ha', 'min' => 0.10, 'max' => 0.10, 'do_ha' => 30],
        '30.01' => ['naziv' => 'Dodatna potpora za mlade poljoprivrednike', 'iznos' => 85.42, 'jed' => 'ha', 'min' => 0.20, 'max' => 0.20, 'do_ha' => 50],
    ];

    /** Eko sheme: €/ha, odstupanje i vrsta površine (sve, oranice, travnjaci, pasnjaci, trajni). */
    public const EKO = [
        '31.01' => ['naziv' => 'Intenzivirana raznolikost poljoprivrednih površina', 'iznos' => 62.00, 'povrsina' => 'sve', 'min' => 0.10, 'max' => 0.10],
        '31.02' => ['naziv' => 'Ekstenzivno gospodarenje pašnjacima', 'iznos' => 100.00, 'povrsina' => 'pasnjaci', 'min' => 0.10, 'max' => 0],
        '31.03' => ['naziv' => 'Intenzivirano održavanje ekološki značajnih površina', 'iznos' => 130.00, 'iznos_eca' => 160.00, 'povrsina' => 'sve', 'min' => 0.10, 'max' => 0.10],
        '31.04' => ['naziv' => 'Uporaba stajskog gnoja na oraničnim površinama', 'iznos' => 215.00, 'iznos_ranjivo' => 169.00, 'povrsina' => 'oranice', 'min' => 0.10, 'max' => 0],
        '31.05' => ['naziv' => 'Minimalni udio leguminoza od 20 %', 'iznos' => 161.00, 'iznos_uz_3104' => 117.00, 'povrsina' => 'oranice', 'min' => 0.10, 'max' => 0.10],
        '31.06' => ['naziv' => 'Konzervacijska poljoprivreda', 'iznos' => 250.00, 'povrsina' => 'oranice', 'min' => 0.30, 'max' => 0.30],
        '31.07' => ['naziv' => 'Očuvanje travnjaka velike prirodne vrijednosti (TVPV)', 'iznos' => 361.00, 'zone' => ['kontinentalna' => 361.00, 'brdsko' => 255.00, 'mediteranska' => 113.00], 'povrsina' => 'travnjaci', 'min' => 0.10, 'max' => 0.10],
        '31.08' => ['naziv' => 'Primjena ekoloških gnojiva u trajnim nasadima', 'iznos' => 250.00, 'povrsina' => 'trajni', 'min' => 0.10, 'max' => 0],
    ];

    /** Proizvodno vezana potpora: €/ha ili €/grlo, najmanji i najveći mogući iznos, uvjeti. */
    public const VEZANA = [
        'krave_mlijeko' => ['kod' => '32.01.01', 'naziv' => 'Krave u proizvodnji mlijeka', 'iznos' => 247.00, 'od' => 222.30, 'do' => 296.40, 'jed' => 'grlo'],
        'prvotelke'     => ['kod' => '32.01.02', 'naziv' => 'Prvotelke', 'iznos' => 342.00, 'od' => 307.80, 'do' => 410.40, 'jed' => 'grlo'],
        'junad'         => ['kod' => '32.02', 'naziv' => 'Tov junadi', 'iznos' => 80.00, 'od' => 72.00, 'do' => 96.00, 'jed' => 'grlo'],
        'dojilje'       => ['kod' => '32.03', 'naziv' => 'Krave dojilje', 'iznos' => 98.00, 'od' => 88.20, 'do' => 117.60, 'jed' => 'grlo'],
        'ovce_koze'     => ['kod' => '32.04', 'naziv' => 'Ovce i koze', 'iznos' => 10.00, 'od' => 8.00, 'do' => 14.00, 'jed' => 'grlo', 'min_grla' => 10],
        'povrce'        => ['kod' => '32.05', 'naziv' => 'Povrće', 'iznos' => 162.02, 'od' => 145.82, 'do' => 194.42, 'jed' => 'ha', 'do_ha' => 20],
        'voce'          => ['kod' => '32.06', 'naziv' => 'Voće', 'iznos' => 169.87, 'od' => 152.88, 'do' => 203.84, 'jed' => 'ha', 'do_ha' => 20],
        'repa'          => ['kod' => '32.07', 'naziv' => 'Šećerna repa', 'iznos' => 536.00, 'od' => 482.40, 'do' => 643.20, 'jed' => 'ha', 'min_ha' => 1],
        'proteinske'    => ['kod' => '32.08', 'naziv' => 'Krmno proteinski usjevi', 'iznos' => 186.08, 'od' => 167.47, 'do' => 223.30, 'jed' => 'ha', 'min_ha' => 1],
    ];

    /** Plaćanja za područja s ograničenjima (71.01): €/ha po razredima površine. */
    public const ANC = [
        'gpp' => ['kod' => '71.01.01', 'naziv' => 'Gorsko-planinska područja (GPP)', 'razredi' => [[50, 190.00], [100, 95.00], [INF, 19.00]]],
        'zpo' => ['kod' => '71.01.02', 'naziv' => 'Područja sa značajnim prirodnim ograničenjima (ZPO)', 'razredi' => [[20, 132.00], [50, 66.00], [100, 19.80], [INF, 13.20]]],
        'ppo' => ['kod' => '71.01.03', 'naziv' => 'Područja s posebnim ograničenjima (PPO)', 'razredi' => [[50, 79.00], [100, 39.50], [INF, 7.90]]],
    ];

    /** Najmanja površina voćne vrste za 32.06 (čl. 57.); ostale voće 0,5 ha. */
    private const VOCE_MIN = [
        'orah' => 2, 'lijeska' => 2, 'lješnjak' => 2, 'jabuka' => 1, 'kruška' => 1,
        'jagoda' => 0.25, 'borovnica' => 0.25, 'malina' => 0.25, 'kupina' => 0.25, 'smokva' => 0.25, 'nar' => 0.25, 'šipak' => 0.25,
        'mandarina' => 0.25, 'naranča' => 0.25, 'limun' => 0.25,
    ];
    /** Voćne vrste iz 32.06 (čl. 57. st. 3.); vinova loza, maslina, aronija, kivi i slično nisu na popisu. */
    private const VOCE_VRSTE = ['orah', 'lijeska', 'lješnjak', 'jabuka', 'kruška', 'breskva', 'nektarina', 'marelica', 'trešnja', 'višnja', 'šljiva', 'badem',
        'lubenica', 'dinja', 'nar', 'šipak', 'jagoda', 'borovnica', 'malina', 'kupina', 'smokva', 'mandarina', 'naranča', 'limun'];
    /** Krmno proteinski usjevi (čl. 59. st. 2.); soja samo za stočnu hranu (postavka). */
    private const PROTEINSKE = ['stočni grašak', 'grašak', 'grahorica', 'djetelina', 'lucerna', 'stočni bob', 'smiljkita', 'lupina', 'esparzeta'];
    /** Povrće iz 32.05 (čl. 56.); krumpir nije na popisu. */
    private const POVRCE = ['rajčica', 'paprika', 'kupus', 'mrkva', 'luk', 'češnjak', 'krastavac', 'kornišon', 'tikva', 'tikvica', 'grah', 'salata', 'endivija', 'matovilac',
        'radič', 'rikula', 'blitva', 'špinat', 'kelj', 'cikla', 'peršin', 'cvjetača', 'patlidžan', 'celer', 'brokula', 'šparoga', 'bob'];

    /**
     * Izračun iz ulaza (javni kalkulator i stranica u aplikaciji).
     *
     * @param array{oranice?:float, trajni?:float, travnjaci?:float, pasnjaci?:float, prava?:?float, mladi?:bool,
     *              vezana?:array<string,float>, eko?:array<string,float>, eca?:bool, ranjivo?:bool, tvpv_zona?:string,
     *              anc_zona?:?string, anc_ha?:float, napomene_vezana?:array<string,string>} $u
     */
    public static function izracun(array $u): array
    {
        $n = fn ($v) => max(0.0, round((float) ($v ?? 0), 4));
        $oranice = $n($u['oranice'] ?? 0);
        $trajni = $n($u['trajni'] ?? 0);
        $travnjaci = $n($u['travnjaci'] ?? 0);
        $pasnjaci = min($travnjaci, $n($u['pasnjaci'] ?? 0));
        $ukupno = round($oranice + $trajni + $travnjaci, 4);
        $redovi = [];
        $napomene = [];

        $dodaj = function (string $skupina, string $kod, string $naziv, string $osnova, float $iznos, float $od, float $do, ?string $napomena = null) use (&$redovi) {
            if ($iznos <= 0 && ! $napomena) {
                return;
            }
            $redovi[] = ['skupina' => $skupina, 'kod' => $kod, 'naziv' => $naziv, 'osnova' => $osnova, 'iznos' => round($iznos, 2), 'od' => round($od, 2), 'do' => round($do, 2), 'napomena' => $napomena];
        };

        // izravna plaćanja: najmanje 1 ha prihvatljive površine (čl. 17. st. 5.)
        $izravna = $ukupno >= 1;
        if ($ukupno > 0 && ! $izravna) {
            $napomene[] = 'Za izravna plaćanja i eko sheme treba najmanje 1 ha prihvatljive površine. Ispod toga mogu se dobiti samo potpore za stoku.';
        }
        if ($izravna) {
            $prava = isset($u['prava']) && $u['prava'] !== null && $u['prava'] !== '' ? $n($u['prava']) : $ukupno;
            $aktivirano = min($prava, $ukupno);
            $o = self::IZRAVNA['21.01'];
            $dodaj('izravna', '21.01', $o['naziv'], self::broj($aktivirano) . ' prava × ' . self::eur($o['iznos']), $aktivirano * $o['iznos'], $aktivirano * $o['iznos'] * (1 - $o['min']), $aktivirano * $o['iznos'] * (1 + $o['max']));

            $p = self::IZRAVNA['26.01'];
            $ha = min($ukupno, $p['do_ha']);
            $dodaj('izravna', '26.01', $p['naziv'], self::broj($ha) . ' ha × ' . self::eur($p['iznos']) . ($ukupno > $p['do_ha'] ? ' (prvih 30 ha)' : ''), $ha * $p['iznos'], $ha * $p['iznos'] * (1 - $p['min']), $ha * $p['iznos'] * (1 + $p['max']));

            if (! empty($u['mladi'])) {
                $m = self::IZRAVNA['30.01'];
                $ha = min($ukupno, $m['do_ha']);
                $dodaj('izravna', '30.01', $m['naziv'], self::broj($ha) . ' ha × ' . self::eur($m['iznos']) . ($ukupno > $m['do_ha'] ? ' (do 50 ha)' : ''), $ha * $m['iznos'], $ha * $m['iznos'] * (1 - $m['min']), $ha * $m['iznos'] * (1 + $m['max']));
            }

            // eko sheme: površina po shemi najviše koliko ima prihvatljive vrste površine
            $dostupno = ['sve' => $ukupno, 'oranice' => $oranice, 'travnjaci' => $travnjaci, 'pasnjaci' => $pasnjaci ?: $travnjaci, 'trajni' => $trajni];
            $eko = $u['eko'] ?? [];
            foreach (self::EKO as $kod => $e) {
                if (! array_key_exists($kod, $eko)) {
                    continue;
                }
                $ha = min($n($eko[$kod]), $dostupno[$e['povrsina']]);
                $iznos = $e['iznos'];
                $dodatak = '';
                if ($kod === '31.03' && ! empty($u['eca'])) {
                    $iznos = $e['iznos_eca'];
                    $dodatak = ', ≥ 10 % EZP na oranicama';
                }
                if ($kod === '31.04' && ! empty($u['ranjivo'])) {
                    $iznos = $e['iznos_ranjivo'];
                    $dodatak = ', ranjivo područje';
                }
                if ($kod === '31.05' && array_key_exists('31.04', $eko)) {
                    $iznos = $e['iznos_uz_3104'];
                    $dodatak = ', uz 31.04';
                }
                if ($kod === '31.07') {
                    $zona = $u['tvpv_zona'] ?? 'kontinentalna';
                    $iznos = $e['zone'][$zona] ?? $e['iznos'];
                    $dodatak = ', ' . (['kontinentalna' => 'kontinentalna nizinska', 'brdsko' => 'brdsko-planinska', 'mediteranska' => 'mediteranska'][$zona] ?? $zona);
                }
                $napomena = $ha <= 0 ? 'Nema prihvatljive površine za ovu shemu (' . ['sve' => 'sve površine', 'oranice' => 'oranice', 'travnjaci' => 'travnjaci', 'pasnjaci' => 'pašnjaci', 'trajni' => 'trajni nasadi'][$e['povrsina']] . ').' : null;
                $dodaj('eko', $kod, $e['naziv'], self::broj($ha) . ' ha × ' . self::eur($iznos) . $dodatak, $ha * $iznos, $ha * $iznos * (1 - $e['min']), $ha * $iznos * (1 + $e['max']), $napomena);
            }
        }

        // proizvodno vezana potpora
        foreach (self::VEZANA as $k => $v) {
            $kol = $n(($u['vezana'] ?? [])[$k] ?? 0);
            if ($kol <= 0) {
                continue;
            }
            $napomena = ($u['napomene_vezana'] ?? [])[$k] ?? null;
            $racun = $kol;
            if (isset($v['do_ha']) && $kol > $v['do_ha']) {
                $racun = $v['do_ha'];
                $napomena = trim(($napomena ? $napomena . ' ' : '') . 'Potpora ide za prvih ' . $v['do_ha'] . ' ha.');
            }
            if (isset($v['min_ha']) && $kol < $v['min_ha']) {
                $racun = 0;
                $napomena = 'Treba najmanje ' . self::broj($v['min_ha']) . ' ha.';
            }
            if (isset($v['min_grla']) && $kol < $v['min_grla']) {
                $racun = 0;
                $napomena = 'Treba najmanje ' . $v['min_grla'] . ' prihvatljivih grla.';
            }
            if ($k === 'proteinske' && $racun > 0) {
                $napomena = trim(($napomena ? $napomena . ' ' : '') . 'Uvjet: najmanje 1 UG stoke po prihvatljivom hektaru.');
            }
            $jed = $v['jed'] === 'ha' ? ' ha' : ' grla';
            $dodaj('vezana', $v['kod'], $v['naziv'], self::broj($racun) . $jed . ' × ' . self::eur($v['iznos']), $racun * $v['iznos'], $racun * $v['od'], $racun * $v['do'], $napomena);
        }

        // područja s ograničenjima (ANC), degresivno po razredima
        $zona = $u['anc_zona'] ?? null;
        if ($zona && isset(self::ANC[$zona])) {
            $ha = min($n($u['anc_ha'] ?? $ukupno), $ukupno);
            $iznos = 0.0;
            $donja = 0;
            foreach (self::ANC[$zona]['razredi'] as [$gornja, $eur]) {
                $iznos += max(0, min($ha, $gornja) - $donja) * $eur;
                $donja = $gornja;
                if ($ha <= $gornja) {
                    break;
                }
            }
            $a = self::ANC[$zona];
            $dodaj('anc', $a['kod'], $a['naziv'], self::broj($ha) . ' ha, od ' . self::eur($a['razredi'][0][1]) . ' (manje za veće površine)', $iznos, $iznos, $iznos);
        }

        $ukupnoEur = array_sum(array_column($redovi, 'iznos'));

        return [
            'godina' => self::GODINA,
            'ha' => $ukupno,
            'redovi' => $redovi,
            'ukupno' => round($ukupnoEur, 2),
            'od' => round(array_sum(array_column($redovi, 'od')), 2),
            'do' => round(array_sum(array_column($redovi, 'do')), 2),
            'po_ha' => $ukupno > 0 ? round($ukupnoEur / $ukupno, 2) : null,
            'napomene' => $napomene,
        ];
    }

    /** Vezana skupina kulture iz naziva i kategorije za plavi dizel: povrce, voce:<vrsta>, repa, proteinske ili null. */
    public static function vezanaSkupina(string $kultura, string $kategorija, bool $sojaZaStoku = false): ?string
    {
        $n = mb_strtolower(trim($kultura));
        if ($kategorija === 'secerna_repa') {
            return 'repa';
        }
        foreach (self::VOCE_VRSTE as $v) {
            if (str_contains($n, $v)) {
                return 'voce:' . ($v === 'lješnjak' ? 'lijeska' : ($v === 'šipak' ? 'nar' : $v));
            }
        }
        if ($sojaZaStoku && str_contains($n, 'soja')) {
            return 'proteinske';
        }
        foreach (self::PROTEINSKE as $p) {
            if (str_contains($n, $p)) {
                return 'proteinske';
            }
        }
        if (! str_contains($n, 'šećerac') && ! str_contains($n, 'krumpir')) {
            foreach (self::POVRCE as $p) {
                if (preg_match('~(^|\s)' . preg_quote($p, '~') . '~u', $n)) {
                    return 'povrce';
                }
            }
        }

        return null;
    }

    /** Vrsta površine iz kategorije plavog dizela. */
    public static function vrstaPovrsine(string $kategorija): string
    {
        return match ($kategorija) {
            'vinograd', 'maslinik', 'orah_lijeska', 'vocnjak' => 'trajni',
            'livada' => 'travnjaci',
            default => 'oranice',
        };
    }

    /**
     * Ulaz iz podataka gospodarstva: kulture iz godine, eko sheme označene za godinu i postavke (mladi, prava, grla, ANC…).
     *
     * @return array{ulaz: array, redovi: Collection, vezane: array}
     */
    public static function izGospodarstva(int $userId, int $godina, ?PotporaProcjena $p = null): array
    {
        $p ??= PotporaProcjena::where('user_id', $userId)->where('godina', $godina)->first();
        $post = $p?->postavke ?? [];
        $rucno = $post['vezana_rucno'] ?? [];
        $redovi = PlaviDizel::redoviGodine($userId, $godina)->map(function ($r) use ($post, $rucno) {
            $vezana = self::vezanaSkupina($r['kultura'], $r['auto'], ! empty($post['soja_za_stoku']));
            $r['vezana_auto'] = $vezana;
            if (array_key_exists((string) $r['kultura_id'], $rucno)) {   // ručno: skupina ili "ne"
                $v = $rucno[(string) $r['kultura_id']];
                $vezana = $v === 'ne' ? null : ($v === 'voce' ? 'voce:' . mb_strtolower($r['kultura']) : $v);
            }

            return $r + ['vrsta' => self::vrstaPovrsine($r['auto']), 'vezana' => $vezana];
        });

        $ha = fn (string $vrsta) => round($redovi->where('vrsta', $vrsta)->sum('ha'), 4);

        // vezana: povrće po vrsti ≥ 0,5 ha, voće po vrsti s najmanjom površinom iz čl. 57.
        $vezane = ['povrce' => 0.0, 'voce' => 0.0, 'repa' => 0.0, 'proteinske' => 0.0];
        $iskljuceno = [];
        foreach ($redovi->whereNotNull('vezana')->groupBy(fn ($r) => $r['vezana'] === 'povrce' ? 'povrce:' . mb_strtolower($r['kultura']) : $r['vezana']) as $kljuc => $grupa) {
            $sum = (float) $grupa->sum('ha');
            [$skupina, $vrsta] = array_pad(explode(':', $kljuc, 2), 2, null);
            $min = $skupina === 'voce' ? (self::VOCE_MIN[$vrsta] ?? 0.5) : ($skupina === 'povrce' ? 0.5 : 0);
            if ($sum + 1e-9 < $min) {
                $iskljuceno[$skupina][] = ($skupina === 'povrce' ? $grupa->first()['kultura'] : $vrsta) . ' (' . self::broj($sum) . ' ha, treba ' . self::broj($min) . ' ha)';
                continue;
            }
            $vezane[$skupina] += $sum;
        }
        $napomeneVezana = collect($iskljuceno)->map(fn ($l) => 'Ne broji se: ' . implode(', ', $l) . '.')->all();

        $grla = $post['grla'] ?? null;
        if ($grla === null) {   // prvi put: grla iz plavog dizela
            $s = DizelKvota::where('user_id', $userId)->whereNotNull('stoka')->latest('godina')->value('stoka') ?? [];
            $grla = array_filter(['krave_mlijeko' => $s['mlijecne_krave'] ?? 0, 'dojilje' => $s['krave_dojilje'] ?? 0, 'junad' => $s['tov_goveda'] ?? 0, 'ovce_koze' => $s['ovce_koze'] ?? 0]);
        }

        $oranice = $ha('oranice');
        $trajni = $ha('trajni');
        $travnjaci = $ha('travnjaci');
        $ukupno = $oranice + $trajni + $travnjaci;
        $odabrane = EkoShema::where('user_id', $userId)->where('godina', $godina)->pluck('sifra')->all();
        $ekoHa = $post['eko_ha'] ?? [];
        $dostupno = ['sve' => $ukupno, 'oranice' => $oranice, 'travnjaci' => $travnjaci, 'pasnjaci' => $travnjaci, 'trajni' => $trajni];
        $eko = [];
        foreach ($odabrane as $kod) {
            if (isset(self::EKO[$kod])) {
                $eko[$kod] = isset($ekoHa[$kod]) && $ekoHa[$kod] !== '' ? (float) $ekoHa[$kod] : $dostupno[self::EKO[$kod]['povrsina']];
            }
        }

        $ulaz = [
            'oranice' => $oranice, 'trajni' => $trajni, 'travnjaci' => $travnjaci, 'pasnjaci' => $travnjaci,
            'prava' => $post['prava'] ?? null, 'mladi' => ! empty($post['mladi']),
            'vezana' => $vezane + array_map('floatval', $grla),
            'napomene_vezana' => $napomeneVezana,
            'eko' => $eko, 'eca' => ! empty($post['eca']), 'ranjivo' => ! empty($post['ranjivo']), 'tvpv_zona' => $post['tvpv_zona'] ?? 'kontinentalna',
            'anc_zona' => $post['anc_zona'] ?? null, 'anc_ha' => isset($post['anc_ha']) && $post['anc_ha'] !== '' ? (float) $post['anc_ha'] : $ukupno,
        ];

        return ['ulaz' => $ulaz, 'redovi' => $redovi, 'odabrane' => $odabrane, 'grla' => $grla, 'postavke' => $post];
    }

    public static function eur(float $v): string
    {
        return number_format($v, 2, ',', '.') . ' €';
    }

    public static function broj(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
    }
}
