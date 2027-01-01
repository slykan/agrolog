<?php

namespace App\Http\Controllers;

use App\Models\SavjetodavnaPreporuka;
use App\Support\Savjetodavna;
use App\Support\Zupanije;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Preporuke Savjetodavne službe za korisnikove županije (?zupanija=… ili ?sve=1); ?p=ID istakne preporuku iz pusha. */
class SavjetodavnaController extends Controller
{
    public function index(Request $request): View
    {
        $moje = Savjetodavna::zupanijeKorisnika($request->user());
        $odabrana = Zupanije::izOznake((string) $request->query('zupanija', ''));
        $sve = $request->boolean('sve') || (! $moje && ! $odabrana);
        $zupanije = $odabrana ? [$odabrana] : ($sve ? [] : $moje);

        $istaknuta = ($id = $request->integer('p')) ? SavjetodavnaPreporuka::find($id) : null;
        $preporuke = Savjetodavna::popis($zupanije)->reject(fn ($p) => $istaknuta && $p->id === $istaknuta->id)->values();

        return view('savjetodavna', compact('moje', 'odabrana', 'sve', 'zupanije', 'istaknuta', 'preporuke'));
    }
}
