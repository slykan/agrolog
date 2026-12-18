<?php

namespace App\Support;

use App\Models\Parcela;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * "Na parceli sam": iz GPS točke mobitela nađe korisnikovu parcelu (unutar poligona ili najbližu)
 * i trenutne uvjete za prskanje na toj točki (Open-Meteo).
 */
class NaParceli
{
    /** Do ove udaljenosti od ruba parcela se nudi kao "vjerojatno ova" (rub njive, put uz njivu). */
    public const BLIZU_M = 300;

    /** Dalje od ovoga se ništa ne nudi. */
    public const MAX_M = 3000;

    /**
     * Parcele poredane po udaljenosti: [['parcela' => Parcela, 'm' => int, 'unutra' => bool], ...].
     * Ako je točka unutar neke parcele, vraćaju se samo te (preklapanje je moguće kod ručno ucrtanih).
     */
    public static function trazi(User $user, float $lat, float $lng): array
    {
        $parcele = Parcela::where('user_id', $user->id)->whereNull('arhivirana_at')
            ->whereNotNull('lat')->whereNotNull('lng')
            ->get(['id', 'naziv', 'arkod_broj', 'rucno_ucrtana', 'arkod_poligon', 'lat', 'lng', 'arkod_povrsina_ha']);

        $rez = [];
        foreach ($parcele as $p) {
            $poligon = self::prsten($p->arkod_poligon);
            if ($poligon) {
                $unutra = self::unutra($lat, $lng, $poligon);
                $m = $unutra ? 0 : self::doRuba($lat, $lng, $poligon);
            } else {
                $unutra = false;
                $m = self::metara($lat, $lng, (float) $p->lat, (float) $p->lng);
            }
            if ($m <= self::MAX_M) {
                $rez[] = ['parcela' => $p, 'm' => (int) round($m), 'unutra' => $unutra];
            }
        }
        usort($rez, fn ($a, $b) => $a['m'] <=> $b['m']);

        $unutar = array_values(array_filter($rez, fn ($r) => $r['unutra']));

        return $unutar ?: array_slice($rez, 0, 3);
    }

    /** Poligon kao lista [lat, lng]; prihvaća i ugniježđeni prvi prsten. Null ako nije upotrebljiv. */
    public static function prsten(mixed $poligon): ?array
    {
        if (is_array($poligon) && isset($poligon[0][0]) && is_array($poligon[0][0])) {
            $poligon = $poligon[0];
        }
        if (! is_array($poligon) || count($poligon) < 3) {
            return null;
        }
        foreach ($poligon as $t) {
            if (! is_array($t) || ! is_numeric($t[0] ?? null) || ! is_numeric($t[1] ?? null)) {
                return null;
            }
        }

        return $poligon;
    }

    /** Je li točka unutar poligona (ray casting; x = lng, y = lat). */
    public static function unutra(float $lat, float $lng, array $poligon): bool
    {
        $unutra = false;
        $n = count($poligon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$yi, $xi] = [(float) $poligon[$i][0], (float) $poligon[$i][1]];
            [$yj, $xj] = [(float) $poligon[$j][0], (float) $poligon[$j][1]];
            if ((($yi > $lat) !== ($yj > $lat)) && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) {
                $unutra = ! $unutra;
            }
        }

        return $unutra;
    }

    /** Najkraća udaljenost točke do ruba poligona u metrima (lokalna ravnina; dovoljno točno do nekoliko km). */
    public static function doRuba(float $lat, float $lng, array $poligon): float
    {
        $kx = 111320 * cos(deg2rad($lat));
        $ky = 110540;
        $min = INF;
        $n = count($poligon);
        for ($i = 0; $i < $n; $i++) {
            $a = $poligon[$i];
            $b = $poligon[($i + 1) % $n];
            $ax = ((float) $a[1] - $lng) * $kx;
            $ay = ((float) $a[0] - $lat) * $ky;
            $bx = ((float) $b[1] - $lng) * $kx;
            $by = ((float) $b[0] - $lat) * $ky;
            $dx = $bx - $ax;
            $dy = $by - $ay;
            $d2 = $dx * $dx + $dy * $dy;
            $t = $d2 > 0 ? max(0, min(1, -($ax * $dx + $ay * $dy) / $d2)) : 0;
            $min = min($min, hypot($ax + $t * $dx, $ay + $t * $dy));
        }

        return $min;
    }

    public static function metara(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $kx = 111320 * cos(deg2rad(($lat1 + $lat2) / 2));

        return hypot(($lng2 - $lng1) * $kx, ($lat2 - $lat1) * 110540);
    }

    /**
     * Uvjeti za prskanje sada na točki: vjetar i udari (km/h), temperatura, najveća vjerojatnost kiše u idućih 6 h.
     * Ocjena po istim pravilima kao prognoza na Početnoj; udari od 25 km/h su također razlog. Null ako Open-Meteo ne odgovori.
     */
    public static function uvjeti(float $lat, float $lng): ?array
    {
        $kljuc = 'uvjeti-' . round($lat, 2) . '-' . round($lng, 2);
        if (Cache::has($kljuc)) {
            return Cache::get($kljuc);
        }
        if (Cache::has('uvjeti-nedostupni')) {
            return null;
        }

        try {
            $r = Http::timeout(6)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => round($lat, 2), 'longitude' => round($lng, 2), 'timezone' => 'Europe/Zagreb',
                'current' => 'temperature_2m,wind_speed_10m,wind_gusts_10m,weather_code',
                'hourly' => 'precipitation_probability', 'forecast_hours' => 6,
            ]);
            $c = $r->successful() ? $r->json('current') : null;
            $kisa = $r->successful() ? (array) $r->json('hourly.precipitation_probability', []) : [];
        } catch (\Throwable) {
            $c = null;
        }
        if (! is_array($c) || ! isset($c['wind_speed_10m'])) {
            Cache::put('uvjeti-nedostupni', true, now()->addMinutes(5));

            return null;
        }

        $vjetar = (int) round((float) $c['wind_speed_10m']);
        $udari = (int) round((float) ($c['wind_gusts_10m'] ?? 0));
        $temp = (float) ($c['temperature_2m'] ?? 0);
        $kisa6h = (int) ($kisa ? max(array_map('intval', $kisa)) : 0);
        $razlozi = Prognoza::razlozi($vjetar, $kisa6h, $temp, $temp);
        if ($udari >= 25 && ! in_array('vjetar', $razlozi, true)) {
            $razlozi[] = 'udari vjetra';
        }
        [$ikona, $opis] = Prognoza::vrijeme((int) ($c['weather_code'] ?? 0));

        $u = [
            'ikona' => $ikona, 'opis' => $opis, 'vjetar' => $vjetar, 'udari' => $udari, 'temp' => (int) round($temp),
            'kisa_6h' => $kisa6h, 'povoljno' => $razlozi === [], 'razlog' => implode(', ', $razlozi),
        ];
        Cache::put($kljuc, $u, now()->addMinutes(15));

        return $u;
    }
}
