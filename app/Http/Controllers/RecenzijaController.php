<?php

namespace App\Http\Controllers;

use App\Mail\PreporukaMail;
use App\Models\Recenzija;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/** Korisnik piše recenziju (ocjena 1–5 i tekst); objavljuje se na naslovnoj tek kad je admin odobri. */
class RecenzijaController extends Controller
{
    public function uredi(Request $request): View
    {
        $user = $request->user();

        return view('recenzija', [
            'recenzija' => $user->recenzija,
            'potpis' => $user->naziv_gospodarstva ?: $user->name,
            'mjesto' => $user->prezentacija?->mjesto,
        ]);
    }

    public function spremi(Request $request): RedirectResponse
    {
        $user = $request->user();
        $v = $request->validate([
            'ocjena' => 'required|integer|min:1|max:5',
            'tekst' => 'required|string|min:20|max:800',
            'potpis' => 'required|string|max:150',
            'mjesto' => 'nullable|string|max:100',
            'pristanak' => 'accepted',
        ], [
            'ocjena.required' => 'Odaberite ocjenu (1 do 5 biljaka).',
            'tekst.min' => 'Napišite barem jednu-dvije rečenice (najmanje 20 znakova).',
            'pristanak.accepted' => 'Potvrdite da se recenzija smije objaviti na naslovnoj stranici.',
        ]);

        $bila = $user->recenzija;
        $recenzija = Recenzija::updateOrCreate(['user_id' => $user->id], [
            'ocjena' => (int) $v['ocjena'],
            'tekst' => trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', $v['tekst']))),
            'potpis' => trim($v['potpis']),
            'mjesto' => blank($v['mjesto'] ?? null) ? null : trim($v['mjesto']),
            'odobreno_at' => null,   // svaka izmjena ide ponovno na pregled
            'skriveno_at' => null,
        ]);

        foreach (config('app.admin_emails') as $admin) {
            Mail::to($admin)->queue(new PreporukaMail(
                predmet: 'AgroLog — ' . ($bila ? 'izmijenjena' : 'nova') . ' recenzija: ' . $recenzija->potpis,
                naslov: str_repeat('🌱', $recenzija->ocjena) . ' ' . $recenzija->potpis,
                uvod: $recenzija->tekst,
                stavke: [$user->name . ' · ' . $user->email],
                link: route('admin.recenzije'),
                gumb: 'Pregledaj i odobri',
            ));
        }

        return redirect()->route('recenzija')->with('status', 'Hvala vam! Recenzija je poslana i bit će objavljena na naslovnoj stranici kad je pregledamo.');
    }

    public function kasnije(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['recenzija_kasnije_at' => now()])->save();

        return back();
    }

    public function obrisi(Request $request): RedirectResponse
    {
        $request->user()->recenzija?->delete();

        return redirect()->route('recenzija')->with('status', 'Recenzija je obrisana i više se ne prikazuje.');
    }

    // ---------------- admin

    public function admin(): View
    {
        return view('admin.recenzije', [
            'sve' => Recenzija::with('user:id,name,email')->orderByRaw('odobreno_at IS NOT NULL')->orderByRaw('skriveno_at IS NOT NULL')->latest('updated_at')->get(),
        ]);
    }

    public function odobri(Recenzija $recenzija): RedirectResponse
    {
        $recenzija->update(['odobreno_at' => now(), 'skriveno_at' => null]);
        if ($recenzija->user) {
            Mail::to($recenzija->user->email)->queue(new PreporukaMail(
                predmet: 'Vaša recenzija je objavljena na AgroLogu',
                naslov: 'Hvala na recenziji!',
                uvod: 'Vaša recenzija sada je vidljiva na naslovnoj stranici AgroLoga. Puno nam znači, a drugim poljoprivrednicima pomaže da se lakše odluče.',
                stavke: [str_repeat('🌱', $recenzija->ocjena) . ' „' . \Illuminate\Support\Str::limit($recenzija->tekst, 200) . '”'],
                link: route('home') . '#recenzije',
                gumb: 'Pogledaj na naslovnoj',
            ));
            // i push na mobitel / preglednik, dodir vodi na recenzije na naslovnoj
            $naslov = 'Hvala vam od AgroLoga! 🌱';
            $tekst = 'Vaša recenzija je objavljena na naslovnoj stranici. Puno nam znači i pomaže drugim poljoprivrednicima.';
            $url = route('home') . '#recenzije';
            try {
                \App\Support\MobilePush::korisniku($recenzija->user, $naslov, $tekst, $url);
                \App\Support\WebPush::korisniku($recenzija->user, $naslov, $tekst, $url);
            } catch (\Throwable $e) {
                report($e);   // push nije obavezan, odobrenje ostaje
            }
        }

        return back()->with('status', 'Objavljeno: ' . $recenzija->potpis);
    }

    public function sakrij(Recenzija $recenzija): RedirectResponse
    {
        $recenzija->update(['skriveno_at' => now()]);

        return back()->with('status', 'Skriveno: ' . $recenzija->potpis);
    }
}
