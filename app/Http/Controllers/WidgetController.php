<?php

namespace App\Http\Controllers;

use App\Models\PlaniraniRad;
use App\Support\ProvjeraSzb;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /widget/danas: podaci za Android widget "AgroLog danas" (prijava = kolačići iz WebViewa aplikacije).
 * Radovi iz kalendara (kasne, danas i do 60 dana unaprijed), karence u tijeku i, uz ?mjesec=Y-m, svi događaji tog mjeseca po danima. Neprijavljen korisnik dobije prijavljen=false.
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
        // svi otvoreni planovi: kasne, danas i do 60 dana unaprijed (widget ih lista s klizačem; stari widget s 3 reda uzme prva tri)
        $planovi = PlaniraniRad::where('user_id', $user->id)->otvoreni()
            ->whereDate('datum', '<=', $danas->copy()->addDays(60))
            ->with('kultura.parcela')->orderBy('datum')->orderBy('id')->limit(50)->get();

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
                // boja crte lijevo = boja vrste rada kao u kalendaru aplikacije ('boja' je stanje roka)
                'kategorija' => \App\Support\Kalendar::GRUPE[isset(\App\Support\Kalendar::GRUPE[$p->vrsta]) ? $p->vrsta : 'plan'][1],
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
                    'kategorija' => \App\Support\Kalendar::GRUPE['karenca'][1],
                    'do' => $k['do']->format('d.m.Y.'),
                ];
            })->values();

        $danasIliKasni = $radovi->whereIn('boja', ['crveno', 'zuto'])->count();

        return response()->json([
            'prijavljen' => true,
            'datum' => $danas->format('d.m.'),
            'radovi' => $radovi->values(),
            'radova' => $radovi->count(),
            'danas' => $danasIliKasni,
            'kasni' => $radovi->where('boja', 'crveno')->count(),
            'karence' => $karence->take(20)->values(),
            'karenci' => $karence->count(),
            'prva_karenca' => $karence->first(),
            'kalendar' => $this->kalendar($user, $request->query('mjesec')),
        ]);
    }

    /**
     * Mjesec za widget u načinu kalendara (?mjesec=Y-m): svi događaji iz App\Support\Kalendar po danima mreže
     * (od ponedjeljka prije 1. do nedjelje nakon zadnjeg dana). Bez parametra null.
     *
     * @return array{mjesec: string, dani: array<string, array<int, array{naslov: string, opis: string, boja: string, url: ?string, plan: bool, kasni: bool}>>}|null
     */
    private function kalendar($user, $mjesec): ?array
    {
        if (! is_string($mjesec) || ! preg_match('/^(\d{4})-(\d{2})$/', $mjesec, $m) || (int) $m[2] < 1 || (int) $m[2] > 12) {
            return null;
        }
        $prvi = \Illuminate\Support\Carbon::create((int) $m[1], (int) $m[2], 1)->startOfDay();
        $dani = \App\Support\Kalendar::dogadaji($user, $prvi->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY), $prvi->copy()->endOfMonth()->endOfWeek(\Illuminate\Support\Carbon::SUNDAY))
            ->groupBy('datum')
            ->map(fn ($lista) => $lista->map(fn ($e) => [
                'naslov' => $e['naslov'],
                'opis' => collect([$e['kultura'], $e['parcela'], $e['detalj']])->filter()->implode(' · '),
                'boja' => $e['boja'],
                'url' => $e['link'],
                'plan' => (bool) $e['plan_id'],
                'kasni' => $e['stanje'] === 'kasni',
            ])->values());

        return ['mjesec' => $prvi->format('Y-m'), 'dani' => $dani];
    }

    private static function parcela($parcela): string
    {
        return $parcela->naziv ?: (string) $parcela->arkod_broj;
    }
}
