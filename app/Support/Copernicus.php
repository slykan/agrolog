<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sentinel-2 NDVI preko Copernicus Data Space Ecosystema (Sentinel Hub API, besplatna kvota).
 * Ključevi: CDSE_CLIENT_ID / CDSE_CLIENT_SECRET u .env (OAuth klijent, client credentials).
 * Poligon parcele je u bazi [[lat, lng], ...]; API traži GeoJSON [lng, lat] u CRS84.
 */
class Copernicus
{
    private const TOKEN_URL = 'https://identity.dataspace.copernicus.eu/auth/realms/CDSE/protocol/openid-connect/token';
    private const API = 'https://sh.dataspace.copernicus.eu/api/v1';

    /** SCL klase koje se ne računaju: bez podataka, zasićeno, sjena oblaka, oblaci, cirusi, snijeg. */
    private const LOSE_SCL = '[0, 1, 3, 8, 9, 10, 11]';

    /** Udio čistih piksela parcele ispod kojeg se snimka ne uzima (oblaci). */
    public const MIN_CISTO = 0.6;

    public static function ukljuceno(): bool
    {
        return (bool) config('services.cdse.client_id') && (bool) config('services.cdse.client_secret');
    }

    private static function token(): string
    {
        return Cache::remember('cdse-token', 1500, function () {
            $r = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
                'grant_type' => 'client_credentials',
                'client_id' => config('services.cdse.client_id'),
                'client_secret' => config('services.cdse.client_secret'),
            ]);
            if (! $r->ok() || ! $r->json('access_token')) {
                throw new RuntimeException('Copernicus prijava nije uspjela: HTTP '.$r->status());
            }

            return $r->json('access_token');
        });
    }

    /** Zahtjev prema API-ju: kod 429 (ograničenje brzine besplatne kvote) pričeka i pokuša ponovno, do 3 puta. */
    private static function http(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withToken(self::token())
            ->retry([5000, 15000, 30000], when: fn ($e) => $e instanceof \Illuminate\Http\Client\RequestException && $e->response->status() === 429, throw: false);
    }

    /** GeoJSON geometrija parcele (zatvoren prsten, [lng, lat]). */
    public static function geometrija(array $poligon): array
    {
        $prsten = array_map(fn ($t) => [(float) $t[1], (float) $t[0]], $poligon);
        if ($prsten[0] !== end($prsten)) {
            $prsten[] = $prsten[0];
        }

        return ['type' => 'Polygon', 'coordinates' => [$prsten]];
    }

    /** [minLat, minLng, maxLat, maxLng] */
    public static function okvir(array $poligon): array
    {
        $lat = array_column($poligon, 0);
        $lng = array_column($poligon, 1);

        return [min($lat), min($lng), max($lat), max($lng)];
    }

    /**
     * Srednji NDVI parcele po danu snimanja između dva datuma (Y-m-d), samo dani s dovoljno čistih piksela.
     *
     * @return list<array{datum: string, srednji: float, min: float, max: float, cisto: float}>
     */
    public static function statistika(array $poligon, string $od, string $do): array
    {
        $evalscript = <<<'JS'
//VERSION=3
function setup() {
  return {
    input: [{ bands: ["B04", "B08", "SCL", "dataMask"] }],
    output: [
      { id: "ndvi", bands: 1, sampleType: "FLOAT32" },
      { id: "dataMask", bands: 1 }
    ]
  };
}
function evaluatePixel(s) {
  const lose = LOSE_SCL;
  const ndvi = (s.B08 + s.B04) > 0 ? (s.B08 - s.B04) / (s.B08 + s.B04) : 0;
  return { ndvi: [ndvi], dataMask: [s.dataMask && !lose.includes(s.SCL) ? 1 : 0] };
}
JS;
        $evalscript = str_replace('LOSE_SCL', self::LOSE_SCL, $evalscript);

        $r = self::http()->timeout(90)->post(self::API.'/statistics', [
            'input' => [
                'bounds' => [
                    'geometry' => self::geometrija($poligon),
                    'properties' => ['crs' => 'http://www.opengis.net/def/crs/OGC/1.3/CRS84'],
                ],
                'data' => [[
                    'type' => 'sentinel-2-l2a',
                    'dataFilter' => ['mosaickingOrder' => 'leastCC', 'maxCloudCoverage' => 90],
                ]],
            ],
            'aggregation' => [
                'timeRange' => ['from' => $od.'T00:00:00Z', 'to' => $do.'T23:59:59Z'],
                'aggregationInterval' => ['of' => 'P1D'],
                'evalscript' => $evalscript,
                'resx' => 0.0001,
                'resy' => 0.0001,
            ],
            'calculations' => ['default' => (object) []],
        ]);
        if (! $r->ok()) {
            throw new RuntimeException('Copernicus statistika: HTTP '.$r->status().' '.mb_substr($r->body(), 0, 300));
        }

        // sampleCount broji i točke izvan parcele (pravokutnik oko nje); udio čistih se računa prema broju točaka
        // same parcele: iz površine ili, ako je veći, najveći broj valjanih točaka u odgovoru (potpuno vedar dan)
        $podaci = $r->json('data') ?? [];
        $f = deg2rad(array_sum(array_column($poligon, 0)) / count($poligon));
        $naParceli = Poligon::ha($poligon) * 10_000 / ((0.0001 * 111_320) * (0.0001 * 111_320 * cos($f)));
        foreach ($podaci as $d) {
            $s = $d['outputs']['ndvi']['bands']['B0']['stats'] ?? [];
            $naParceli = max($naParceli, ($s['sampleCount'] ?? 0) - ($s['noDataCount'] ?? 0));
        }

        $dani = [];
        foreach ($podaci as $d) {
            $s = $d['outputs']['ndvi']['bands']['B0']['stats'] ?? null;
            if (! $s || ! isset($s['mean']) || ! is_numeric($s['mean']) || empty($s['sampleCount']) || $naParceli <= 0) {
                continue;
            }
            $cisto = min(1, ($s['sampleCount'] - ($s['noDataCount'] ?? 0)) / $naParceli);
            if ($cisto < self::MIN_CISTO) {
                continue;
            }
            $dani[] = [
                'datum' => substr($d['interval']['from'], 0, 10),
                'srednji' => round((float) $s['mean'], 3),
                'min' => round((float) $s['min'], 3),
                'max' => round((float) $s['max'], 3),
                'cisto' => round($cisto, 2),
            ];
        }

        return $dani;
    }

    /** Obojana NDVI slika parcele (PNG, prozirno izvan parcele) za jedan dan snimanja. */
    public static function slika(array $poligon, string $datum): string
    {
        [$minLat, $minLng, $maxLat, $maxLng] = self::okvir($poligon);
        $visinaM = ($maxLat - $minLat) * 111_320;
        $sirinaM = ($maxLng - $minLng) * 111_320 * cos(deg2rad(($minLat + $maxLat) / 2));
        // oko 2 m po točki (Sentinel je 10 m, bikubno se izgladi), najviše 640 px po strani
        $mjerilo = min(1, 640 / max(1, max($visinaM, $sirinaM) / 2));
        $w = max(16, (int) round($sirinaM / 2 * $mjerilo));
        $h = max(16, (int) round($visinaM / 2 * $mjerilo));

        $evalscript = <<<'JS'
//VERSION=3
function setup() {
  return { input: ["B04", "B08", "SCL", "dataMask"], output: { bands: 4 } };
}
const rampa = [
  [-0.2, 0xbfbfbf], [0.0, 0xc49a6c], [0.2, 0xecd27a], [0.35, 0xc9df6a],
  [0.5, 0x8cc84b], [0.65, 0x4fa83d], [0.8, 0x1f7a2e], [1.0, 0x0b4f1d]
];
const boja = new ColorRampVisualizer(rampa);
function evaluatePixel(s) {
  if (!s.dataMask) return [0, 0, 0, 0];
  if (LOSE_SCL.includes(s.SCL)) return [0.85, 0.85, 0.85, 0.75];
  const ndvi = (s.B08 + s.B04) > 0 ? (s.B08 - s.B04) / (s.B08 + s.B04) : 0;
  const c = boja.process(ndvi);
  return [c[0], c[1], c[2], 1];
}
JS;
        $evalscript = str_replace('LOSE_SCL', self::LOSE_SCL, $evalscript);

        $r = self::http()->timeout(60)->accept('image/png')->post(self::API.'/process', [
            'input' => [
                'bounds' => [
                    'geometry' => self::geometrija($poligon),
                    'properties' => ['crs' => 'http://www.opengis.net/def/crs/OGC/1.3/CRS84'],
                ],
                'data' => [[
                    'type' => 'sentinel-2-l2a',
                    'dataFilter' => [
                        'timeRange' => ['from' => $datum.'T00:00:00Z', 'to' => $datum.'T23:59:59Z'],
                        'mosaickingOrder' => 'leastCC',
                    ],
                    'processing' => ['upsampling' => 'BICUBIC'],
                ]],
            ],
            'output' => [
                'width' => $w,
                'height' => $h,
                'responses' => [['identifier' => 'default', 'format' => ['type' => 'image/png']]],
            ],
            'evalscript' => $evalscript,
        ]);
        if (! $r->ok() || ! str_starts_with($r->body(), "\x89PNG")) {
            throw new RuntimeException('Copernicus slika: HTTP '.$r->status().' '.mb_substr($r->body(), 0, 300));
        }

        return $r->body();
    }

    /** Opis vrijednosti za poljoprivrednika. */
    public static function opis(?float $ndvi): string
    {
        return match (true) {
            $ndvi === null => 'nema podatka',
            $ndvi < 0.15 => 'golo tlo ili bez vegetacije',
            $ndvi < 0.3 => 'slaba vegetacija',
            $ndvi < 0.5 => 'umjerena vegetacija',
            $ndvi < 0.7 => 'dobra vegetacija',
            default => 'bujna vegetacija',
        };
    }

    /** Boja za vrijednost (ista ljestvica kao slika). */
    public static function boja(?float $ndvi): string
    {
        return match (true) {
            $ndvi === null => '#9ca3af',
            $ndvi < 0.15 => '#c49a6c',
            $ndvi < 0.3 => '#d9b84a',
            $ndvi < 0.5 => '#a3c94f',
            $ndvi < 0.7 => '#4fa83d',
            default => '#1f7a2e',
        };
    }
}
