<?php

namespace App\Http\Controllers;

use App\Models\Gnojidba;
use App\Models\Kultura;
use App\Models\Parcela;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Priprema za Jedinstveni zahtjev (AGRONET): radni list s ARKOD parcelama i kulturama za prepisivanje
 * u listove B/B1, provjere prije podnošenja i podsjetnik. AgroLog ništa ne šalje Agenciji za plaćanja.
 */
class JedinstveniZahtjevController extends Controller
{
    /** Rokovi po godini zahtjeva iz pravilnika o izravnoj potpori (čl. 10 i 11). */
    public const ROKOVI = [
        2027 => ['od' => '07.01.2027.', 'do' => '17.05.2027.', 'izmjene' => '01.10.2027.', 'propis' => 'Pravilnik o provedbi izravne potpore poljoprivredi i IAKS mjera ruralnog razvoja za 2027. godinu (NN 102/2026)'],
    ];

    /** Kulture koje su leguminoze (eko-shema 31.05 i krmno proteinski usjevi). */
    private const LEGUMINOZE = ['soja', 'grašak', 'grah', 'bob', 'lucerna', 'djetelin', 'slanutak', 'leća', 'grahorica', 'lupina', 'esparzeta', 'smiljkita', 'stočni grašak'];

    private const POVRCE = ['rajčica', 'paprika', 'kupus', 'kelj', 'cvjetača', 'brokula', 'luk', 'češnjak', 'mrkva', 'peršin', 'celer', 'krastavac', 'tikvica', 'salata',
        'lubenica', 'dinja', 'patlidžan', 'špinat', 'blitva', 'cikla', 'poriluk', 'rotkvica', 'mahune', 'šparoga', 'jagoda', 'povrće'];

    public function ispis(Request $request): View
    {
        return view('jedinstveni-zahtjev-ispis', self::podaci($request->user()) + ['pdf' => false]);
    }

    public function pdf(Request $request): Response
    {
        $html = view('jedinstveni-zahtjev-ispis', self::podaci($request->user()) + ['pdf' => true])->render();

        $opcije = new \Dompdf\Options();
        $opcije->set('defaultFont', 'DejaVu Sans');
        $opcije->set('isRemoteEnabled', false);
        $opcije->set('tempDir', storage_path('framework/cache'));
        $opcije->set('fontCache', storage_path('framework/cache'));
        $dompdf = new \Dompdf\Dompdf($opcije);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="jedinstveni-zahtjev-' . self::godina() . '-priprema.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Godina zahtjeva: od lipnja se priprema sljedeća godina (rok za tekuću je tada prošao). */
    public static function godina(): int
    {
        return now()->month >= 6 ? now()->year + 1 : now()->year;
    }

    public static function podaci($user): array
    {
        $godina = self::godina();
        $parcele = Parcela::where('user_id', $user->id)->aktivne()
            ->with(['kulture' => fn ($q) => $q->whereNull('zavrsena_at')->orderBy('naziv')])
            ->orderBy('arkod_broj')
            ->get();

        // stajski gnoj ove godine po parceli (eko-shema 31.04 je za oranice)
        $sGnojem = Gnojidba::where('gnojidbe.user_id', $user->id)->where('organsko', true)
            ->whereYear('datum', now()->year)
            ->join('kulture', 'kulture.id', '=', 'gnojidbe.kultura_id')
            ->distinct()->pluck('kulture.parcela_id')->all();

        $redovi = $parcele->map(function (Parcela $p) use ($sGnojem) {
            $ha = (float) ($p->arkod_povrsina_ha ?: $p->povrsina_ha);
            $kulture = $p->kulture->map(fn (Kultura $k) => [
                'naziv' => trim($k->naziv),
                'ha' => (float) ($k->posadjena_povrsina_ha ?: $p->povrsina_ha),
                'trajni' => (bool) $k->trajni,
            ])->values();
            $vrsta = (string) $p->arkod_vrsta_uporabe;

            $napomene = [];
            if ($p->rucno_ucrtana) {
                $napomene[] = ['upozorenje', 'Nije u ARKOD-u: prije zahtjeva upišite je u podružnici Agencije.'];
            } elseif (! $p->arkod_provjereno_at) {
                $napomene[] = ['upozorenje', 'ARKOD podaci nisu provjereni: otvorite parcelu u AgroLogu i osvježite ARKOD.'];
            }
            if ($ha > 0 && $ha < 0.05) {
                $napomene[] = ['upozorenje', 'Manja od 0,05 ha: za takvu parcelu zahtjev se ne može podnijeti.'];
            }
            if ($p->arkod_povrsina_ha && abs((float) $p->arkod_povrsina_ha - (float) $p->povrsina_ha) > 0.01) {
                $napomene[] = ['info', 'U AgroLogu je upisano ' . self::ha($p->povrsina_ha) . ' ha, u ARKOD-u ' . self::ha($p->arkod_povrsina_ha) . ' ha. Mjerodavan je ARKOD.'];
            }
            if ($kulture->isEmpty()) {
                $napomene[] = ['upozorenje', 'Nema kulture: upišite što planirate (list B/B1).'];
            }
            if ($kulture->count() > 1) {
                $napomene[] = ['info', 'Više kultura na jednoj parceli: u zahtjevu svaka kultura je zasebna poljoprivredna parcela.'];
            }
            foreach ($kulture as $k) {
                foreach (self::moguceIntervencije($k['naziv']) as $h) {
                    $napomene[] = ['mogucnost', $k['naziv'] . ': ' . $h];
                }
            }
            if (in_array($p->id, $sGnojem, true) && str_contains(mb_strtolower($vrsta), 'oranic')) {
                $napomene[] = ['mogucnost', 'Ove godine gnojeno stajskim gnojem: provjerite eko-shemu 31.04 (stajski gnoj na oranicama).'];
            }

            return [
                'arkod' => $p->rucno_ucrtana ? '—' : (string) $p->arkod_broj,
                'naziv' => $p->naziv ?: ($p->rucno_ucrtana ? $p->arkod_broj : $p->arkod_naziv),
                'vrsta' => $vrsta,
                'ha' => $ha,
                'kulture' => $kulture,
                'trajni' => $kulture->isNotEmpty() && $kulture->every(fn ($k) => $k['trajni']),
                'napomene' => $napomene,
                'u_arkodu' => ! $p->rucno_ucrtana,
            ];
        });

        $uArkodu = $redovi->where('u_arkodu', true);
        $ukupnoHa = round($uArkodu->sum('ha'), 2);
        $kultureHa = $redovi->flatMap(fn ($r) => $r['kulture']);
        $leguminozeHa = round($kultureHa->filter(fn ($k) => self::jeLeguminoza($k['naziv']))->sum('ha'), 2);

        $provjere = [
            ['ok' => $ukupnoHa >= 1, 'tekst' => 'Najmanje 1 ha prihvatljive površine za izravna plaćanja (čl. 17): u ARKOD-u imate ' . self::ha($ukupnoHa) . ' ha.'],
            ['ok' => $ukupnoHa >= 0.5, 'tekst' => 'Najmanje 0,5 ha u ARKOD-u za IAKS mjere ruralnog razvoja (čl. 17 i 72).'],
            ['ok' => $redovi->where('u_arkodu', false)->isEmpty(), 'tekst' => 'Sve parcele su u ARKOD-u' . (($n = $redovi->where('u_arkodu', false)->count()) ? ' (' . $n . ' ručno ucrtanih nije)' : '') . '.'],
            ['ok' => $redovi->every(fn ($r) => $r['kulture']->isNotEmpty()), 'tekst' => 'Na svakoj parceli je upisana kultura' . (($n = $redovi->filter(fn ($r) => $r['kulture']->isEmpty())->count()) ? ' (' . $n . ' parcela bez kulture)' : '') . '.'],
        ];

        return [
            'user' => $user,
            'godina' => $godina,
            'rok' => self::ROKOVI[$godina] ?? null,
            'redovi' => $redovi,
            'ukupnoHa' => $ukupnoHa,
            'brojParcela' => $uArkodu->count(),
            'leguminozeHa' => $leguminozeHa,
            'leguminozeUdio' => $ukupnoHa > 0 ? (int) round($leguminozeHa / $ukupnoHa * 100) : 0,
            'provjere' => $provjere,
            'problema' => $redovi->sum(fn ($r) => collect($r['napomene'])->where(0, 'upozorenje')->count()),
        ];
    }

    /** Intervencije koje bi mogle doći u obzir za kulturu; samo podsjetnik, uvjete provjerava korisnik. */
    public static function moguceIntervencije(string $naziv): array
    {
        $n = mb_strtolower($naziv);
        $h = [];
        if (str_contains($n, 'šećerna repa')) {
            $h[] = 'proizvodno vezana potpora 32.07 Šećerna repa.';
        }
        if (self::jeLeguminoza($n)) {
            $h[] = 'leguminoza: provjerite 32.08 Krmno proteinski usjevi i eko-shemu 31.05 (najmanje 20 % leguminoza).';
        }
        if (str_contains($n, 'soja')) {
            $h[] = 'čuvajte račun i certifikat za sjeme soje (ili GMO analizu za vlastito sjeme), predaju se do 31.12.';
        }
        if (str_contains($n, 'konoplja')) {
            $h[] = 'industrijska konoplja: račun za certificirano sjeme i službene oznake do 31.12. te upis u Evidenciju proizvođača.';
        }
        if (Kultura::jeTrajniNaziv($n) && ! in_array($n, ['vinova loza', 'vinograd', 'maslina', 'maslinik', 'lavanda'], true)) {
            $h[] = 'voće: provjerite proizvodno vezanu potporu 32.06 Voće.';
        }
        foreach (self::POVRCE as $p) {
            if (str_contains($n, $p)) {
                $h[] = 'povrće: provjerite proizvodno vezanu potporu 32.05 Povrće.';
                break;
            }
        }

        return $h;
    }

    public static function jeLeguminoza(string $naziv): bool
    {
        $n = mb_strtolower($naziv);
        foreach (self::LEGUMINOZE as $l) {
            if (str_contains($n, $l)) {
                return true;
            }
        }

        return false;
    }

    public static function ha($v): string
    {
        return number_format((float) $v, 2, ',', '.');
    }
}
