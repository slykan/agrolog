<?php

namespace App\Support;

use App\Models\DizelKvota;
use App\Models\GorivoDan;
use App\Models\Kultura;
use App\Models\Parcela;
use Illuminate\Support\Collection;

/**
 * Plavi dizel: okvirna količina po Prilogu 1 Pravilnika o primjeni Zakona o trošarinama koji se odnosi na plavi dizel
 * (NN 1/19, 80/20, 125/22, 114/23, 107/26) i praćenje potrošnje iz evidencije goriva.
 * Količina za godinu G računa se iz površina i grla prijavljenih u Jedinstvenom zahtjevu godine G-1 (čl. 8. st. 2.).
 * Mjerodavna je količina koju izračuna Agencija za plaćanja (do 15.01.) i koja je na kartici goriva.
 */
class PlaviDizel
{
    /** Površine: litara po hektaru (Prilog 1). */
    public const POVRSINE = [
        'ostalo'        => ['naziv' => 'Oranice: žitarice, kukuruz, uljarice i ostalo', 'kratko' => 'Oranice (žitarice, kukuruz, uljarice…)', 'l' => 200],
        'secerna_repa'  => ['naziv' => 'Oranice: šećerna repa', 'kratko' => 'Šećerna repa', 'l' => 300],
        'krumpir'       => ['naziv' => 'Oranice: krumpir', 'kratko' => 'Krumpir', 'l' => 300],
        'duhan'         => ['naziv' => 'Oranice: duhan', 'kratko' => 'Duhan', 'l' => 300],
        'povrce'        => ['naziv' => 'Oranice: povrće', 'kratko' => 'Povrće', 'l' => 600],
        'vinograd'      => ['naziv' => 'Vinogradi', 'kratko' => 'Vinograd', 'l' => 300],
        'maslinik'      => ['naziv' => 'Maslinici', 'kratko' => 'Maslinik', 'l' => 250],
        'orah_lijeska'  => ['naziv' => 'Voćnjaci: orah i lijeska', 'kratko' => 'Orah, lijeska', 'l' => 300],
        'vocnjak'       => ['naziv' => 'Voćnjaci: ostale voćne vrste', 'kratko' => 'Voćnjak (ostalo voće)', 'l' => 600],
        'livada'        => ['naziv' => 'Livade i pašnjaci', 'kratko' => 'Livade i pašnjaci', 'l' => 50],
    ];

    /** Stoka, perad i pčele: litara po grlu, uvjetnom grlu ili selećoj jedinici; 'kljunova' = kljunova u 1 UG. */
    public const STOKA = [
        'mlijecne_krave' => ['naziv' => 'Mliječne krave (IOS)', 'jed' => 'grla', 'l' => 180],
        'krave_dojilje'  => ['naziv' => 'Krave dojilje (IP)', 'jed' => 'grla', 'l' => 100],
        'tov_goveda'     => ['naziv' => 'Tov goveda (IP/IZP)', 'jed' => 'grla', 'l' => 30],
        'krmace'         => ['naziv' => 'Rasplodne krmače (IOS)', 'jed' => 'grla', 'l' => 50],
        'izp_svinje'     => ['naziv' => 'Svinje izvornih pasmina (IZP)', 'jed' => 'grla', 'l' => 25],
        'tovljenici'     => ['naziv' => 'Utovljene svinje', 'jed' => 'grla', 'l' => 1],
        'ovce_koze'      => ['naziv' => 'Ovce i koze (IP/IZP)', 'jed' => 'grla', 'l' => 13],
        'konji'          => ['naziv' => 'Konji (i IZP)', 'jed' => 'grla', 'l' => 90],
        'magarci'        => ['naziv' => 'Magarci (i IZP)', 'jed' => 'grla', 'l' => 20],
        'brojleri'       => ['naziv' => 'Brojleri', 'jed' => 'kljunova', 'l' => 6, 'kljunova' => 143],
        'nesilice'       => ['naziv' => 'Kokoši nesilice', 'jed' => 'kljunova', 'l' => 6, 'kljunova' => 72],
        'pure_patke'     => ['naziv' => 'Pure, patke i guske', 'jed' => 'kljunova', 'l' => 6, 'kljunova' => 33],
        'perad_izp'      => ['naziv' => 'Perad izvornih pasmina (IZP)', 'jed' => 'kljunova', 'l' => 6, 'kljunova' => 33],
        'pcele'          => ['naziv' => 'Pčele (seleća jedinica = 30 košnica)', 'jed' => 'košnica', 'l' => 450, 'kosnica' => 30],
    ];

    /** Povećanje samo za 2026. (NN 107/26, čl. 25.b), uz evidentiranu potrošnju do 15.07.2026. */
    public const POVECANJE_2026 = 0.175;

    private const OREH = ['orah', 'lijeska', 'lješnjak', 'ljesnjak', 'kesten', 'badem'];
    private const VINO = ['vinova loza', 'vinograd', 'loza'];
    private const VOCE = ['voćnjak', 'vocnjak', 'jabuka', 'kruška', 'kruska', 'šljiva', 'sljiva', 'trešnja', 'tresnja', 'višnja', 'visnja', 'breskva', 'nektarina',
        'marelica', 'dunja', 'smokva', 'mandarina', 'naranča', 'limun', 'kivi', 'šipak', 'aronija', 'borovnica', 'malina', 'kupina', 'ribiz', 'ogrozd', 'bazga', 'drenjina', 'goji'];
    private const POVRCE = ['povrće', 'povrce', 'rajčica', 'rajcica', 'paprika', 'kupus', 'kelj', 'cvjetača', 'brokula', 'luk', 'češnjak', 'cesnjak', 'mrkva', 'salata', 'krastav',
        'tikv', 'lubenica', 'dinja', 'patlidžan', 'blitva', 'špinat', 'spinat', 'cikla', 'celer', 'peršin', 'persin', 'poriluk', 'mahune', 'jagoda', 'šparog', 'sparog',
        'rotkv', 'radič', 'radic', 'komorač', 'artičok', 'kelj pupčar'];
    private const LIVADA = ['livada', 'pašnjak', 'pasnjak', 'travnjak', 'travnjaci', 'travolika', 'sjenokoš'];

    /** Kategorija iz naziva kulture, a kad se ne prepozna iz ARKOD vrste uporabe parcele; inače oranica "ostalo". */
    public static function kategorija(?string $kultura, ?string $vrstaUporabe = null): string
    {
        $n = ' ' . mb_strtolower(trim((string) $kultura)) . ' ';
        $ima = fn (array $rijeci) => collect($rijeci)->contains(fn ($r) => str_contains($n, $r));

        if (str_contains($n, 'šećerna repa') || str_contains($n, 'secerna repa')) {
            return 'secerna_repa';
        }
        if (str_contains($n, 'krumpir')) return 'krumpir';
        if (str_contains($n, 'duhan')) return 'duhan';
        if ($ima(self::OREH)) return 'orah_lijeska';
        if ($ima(self::VINO)) return 'vinograd';
        if (str_contains($n, 'maslin')) return 'maslinik';
        if ($ima(self::VOCE)) return 'vocnjak';
        if ($ima(self::POVRCE) && ! str_contains($n, 'šećerac') && ! str_contains($n, 'secerac')) return 'povrce';
        if ($ima(self::LIVADA)) return 'livada';

        return match (mb_strtolower(trim((string) $vrstaUporabe))) {
            'livada', 'pašnjak', 'krški pašnjak', 'travnjak' => 'livada',
            'vinograd' => 'vinograd',
            'maslinik' => 'maslinik',
            'voćnjak', 'mješoviti trajni nasad' => 'vocnjak',
            default => 'ostalo',
        };
    }

    /** Litre za stoku iz upisanih brojeva (grla, kljunova, košnica). */
    public static function litreStoka(array $stoka): float
    {
        $l = 0.0;
        foreach (self::STOKA as $k => $s) {
            $broj = max(0, (float) ($stoka[$k] ?? 0));
            if (isset($s['kljunova'])) {
                $l += floor($broj / $s['kljunova']) * $s['l'];      // uvjetna grla: samo puna
            } elseif (isset($s['kosnica'])) {
                $l += floor($broj / $s['kosnica']) * $s['l'];       // seleće jedinice: samo pune (30 košnica)
            } else {
                $l += $broj * $s['l'];
            }
        }

        return $l;
    }

    /**
     * Površine po parceli iz kultura godine prijave (godina kvote - 1): na parceli se kulture slažu od najveće,
     * do površine parcele, pa postrni usjev ne broji hektar dvaput.
     *
     * @return Collection<int, array{kultura_id:int, parcela:string, kultura:string, ha:float, auto:string}>
     */
    public static function redovi(int $userId, int $godinaKvote): Collection
    {
        return self::redoviGodine($userId, $godinaKvote - 1);
    }

    /** Kulture na parcelama u godini (isto pravilo: od najveće do površine parcele); koriste i Potpore. */
    public static function redoviGodine(int $userId, int $godinaJz): Collection
    {
        $kulture = Kultura::with('parcela')->where('user_id', $userId)->uGodini($godinaJz)->get()
            ->filter(fn ($k) => $k->parcela && (! $k->parcela->arhivirana_at || $k->parcela->arhivirana_at->year >= $godinaJz));

        return $kulture->groupBy('parcela_id')->flatMap(function (Collection $naParceli) {
            /** @var Parcela $p */
            $p = $naParceli->first()->parcela;
            $ostaje = (float) ($p->povrsina_ha ?: $p->arkod_povrsina_ha ?: 0);
            $redovi = [];
            foreach ($naParceli->sortByDesc(fn ($k) => (float) ($k->posadjena_povrsina_ha ?: $ostaje)) as $k) {
                $ha = round(min($ostaje, (float) ($k->posadjena_povrsina_ha ?: $ostaje)), 4);
                if ($ha <= 0) {
                    continue;
                }
                $ostaje -= $ha;
                $redovi[] = [
                    'kultura_id' => $k->id,
                    'parcela' => Parcela::kratko($p->arkod_broj, $p->naziv),
                    'kultura' => trim($k->naziv),
                    'ha' => $ha,
                    'auto' => self::kategorija($k->naziv, $p->arkod_vrsta_uporabe),
                ];
            }

            return $redovi;
        })->sortBy('parcela')->values();
    }

    /** Cijeli izračun za korisnika i godinu kvote. */
    public static function izracun(int $userId, int $godinaKvote, ?DizelKvota $kvota = null): array
    {
        $kvota ??= DizelKvota::where('user_id', $userId)->where('godina', $godinaKvote)->first();
        $rucno = $kvota?->kategorije ?? [];

        $redovi = self::redovi($userId, $godinaKvote)->map(function ($r) use ($rucno) {
            $kat = isset($rucno[$r['kultura_id']], self::POVRSINE[$rucno[$r['kultura_id']]]) ? $rucno[$r['kultura_id']] : $r['auto'];

            return $r + ['kategorija' => $kat, 'litara' => round($r['ha'] * self::POVRSINE[$kat]['l'])];
        });

        $poKategoriji = collect(self::POVRSINE)->map(fn ($k, $kljuc) => [
            'naziv' => $k['naziv'], 'l_ha' => $k['l'],
            'ha' => round($redovi->where('kategorija', $kljuc)->sum('ha'), 2),
            'litara' => round($redovi->where('kategorija', $kljuc)->sum('litara')),
        ])->filter(fn ($k) => $k['ha'] > 0);

        $povrsine = (float) $redovi->sum('litara');
        $stoka = self::litreStoka($kvota?->stoka ?? []);
        $procjena = round($povrsine + $stoka);

        $odobreno = $kvota?->odobreno_l !== null ? (float) $kvota->odobreno_l : null;
        $evidencija = (float) GorivoDan::where('user_id', $userId)->whereYear('datum', $godinaKvote)->sum('litara');
        $potroseno = max(0, $evidencija + (float) ($kvota?->korekcija_l ?? 0));
        $kvotaL = $odobreno ?? null;

        return [
            'godina' => $godinaKvote,
            'redovi' => $redovi,
            'po_kategoriji' => $poKategoriji,
            'ha' => round($redovi->sum('ha'), 2),
            'litara_povrsine' => round($povrsine),
            'litara_stoka' => round($stoka),
            'procjena' => $procjena,
            'odobreno' => $odobreno,
            'evidencija' => round($evidencija, 1),
            'potroseno' => round($potroseno, 1),
            'ostalo' => $kvotaL !== null ? round($kvotaL - $potroseno, 1) : null,
            'posto' => $kvotaL ? (int) floor($potroseno / $kvotaL * 100) : null,
        ];
    }

    /** Stavke za zvono (i dnevni push): 80 %, 90 %, prekoračenje i neiskorištene litre u prosincu. */
    public static function upozorenja(int $userId): array
    {
        $g = (int) now()->year;
        $kvota = DizelKvota::where('user_id', $userId)->where('godina', $g)->whereNotNull('odobreno_l')->where('odobreno_l', '>', 0)->first();
        if (! $kvota) {
            return [];
        }
        $iz = self::izracun($userId, $g, $kvota);
        $fmt = fn ($l) => number_format((float) $l, 0, ',', '.');
        $link = route('plavi-dizel');

        if ($iz['posto'] >= 100) {
            return [[
                'kljuc' => 'dizel-100-' . $g, 'naslov' => 'Plavi dizel: kvota je potrošena',
                'tekst' => 'Potrošeno ' . $fmt($iz['potroseno']) . ' od ' . $fmt($iz['odobreno']) . ' l. Višak se oduzima od kvote za ' . ($g + 1) . '.',
                'link' => $link, 'razina' => 'crveno',
            ]];
        }
        if ($iz['posto'] >= 80) {
            $prag = $iz['posto'] >= 90 ? 90 : 80;

            return [[
                'kljuc' => 'dizel-' . $prag . '-' . $g, 'naslov' => 'Plavi dizel: potrošeno ' . $iz['posto'] . ' % kvote',
                'tekst' => 'Ostalo još ' . $fmt($iz['ostalo']) . ' l od ' . $fmt($iz['odobreno']) . ' l za ' . $g . '.',
                'link' => $link, 'razina' => $prag === 90 ? 'crveno' : 'zuto',
            ]];
        }
        if ((int) now()->month === 12 && $iz['ostalo'] > 0) {
            return [[
                'kljuc' => 'dizel-ostatak-' . $g, 'naslov' => 'Plavi dizel: ostalo ' . $fmt($iz['ostalo']) . ' l',
                'tekst' => 'Neiskorištene litre ne prenose se u ' . ($g + 1) . '. Vrijede do 31.12.' . $g . '.',
                'link' => $link, 'razina' => 'info',
            ]];
        }

        return [];
    }
}
