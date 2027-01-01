<?php

namespace App\Http\Controllers;

use App\Models\AnalizaTla;
use App\Models\Parcela;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Analiza tla parcele: stanje (vrijedi 4 godine), upis nove s rezultatima (i za više parcela istim uzorkom) i povijest. */
class AnalizaTlaController extends Controller
{
    private function parcela(Request $request, Parcela $parcela): Parcela
    {
        abort_unless($parcela->user_id === $request->user()->id, 404);

        return $parcela;
    }

    public function show(Request $request, Parcela $parcela): View
    {
        $this->parcela($request, $parcela);

        return view('analiza-tla', [
            'parcela' => $parcela,
            'analize' => $parcela->analizeTla()->get(),
            'ostale' => Parcela::where('user_id', $parcela->user_id)->aktivne()->whereKeyNot($parcela->id)->orderBy('arkod_broj')
                ->get(['id', 'arkod_broj', 'naziv', 'rucno_ucrtana', 'povrsina_ha']),
        ]);
    }

    public function spremi(Request $request, Parcela $parcela): RedirectResponse
    {
        $this->parcela($request, $parcela);
        $uid = $request->user()->id;
        $broj = fn (float $max) => ['nullable', 'numeric', 'min:0', 'max:' . $max];
        $podaci = $request->validate([
            'datum' => ['required', 'date', 'after_or_equal:1990-01-01', 'before_or_equal:today'],
            'laboratorij' => ['nullable', 'string', 'max:150'],
            'oznaka_uzorka' => ['nullable', 'string', 'max:60'],
            'ph_kcl' => $broj(14), 'ph_h2o' => $broj(14), 'humus' => $broj(100), 'p2o5' => $broj(9999), 'k2o' => $broj(9999),
            'n_ukupni' => $broj(100), 'caco3' => $broj(100),
            'napomena' => ['nullable', 'string', 'max:1000'],
            'i_za' => ['nullable', 'array'],
            'i_za.*' => ['integer', Rule::exists('parcele', 'id')->where('user_id', $uid)->whereNull('arhivirana_at')],
        ], [], ['datum' => 'datum analize', 'ph_kcl' => 'pH (KCl)', 'ph_h2o' => 'pH (H₂O)', 'p2o5' => 'P₂O₅', 'k2o' => 'K₂O', 'caco3' => 'CaCO₃', 'n_ukupni' => 'ukupni dušik']);

        $zapis = collect($podaci)->except('i_za')->map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v)->all();
        $parcele = collect([$parcela->id])->merge($podaci['i_za'] ?? [])->unique();
        foreach ($parcele as $id) {
            AnalizaTla::create($zapis + ['user_id' => $uid, 'parcela_id' => $id]);
        }

        return redirect()->route('parcela.analiza-tla', $parcela)
            ->with('status', 'Analiza tla spremljena' . ($parcele->count() > 1 ? ' za ' . $parcele->count() . ' parcele' : '') . '. Podsjetit ćemo vas ' . AnalizaTla::PODSJETI_DANA . ' dana prije isteka.');
    }

    public function obrisi(Request $request, AnalizaTla $analiza): RedirectResponse
    {
        abort_unless($analiza->user_id === $request->user()->id, 404);
        $parcela = $analiza->parcela_id;
        $analiza->delete();

        return redirect()->route('parcela.analiza-tla', $parcela)->with('status', 'Analiza tla obrisana.');
    }
}
