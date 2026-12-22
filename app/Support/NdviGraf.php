<?php

namespace App\Support;

use Illuminate\Support\Collection;

/** SVG graf NDVI-ja kroz godinu: ova godina punom crtom, prošla isprekidano (os X = mjeseci). */
class NdviGraf
{
    private const W = 720;
    private const H = 260;
    private const L = 36;   // lijevi rub (oznake osi)
    private const R = 10;
    private const T = 12;
    private const B = 28;

    /** @param Collection<int, \App\Models\NdviMjerenje> $mjerenja */
    public static function svg(Collection $mjerenja, int $godina): string
    {
        $ova = $mjerenja->filter(fn ($m) => $m->datum->year === $godina);
        $prosla = $mjerenja->filter(fn ($m) => $m->datum->year === $godina - 1);

        $s = '<svg viewBox="0 0 '.self::W.' '.self::H.'" class="w-full h-auto" role="img" aria-label="NDVI kroz godinu">';
        // vodoravne linije 0 – 1
        foreach ([0, 0.2, 0.4, 0.6, 0.8, 1] as $v) {
            $y = self::y($v);
            $s .= '<line x1="'.self::L.'" x2="'.(self::W - self::R).'" y1="'.$y.'" y2="'.$y.'" stroke="#e5e7eb" stroke-width="1"/>';
            $s .= '<text x="'.(self::L - 6).'" y="'.($y + 4).'" text-anchor="end" font-size="11" fill="#6b7280">'.number_format($v, 1, ',', '').'</text>';
        }
        // mjeseci
        $mj = ['sij', 'velj', 'ožu', 'tra', 'svi', 'lip', 'srp', 'kol', 'ruj', 'lis', 'stu', 'pro'];
        foreach ($mj as $i => $naziv) {
            $x = self::x((int) date('z', mktime(0, 0, 0, $i + 1, 15, 2001)) + 1);
            $s .= '<text x="'.$x.'" y="'.(self::H - 8).'" text-anchor="middle" font-size="11" fill="#6b7280">'.$naziv.'</text>';
        }
        $s .= self::crta($prosla, '#9ca3af', '5 4', 'Prošla godina');
        $s .= self::crta($ova, '#15803d', null, 'Ova godina');
        foreach ($ova as $m) {
            $s .= '<circle cx="'.self::x($m->datum->dayOfYear).'" cy="'.self::y($m->srednji).'" r="3" fill="'.Copernicus::boja($m->srednji).'" stroke="#15803d" stroke-width="1">'
                .'<title>'.$m->datum->format('d.m.Y.').': '.NdviDohvat::broj($m->srednji).'</title></circle>';
        }

        return $s.'</svg>';
    }

    private static function crta(Collection $m, string $boja, ?string $isprekidano, string $naziv): string
    {
        if ($m->count() < 2) {
            return '';
        }
        $tocke = $m->sortBy('datum')->map(fn ($x) => self::x($x->datum->dayOfYear).','.self::y($x->srednji))->implode(' ');

        return '<polyline points="'.$tocke.'" fill="none" stroke="'.$boja.'" stroke-width="2" stroke-linejoin="round"'
            .($isprekidano ? ' stroke-dasharray="'.$isprekidano.'"' : '').'><title>'.$naziv.'</title></polyline>';
    }

    private static function x(int $danUGodini): float
    {
        return round(self::L + ($danUGodini - 1) / 365 * (self::W - self::L - self::R), 1);
    }

    private static function y(float $v): float
    {
        $v = max(-0.1, min(1, $v));

        return round(self::T + (1 - $v) * (self::H - self::T - self::B), 1);
    }
}
