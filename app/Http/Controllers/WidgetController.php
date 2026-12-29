<?php

namespace App\Http\Controllers;

use App\Models\PlaniraniRad;
use App\Support\ProvjeraSzb;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /widget/danas: podaci za Android widget "AgroLog danas" (prijava = kolačići iz WebViewa aplikacije).
 * Radovi iz kalendara (kasne + danas + idućih 7 dana) i karence u tijeku. Neprijavljen korisnik dobije prijavljen=false.
 */
class WidgetController extends Controller
{
    private const DANI = ['ned', 'pon', 'uto', 'sri', 'čet', 'pet', 'sub'];

    public function danas(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['prijavljen' => false]);
        }

        $danas = now()->startOfDay();
        $planovi = PlaniraniRad::where('user_id', $user->id)->otvoreni()
            ->whereDate('datum', '<=', $danas->copy()->addDays(7))
            ->with('kultura.parcela')->orderBy('datum')->orderBy('id')->get();

        $radovi = $planovi->map(function (PlaniraniRad $p) use ($danas) {
            $dana = (int) $danas->diffInDays($p->datum->copy()->startOfDay(), false);
            [$oznaka, $boja] = match (true) {
                $dana < 0 => ['kasni ' . abs($dana) . ' d', 'crveno'],
                $dana === 0 => ['danas', 'zuto'],
                $dana === 1 => ['sutra', 'zeleno'],
                default => [self::DANI[$p->datum->dayOfWeek] . ' ' . $p->datum->format('d.m.'), 'zeleno'],
            };
            $vrsta = PlaniraniRad::VRSTE[$p->vrsta] ?? ucfirst($p->vrsta);
            $kultura = $p->kultura;

            return [
                'naslov' => $vrsta . ($kultura ? ' – ' . $kultura->naziv : ($p->opis ? ' – ' . $p->opis : '')),
                'opis' => collect([$kultura?->parcela ? self::parcela($kultura->parcela) : null, $kultura ? $p->opis : null])
                    ->filter()->implode(' · '),
                'oznaka' => $oznaka,
                'boja' => $boja,
                'url' => $p->linkZaUnos() ?? route('kalendar'),
            ];
        })->values();

        $karence = collect(ProvjeraSzb::aktivneKarence($user))
            ->sortBy(fn ($k) => $k['do']->timestamp)
            ->map(function ($k) use ($danas) {
                $dana = (int) $danas->diffInDays($k['do']->copy()->startOfDay(), false);

                return [
                    'naslov' => $k['kultura']->naziv . ($k['kultura']->parcela ? ' – ' . self::parcela($k['kultura']->parcela) : ''),
                    'oznaka' => $dana <= 1 ? 'smije od sutra' : 'još ' . $dana . ' dana',
                    'boja' => $dana <= 1 ? 'zeleno' : 'zuto',
                    'do' => $k['do']->format('d.m.Y.'),
                ];
            })->values();

        $danasIliKasni = $radovi->whereIn('boja', ['crveno', 'zuto'])->count();

        return response()->json([
            'prijavljen' => true,
            'datum' => $danas->format('d.m.'),
            'radovi' => $radovi->take(3)->values(),
            'radova' => $radovi->count(),
            'danas' => $danasIliKasni,
            'kasni' => $radovi->where('boja', 'crveno')->count(),
            'karence' => $karence->take(2)->values(),
            'karenci' => $karence->count(),
            'prva_karenca' => $karence->first(),
        ]);
    }

    private static function parcela($parcela): string
    {
        return $parcela->naziv ?: (string) $parcela->arkod_broj;
    }
}
