<?php

namespace App\Support;

use Illuminate\Support\Collection;

/** SVG graf NDVI-ja kroz godinu: ova godina punom crtom, prošla isprekidano (os X = mjeseci). */
class NdviGraf
{
    private const VELIKI = ['W' => 720, 'H' => 260, 'L' => 36, 'R' => 10, 'T' => 12, 'B' => 28, 'font' => 11, 'tocka' => 3, 'crta' => 2];
    // mali graf na karti nadzorne ploče (oko 260 px širine): krupnija slova, svaki drugi mjesec
    private const MALI = ['W' => 330, 'H' => 160, 'L' => 30, 'R' => 6, 'T' => 8, 'B' => 22, 'font' => 14, 'tocka' => 3.5, 'crta' => 2.5];

    /** @var array<string, int|float> trenutne mjere (L = lijevi rub za oznake osi) */
    private static array $d = self::VELIKI;

    /** @param Collection<int, \App\Models\NdviMjerenje> $mjerenja */
    public static function svg(Collection $mjerenja, int $godina, bool $mali = false): string
    {
        self::$d = $mali ? self::MALI : self::VELIKI;
        $f = self::$d['font'];
        $ova = $mjerenja->filter(fn ($m) => $m->datum->year === $godina);
        $prosla = $mjerenja->filter(fn ($m) => $m->datum->year === $godina - 1);

        $s = '<svg viewBox="0 0 '.self::$d['W'].' '.self::$d['H'].'" class="w-full h-auto" role="img" aria-label="NDVI kroz godinu">';
        // vodoravne linije 0 – 1
        foreach ($mali ? [0, 0.5, 1] : [0, 0.2, 0.4, 0.6, 0.8, 1] as $v) {
            $y = self::y($v);
            $s .= '<line x1="'.self::$d['L'].'" x2="'.(self::$d['W'] - self::$d['R']).'" y1="'.$y.'" y2="'.$y.'" stroke="#e5e7eb" stroke-width="1"/>';
            $s .= '<text x="'.(self::$d['L'] - 6).'" y="'.($y + 4).'" text-anchor="end" font-size="'.$f.'" fill="#6b7280">'.number_format($v, 1, ',', '').'</text>';
        }
        // mjeseci
        $mj = ['sij', 'velj', 'ožu', 'tra', 'svi', 'lip', 'srp', 'kol', 'ruj', 'lis', 'stu', 'pro'];
        foreach ($mj as $i => $naziv) {
            if ($mali && $i % 2) {
                continue;
            }
            $x = self::x((int) date('z', mktime(0, 0, 0, $i + 1, 15, 2001)) + 1);
            $s .= '<text x="'.$x.'" y="'.(self::$d['H'] - 8).'" text-anchor="middle" font-size="'.$f.'" fill="#6b7280">'.$naziv.'</text>';
        }
        $s .= self::crta($prosla, '#9ca3af', '5 4', 'Prošla godina');
        $s .= self::crta($ova, '#15803d', null, 'Ova godina');
        foreach ($ova as $m) {
            $s .= '<circle cx="'.self::x($m->datum->dayOfYear).'" cy="'.self::y($m->srednji).'" r="'.self::$d['tocka'].'" fill="'.Copernicus::boja($m->srednji).'" stroke="#15803d" stroke-width="1">'
                .'<title>'.$m->datum->format('d.m.Y.').': '.NdviDohvat::broj($m->srednji).'</title></circle>';
        }

        return $s.'</svg>';
    }

    /**
     * Grafovi za kartu nadzorne ploče: prosjek NDVI-ja parcela po danu snimke (ponderiran površinom),
     * za sve parcele (ključ '') i za svaku kulturu posebno. Spremljeno 6 h, ključ se mijenja s novom snimkom.
     *
     * @param  Collection<int, \App\Models\Parcela>  $parcele  s učitanim kulturama
     * @return array{godina: int, grafovi: array<string, array{veliki: string, mali: string}>}|null
     */
    public static function zaKartu(Collection $parcele): ?array
    {
        $sNdvi = $parcele->filter(fn ($p) => $p->ndvi_datum && $p->arkod_poligon);
        if ($sNdvi->isEmpty()) {
            return null;
        }
        $kljuc = 'ndvi-graf-karta-v2-'.md5($sNdvi->map(fn ($p) => $p->id.':'.$p->ndvi_datum->toDateString().':'.$p->povrsina_ha.':'.
            $p->kulture->whereNull('zavrsena_at')->pluck('naziv')->join('|'))->join(','));

        return \Illuminate\Support\Facades\Cache::remember($kljuc, 6 * 3600, function () use ($sNdvi) {
            $godina = (int) $sNdvi->max(fn ($p) => $p->ndvi_datum->year);
            $mjerenja = \App\Models\NdviMjerenje::whereIn('parcela_id', $sNdvi->pluck('id'))
                ->where('datum', '>=', ($godina - 1).'-01-01')->get(['parcela_id', 'datum', 'srednji'])->groupBy('parcela_id');

            $skupine = ['' => $sNdvi];
            foreach ($sNdvi as $p) {
                foreach ($p->kulture->whereNull('zavrsena_at')->pluck('naziv')->map(fn ($n) => trim($n))->filter()->unique() as $k) {
                    $skupine[$k] = ($skupine[$k] ?? collect())->push($p);
                }
            }

            $grafovi = [];
            foreach ($skupine as $k => $skupina) {
                $poDanu = [];
                foreach ($skupina as $p) {
                    $ha = max(0.01, (float) $p->povrsina_ha);
                    foreach ($mjerenja->get($p->id, collect()) as $m) {
                        $d = $m->datum->toDateString();
                        $poDanu[$d] ??= [0.0, 0.0];
                        $poDanu[$d][0] += $m->srednji * $ha;
                        $poDanu[$d][1] += $ha;
                    }
                }
                ksort($poDanu);
                $prosjek = collect($poDanu)->map(fn ($v, $d) => (object) ['datum' => \Illuminate\Support\Carbon::parse($d), 'srednji' => round($v[0] / $v[1], 3)])->values();
                if ($prosjek->isNotEmpty()) {
                    $grafovi[$k] = ['veliki' => self::svg($prosjek, $godina), 'mali' => self::svg($prosjek, $godina, true)];
                }
            }

            return ['godina' => $godina, 'grafovi' => $grafovi];
        });
    }

    private static function crta(Collection $m, string $boja, ?string $isprekidano, string $naziv): string
    {
        if ($m->count() < 2) {
            return '';
        }
        $tocke = $m->sortBy('datum')->map(fn ($x) => self::x($x->datum->dayOfYear).','.self::y($x->srednji))->implode(' ');

        return '<polyline points="'.$tocke.'" fill="none" stroke="'.$boja.'" stroke-width="'.self::$d['crta'].'" stroke-linejoin="round"'
            .($isprekidano ? ' stroke-dasharray="'.$isprekidano.'"' : '').'><title>'.$naziv.'</title></polyline>';
    }

    private static function x(int $danUGodini): float
    {
        return round(self::$d['L'] + ($danUGodini - 1) / 365 * (self::$d['W'] - self::$d['L'] - self::$d['R']), 1);
    }

    private static function y(float $v): float
    {
        $v = max(-0.1, min(1, $v));

        return round(self::$d['T'] + (1 - $v) * (self::$d['H'] - self::$d['T'] - self::$d['B']), 1);
    }
}
