<?php

namespace App\Http\Controllers;

use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\Prskanje;
use App\Support\Kalendar;
use App\Support\NaParceli;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /na-parceli {lat, lng, tocnost}: parcela na kojoj je korisnik + brzi unos, karence i uvjeti za prskanje. */
class NaParceliController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $p = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'tocnost' => 'nullable|numeric|min:0',
        ]);
        $user = $request->user();
        $lat = (float) $p['lat'];
        $lng = (float) $p['lng'];

        if (! Parcela::where('user_id', $user->id)->whereNull('arhivirana_at')->whereNotNull('lat')->exists()) {
            return response()->json(['parcele' => [], 'bez_karte' => true, 'uvjeti' => null]);
        }

        $danas = now()->startOfDay();
        $parcele = [];
        foreach (NaParceli::trazi($user, $lat, $lng) as $r) {
            $parcela = $r['parcela'];
            $kulture = Kultura::where('user_id', $user->id)->where('parcela_id', $parcela->id)->aktivne()->orderBy('naziv')->get(['id', 'naziv', 'posadjena_povrsina_ha']);
            $prskane = Prskanje::where('user_id', $user->id)->whereIn('kultura_id', $kulture->pluck('id'))->distinct()->pluck('kultura_id')->flip();

            $parcele[] = [
                'id' => $parcela->id,
                'oznaka' => Parcela::oznaka($parcela->arkod_broj, $parcela->rucno_ucrtana, $parcela->naziv),
                'm' => $r['m'],
                'unutra' => $r['unutra'],
                'blizu' => $r['m'] <= NaParceli::BLIZU_M,
                'kulture' => $kulture->map(fn ($k) => [
                    'naziv' => $k->naziv,
                    'ha' => $k->posadjena_povrsina_ha,
                    'prskanje' => route('prskanje', ['kultura' => $k->id]),
                    'ponovi' => isset($prskane[$k->id]) ? route('prskanje', ['kultura' => $k->id, 'ponovi' => 1]) : null,
                    'gnojidba' => route('gnojidba', ['kultura' => $k->id]),
                    'rad' => route('radovi', ['kultura' => $k->id]),
                    'berba' => route('berba', ['kultura' => $k->id]),
                ])->values(),
                'karence' => collect(Kalendar::karence($user, $danas, $danas, $parcela->id))
                    ->filter(fn ($k) => $k['do']->gt($danas))
                    ->sortByDesc(fn ($k) => $k['do']->timestamp)
                    ->map(fn ($k) => ['sredstvo' => $k['sredstvo'], 'kultura' => $k['kultura'], 'do' => $k['do']->format('d.m.Y.')])
                    ->unique(fn ($k) => $k['kultura'] . '|' . $k['sredstvo'])
                    ->values(),
            ];
        }

        return response()->json([
            'parcele' => $parcele,
            'bez_karte' => false,
            'uvjeti' => NaParceli::uvjeti($lat, $lng),
        ]);
    }
}
