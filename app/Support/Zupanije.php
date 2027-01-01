<?php

namespace App\Support;

/**
 * Hrvatske županije: naziv iz koordinata (granice geoBoundaries HRV ADM1, CC BY 4.0, u resources/data/zupanije.json; ništa se ne šalje van)
 * i prepoznavanje županije u tekstu ("Zadarske županije", "Grada Zagreba").
 */
class Zupanije
{
    public const NAZIVI = ['Bjelovarsko-bilogorska', 'Brodsko-posavska', 'Dubrovačko-neretvanska', 'Grad Zagreb', 'Istarska', 'Karlovačka',
        'Koprivničko-križevačka', 'Krapinsko-zagorska', 'Ličko-senjska', 'Međimurska', 'Osječko-baranjska', 'Požeško-slavonska',
        'Primorsko-goranska', 'Sisačko-moslavačka', 'Splitsko-dalmatinska', 'Šibensko-kninska', 'Varaždinska', 'Virovitičko-podravska',
        'Vukovarsko-srijemska', 'Zadarska', 'Zagrebačka'];

    private static ?array $granice = null;

    /** Županija u kojoj je točka, ili null izvan Hrvatske. Kad se granice preklapaju (Grad Zagreb u Zagrebačkoj), manja županija. */
    public static function zaTocku(float $lat, float $lng): ?string
    {
        self::$granice ??= json_decode(file_get_contents(resource_path('data/zupanije.json')), true);
        $nadjeno = null;
        $najmanja = INF;
        foreach (self::$granice as $z) {
            foreach ($z['poligoni'] as $poligon) {
                if (self::unutra($lng, $lat, $poligon[0]) && ($p = self::povrsina($poligon[0])) < $najmanja) {
                    $nadjeno = $z['naziv'];
                    $najmanja = $p;
                }
            }
        }

        return $nadjeno;
    }

    /** Naš naziv za oznaku ili tekst koji je točno županija ("Zadarska", "Zadarska županija"), inače null. */
    public static function izOznake(string $oznaka): ?string
    {
        $k = self::kljuc(preg_replace('/\s*županija\s*$/iu', '', trim($oznaka)));
        foreach (self::NAZIVI as $n) {
            if (self::kljuc($n) === $k) {
                return $n;
            }
        }

        return null;
    }

    /** Županije spomenute u tekstu (naslovu): "Osječko-baranjskoj županiji", "Grada Zagreba", "Zagrebačke županije". */
    public static function uTekstu(string $tekst): array
    {
        $t = self::kljuc($tekst);
        $nadjene = [];
        foreach (self::NAZIVI as $n) {
            $korijen = $n === 'Grad Zagreb' ? 'grad(a|u)? zagreb' : preg_quote(mb_substr(self::kljuc($n), 0, -1), '/');
            if (preg_match('/\b' . $korijen . '/u', $t)) {
                $nadjene[] = $n;
            }
        }

        return $nadjene;
    }

    public static function kljuc(string $t): string
    {
        return trim(preg_replace('/\s+/u', ' ', strtr(mb_strtolower($t), ['č' => 'c', 'ć' => 'c', 'š' => 's', 'ž' => 'z', 'đ' => 'd', '–' => '-'])));
    }

    /** Ray casting; prsten je [[lng, lat], ...]. */
    private static function unutra(float $x, float $y, array $prsten): bool
    {
        $u = false;
        for ($i = 0, $j = count($prsten) - 1; $i < count($prsten); $j = $i++) {
            [$xi, $yi] = $prsten[$i];
            [$xj, $yj] = $prsten[$j];
            if (($yi > $y) !== ($yj > $y) && $x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-12) + $xi) {
                $u = ! $u;
            }
        }

        return $u;
    }

    private static function povrsina(array $prsten): float
    {
        $s = 0;
        for ($i = 0, $j = count($prsten) - 1; $i < count($prsten); $j = $i++) {
            $s += ($prsten[$j][0] + $prsten[$i][0]) * ($prsten[$j][1] - $prsten[$i][1]);
        }

        return abs($s / 2);
    }
}
