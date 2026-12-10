<?php

namespace App\Http\Controllers;

use App\Models\Parcela;
use App\Support\ArkodServis;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Oblik parcele iz ARKOD-a za kartu na dashboardu; parcele bez spremljenog poligona dohvate ga jednom i spreme. */
class ParcelaArkodController extends Controller
{
    public function __invoke(Request $request, Parcela $parcela): JsonResponse
    {
        $vlasnik = $parcela->user_id === $request->user()->id;
        abort_unless($vlasnik || $request->user()->can('admin'), 404);
        $poligon = $parcela->arkod_poligon;

        if (! $parcela->arkod_poligon && ! $parcela->rucno_ucrtana) {
            try {
                $arkod = ArkodServis::dohvati($parcela->arkod_broj);
            } catch (\Throwable $e) {
                report($e);
                $arkod = null;
            }
            if ($arkod) {
                $polja = Parcela::arkodPolja($arkod);
                $poligon = $polja['arkod_poligon'] ?? null;
                // admin samo gleda: podatke korisnikove parcele mijenja jedino vlasnik
                if ($vlasnik) {
                    $parcela->update($polja);
                }
            }
        }

        return response()->json([
            'arkod'   => $parcela->arkod_broj,
            'poligon' => $poligon,
        ]);
    }
}
