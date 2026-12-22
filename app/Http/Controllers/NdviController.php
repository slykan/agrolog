<?php

namespace App\Http\Controllers;

use App\Models\NdviMjerenje;
use App\Models\Parcela;
use App\Support\Copernicus;
use App\Support\NdviGraf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** NDVI parcele: graf kroz godinu, usporedba s prošlom godinom i obojana satelitska snimka na karti. */
class NdviController extends Controller
{
    private function parcela(Request $request, Parcela $parcela): Parcela
    {
        abort_unless($parcela->user_id === $request->user()->id || $request->user()->can('admin'), 404);

        return $parcela;
    }

    public function show(Request $request, Parcela $parcela)
    {
        $this->parcela($request, $parcela);
        $mjerenja = NdviMjerenje::where('parcela_id', $parcela->id)->orderBy('datum')->get();
        $zadnje = $mjerenja->last();
        $godina = (int) ($zadnje?->datum->year ?? now()->year);

        // ista doba prošle godine (± 10 dana) za usporedbu
        $lani = $zadnje ? $mjerenja->filter(fn ($m) => abs($m->datum->diffInDays($zadnje->datum->copy()->subYear(), false)) <= 10)
            ->sortBy(fn ($m) => abs($m->datum->diffInDays($zadnje->datum->copy()->subYear(), false)))->first() : null;

        $snimke = $mjerenja->sortByDesc('datum')->take(12)->values();
        $odabrana = $snimke->first(fn ($m) => $m->datum->toDateString() === $request->query('datum')) ?? $snimke->first();

        return view('ndvi', [
            'parcela' => $parcela,
            'zadnje' => $zadnje,
            'lani' => $lani,
            'razlika' => $zadnje && $lani ? $zadnje->srednji - $lani->srednji : null,
            'okvir' => $parcela->arkod_poligon ? (fn ($o) => [[$o[0], $o[1]], [$o[2], $o[3]]])(Copernicus::okvir($parcela->arkod_poligon)) : null,
            'snimke' => $snimke,
            'odabrana' => $odabrana,
            'graf' => NdviGraf::svg($mjerenja, $godina),
            'godina' => $godina,
            'ukljuceno' => Copernicus::ukljuceno(),
        ]);
    }

    /** PNG snimka za dan koji postoji u mjerenjima te parcele; sprema se, pa se API zove samo jednom po danu i obliku. */
    public function slika(Request $request, Parcela $parcela, string $datum)
    {
        $this->parcela($request, $parcela);
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum) && $parcela->arkod_poligon, 404);
        abort_unless(NdviMjerenje::where('parcela_id', $parcela->id)->whereDate('datum', $datum)->exists(), 404);

        $put = 'ndvi/'.$parcela->id.'/'.$datum.'-'.substr(md5(json_encode($parcela->arkod_poligon)), 0, 8).'.png';
        if (! Storage::exists($put)) {
            try {
                Storage::put($put, Copernicus::slika($parcela->arkod_poligon, $datum));
            } catch (\Throwable $e) {
                report($e);
                abort(503, 'Satelitska snimka trenutno nije dostupna.');
            }
        }

        return response(Storage::get($put), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }
}
