<?php

namespace App\Http\Controllers;

use App\Mail\PreporukaMail;
use App\Models\PrijavaSadrzaja;
use App\Models\Prezentacija;
use App\Models\Proizvod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/** "Prijavi sadržaj": posjetitelj prijavljuje prezentaciju ili proizvod, admin pregledava i uklanja (Apple 1.2, DSA). */
class PrijavaSadrzajaController extends Controller
{
    public function spremi(Request $request)
    {
        // zamka za robote: skriveno polje mora ostati prazno
        if (filled($request->input('web_adresa'))) {
            return $this->odgovor($request);
        }
        $v = $request->validate([
            'tip' => ['required', Rule::in(['prezentacija', 'proizvod'])],
            'predmet_id' => ['required', 'integer'],
            'razlog' => ['required', Rule::in(array_keys(PrijavaSadrzaja::RAZLOZI))],
            'poruka' => ['nullable', 'string', 'max:2000'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);
        $predmet = $v['tip'] === 'prezentacija' ? Prezentacija::find($v['predmet_id']) : Proizvod::find($v['predmet_id']);
        abort_unless($predmet, 404);

        $ipHash = hash('sha256', $request->ip().'|'.config('app.key'));
        // ista osoba isti sadržaj: jedna otvorena prijava dovoljna
        $vec = PrijavaSadrzaja::where('tip', $v['tip'])->where('predmet_id', $predmet->id)
            ->where('status', 'nova')->where('ip_hash', $ipHash)->exists();
        if (! $vec) {
            $prijava = PrijavaSadrzaja::create($v + [
                'user_id' => $request->user()?->id,
                'email' => $v['email'] ?? $request->user()?->email,
                'ip_hash' => $ipHash,
            ]);
            $this->javiAdminima($prijava, $predmet);
        }

        return $this->odgovor($request);
    }

    private function odgovor(Request $request)
    {
        $poruka = 'Hvala, prijava je zaprimljena. Pregledat ćemo je u roku od 24 sata.';

        return $request->expectsJson() ? response()->json(['ok' => true, 'poruka' => $poruka]) : back()->with('status', $poruka);
    }

    private function javiAdminima(PrijavaSadrzaja $p, $predmet): void
    {
        $naziv = $p->tip === 'prezentacija' ? 'Gospodarstvo: '.$predmet->naziv : 'Proizvod: '.$predmet->naziv;
        $url = $p->tip === 'prezentacija' ? route('gospodarstvo', $predmet->slug) : route('trznica.proizvod', $predmet->id);
        try {
            Mail::to(config('app.admin_emails'))->queue(new PreporukaMail(
                predmet: '⚠️ Prijava sadržaja: '.$predmet->naziv,
                naslov: 'Prijavljen sadržaj na AgroLogu',
                uvod: 'Posjetitelj je prijavio sadržaj kao neprimjeren. Pregledaj ga i po potrebi ukloni u adminu (Apple traži odgovor u roku od 24 sata).',
                stavke: array_filter([$naziv, 'Razlog: '.$p->razlogTekst(), $p->poruka ? 'Poruka: '.$p->poruka : null, $p->email ? 'Prijavio: '.$p->email : 'Prijavio: anonimno', 'Stranica: '.$url]),
                link: route('admin.prijave'),
                gumb: 'Otvori prijave',
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function admin(Request $request)
    {
        $status = in_array($request->query('status'), ['nova', 'uklonjeno', 'odbaceno', 'sve'], true) ? $request->query('status') : 'nova';
        $prijave = PrijavaSadrzaja::with('user')
            ->when($status !== 'sve', fn ($q) => $q->where('status', $status))
            ->latest()->paginate(50)->withQueryString();
        $broj = PrijavaSadrzaja::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');

        return view('admin.prijave', compact('prijave', 'status', 'broj'));
    }

    /** Ukloni: prezentacija se skriva (kao odbijanje, vlasnik dobije mail), proizvod se briše. */
    public function ukloni(PrijavaSadrzaja $prijava)
    {
        $predmet = $prijava->predmet();
        if ($predmet instanceof Prezentacija) {
            app(PrezentacijaController::class)->odbij(
                new Request(['razlog' => 'Uklonjeno nakon prijave: '.$prijava->razlogTekst().'. Za pojašnjenje pišite na info@agro-log.app.']),
                $predmet
            );
        } elseif ($predmet instanceof Proizvod) {
            Prezentacija::obrisiSliku($predmet->slika);
            $predmet->delete();
        }
        $this->zatvori($prijava, 'uklonjeno');

        return back()->with('status', 'Sadržaj je uklonjen.');
    }

    public function odbaci(PrijavaSadrzaja $prijava)
    {
        $this->zatvori($prijava, 'odbaceno');

        return back()->with('status', 'Prijava je odbačena, sadržaj ostaje.');
    }

    private function zatvori(PrijavaSadrzaja $prijava, string $status): void
    {
        // sve otvorene prijave istog sadržaja zatvaraju se zajedno
        PrijavaSadrzaja::where('tip', $prijava->tip)->where('predmet_id', $prijava->predmet_id)->where('status', 'nova')
            ->update(['status' => $status, 'rijesio_id' => auth()->id(), 'rijeseno_at' => now()]);
    }
}
