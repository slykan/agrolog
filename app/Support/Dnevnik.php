<?php

namespace App\Support;

use App\Models\Aktivnost;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Dnevnik aktivnosti za admina (/admin/aktivnosti). Bilježenje nikad ne smije srušiti zahtjev: sve je u try/catch.
 */
class Dnevnik
{
    /** Modeli čiji se unosi, izmjene i brisanja bilježe: klasa => modul. */
    public const MODELI = [
        \App\Models\Parcela::class      => 'Parcele',
        \App\Models\Kultura::class      => 'Kulture',
        \App\Models\Prskanje::class     => 'Prskanje',
        \App\Models\Gnojidba::class     => 'Gnojidba',
        \App\Models\Berba::class        => 'Berba',
        \App\Models\Rad::class          => 'Ostali radovi',
        \App\Models\Stroj::class        => 'Mehanizacija',
        \App\Models\StrojServis::class  => 'Mehanizacija',
        \App\Models\StrojRok::class     => 'Mehanizacija',
        \App\Models\OpciTrosak::class   => 'Troškovi',
        \App\Models\GorivoDan::class    => 'Troškovi',
        \App\Models\Ruta::class         => 'Troškovi',
        \App\Models\Skladiste::class    => 'Skladište',
        \App\Models\SkladisteUlaz::class => 'Skladište',
        \App\Models\PlaniraniRad::class => 'Kalendar',
        \App\Models\Prezentacija::class => 'Gospodarstvo',
        \App\Models\Proizvod::class     => 'Tržnica',
    ];

    /** Stupci čija promjena nije radnja korisnika (sustav ih sam osvježava). */
    private const SUSTAVNI_STUPCI = ['updated_at', 'arkod_provjereno_at', 'podsjetnik_poslan_at', 'istek_poslan_at', 'detalji_at'];

    /** Nazivi stranica po imenu rute. */
    public const STRANICE = [
        'dashboard' => 'Naslovna (dashboard)', 'parcele' => 'Parcele', 'parcele.ispis' => 'Parcele – ispis', 'parcele.pdf' => 'Parcele – PDF',
        'gnojidba' => 'Gnojidba', 'prskanje' => 'Prskanje', 'berba' => 'Berba', 'radovi' => 'Ostali radovi', 'eko-sheme' => 'Eko sheme',
        'kalendar' => 'Kalendar', 'skladiste' => 'Skladište', 'mehanizacija' => 'Mehanizacija', 'troskovi' => 'Troškovi',
        'izvjestaji' => 'Izvještaji', 'izvjestaji.ispis' => 'Izvještaj – ispis', 'izvjestaji.pdf' => 'Izvještaj – PDF',
        'izvjestaji.gnojidba.csv' => 'Gnojidba CSV', 'izvjestaji.berba.csv' => 'Berba CSV', 'izvjestaji.skladiste.csv' => 'Skladište CSV',
        'prskanje.csv' => 'Prskanje CSV', 'prskanje.xlsx' => 'Prskanje Excel', 'jedinstveni-zahtjev' => 'Jedinstveni zahtjev',
        'jedinstveni-zahtjev.pdf' => 'Jedinstveni zahtjev – PDF', 'profile.edit' => 'Profil', 'klijenti' => 'Klijenti (savjetnik)',
        'klijenti.preporuke' => 'Preporuke (savjetnik)', 'preporuke.index' => 'Preporuke', 'trznica' => 'Tržnica', 'trznica.moji' => 'Moji proizvodi',
        'trznica.proizvod' => 'Tržnica – proizvod', 'gospodarstva' => 'Gospodarstva', 'gospodarstvo' => 'Gospodarstvo (javno)',
        'prezentacija.uvod' => 'Predstavite gospodarstvo', 'novosti' => 'Novosti', 'novost' => 'Novost', 'vodici' => 'Vodiči', 'vodic' => 'Vodič',
        'alati' => 'Alati', 'alat' => 'Alat', 'contact' => 'Kontakt', 'oglasavanje' => 'Oglašavanje', 'na-parceli' => 'Na parceli sam',
    ];

    public static function zabiljezi(string $vrsta, ?string $modul, ?string $opis, array $dodatno = []): void
    {
        try {
            $request = request();
            $gospodarstvo = Auth::user();
            $savjetnik = $request->attributes->get('savjetnik');
            $tko = $dodatno['user_id'] ?? ($savjetnik?->id ?? $gospodarstvo?->id);
            if (! $tko) {
                return;   // cron, red čekanja, gost: ne bilježi se
            }
            unset($dodatno['user_id']);

            Aktivnost::create([
                'user_id'         => $tko,
                'gospodarstvo_id' => $gospodarstvo && $gospodarstvo->id !== $tko ? $gospodarstvo->id : null,
                'vrsta'           => $vrsta,
                'modul'           => $modul ? Str::limit($modul, 40, '') : null,
                'opis'            => $opis !== null ? Str::limit($opis, 250) : null,
                'url'             => Str::limit($dodatno['url'] ?? ($request->isMethod('GET') ? $request->getRequestUri() : null), 500, ''),
                'predmet_tip'     => $dodatno['predmet_tip'] ?? null,
                'predmet_id'      => $dodatno['predmet_id'] ?? null,
                'uredaj'          => self::uredaj($request),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function uredaj(Request $request): string
    {
        $ua = (string) $request->userAgent();
        if (str_contains($ua, 'AgroLogNative/')) {
            return 'app';
        }

        return preg_match('/Android|iPhone|iPad|iPod|Mobile/i', $ua) ? 'mobitel' : 'racunalo';
    }

    /** Poziva se iz AppServiceProvidera: created/updated/deleted za sve modele iz MODELI. */
    public static function slusajModele(): void
    {
        foreach (self::MODELI as $klasa => $modul) {
            $klasa::created(fn (Model $m) => self::model('unos', $m, $modul));
            $klasa::updated(function (Model $m) use ($modul) {
                if (array_diff(array_keys($m->getChanges()), self::SUSTAVNI_STUPCI)) {
                    self::model('izmjena', $m, $modul);
                }
            });
            $klasa::deleted(fn (Model $m) => self::model('brisanje', $m, $modul));
        }
    }

    private static function model(string $vrsta, Model $m, string $modul): void
    {
        if (! Auth::check()) {
            return;
        }
        $opis = null;
        try {
            $opis = self::opisModela($m);
            if ($vrsta === 'izmjena') {
                $polja = array_diff(array_keys($m->getChanges()), self::SUSTAVNI_STUPCI);
                $opis .= ' (' . implode(', ', array_slice($polja, 0, 6)) . (count($polja) > 6 ? '…' : '') . ')';
            }
        } catch (\Throwable $e) {
            report($e);
        }
        self::zabiljezi($vrsta, $modul, $opis, ['predmet_tip' => class_basename($m), 'predmet_id' => $m->getKey(), 'url' => null]);
    }

    private static function datum($d): string
    {
        return $d ? ' ' . \Illuminate\Support\Carbon::parse($d)->format('d.m.Y.') : '';
    }

    private static function broj($n): string
    {
        return $n === null ? '' : rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    }

    public static function opisModela(Model $m): string
    {
        $kultura = fn () => method_exists($m, 'kultura') && $m->kultura_id ? (' – ' . ($m->kultura?->naziv ?? '') . ($m->kultura?->parcela ? ' (' . ($m->kultura->parcela->naziv ?: $m->kultura->parcela->arkod_broj) . ')' : '')) : '';
        $stroj = fn () => $m->stroj_id ? ' – ' . (\App\Models\Stroj::find($m->stroj_id)?->naziv ?? 'stroj') : '';

        return trim(match (class_basename($m)) {
            'Parcela'      => 'Parcela ' . ($m->naziv ?: $m->arkod_broj) . ($m->povrsina_ha ? ', ' . self::broj($m->povrsina_ha) . ' ha' : ''),
            'Kultura'      => 'Kultura ' . $m->naziv . ' ' . $m->godina . ($m->parcela_id ? ' – ' . (\App\Models\Parcela::find($m->parcela_id)?->naziv ?: \App\Models\Parcela::find($m->parcela_id)?->arkod_broj) : ''),
            'Prskanje'     => ($m->trgovacki_naziv_sredstva ?: 'Prskanje') . self::datum($m->datum_tretiranja) . $kultura(),
            'Gnojidba'     => ($m->tip_gnojiva ?: 'Gnojidba') . ($m->kolicina_kg_ha ? ' ' . self::broj($m->kolicina_kg_ha) . ' kg/ha' : '') . self::datum($m->datum) . $kultura(),
            'Berba'        => 'Berba ' . self::broj($m->kolicina_kg) . ' ' . ($m->jedinica ?: 'kg') . self::datum($m->datum) . $kultura(),
            'Rad'          => ($m->vrsta ?: 'Rad') . self::datum($m->datum) . $kultura(),
            'Stroj'        => 'Stroj ' . $m->naziv . ($m->registracija ? ' (' . $m->registracija . ')' : ''),
            'StrojServis'  => 'Servis' . self::datum($m->datum) . $stroj() . ($m->opis ? ': ' . $m->opis : '') . ($m->trosak ? ', ' . self::broj($m->trosak) . ' €' : ''),
            'StrojRok'     => 'Rok ' . ($m->naziv ?: $m->vrsta) . ' do' . self::datum($m->datum_isteka) . $stroj(),
            'OpciTrosak'   => 'Trošak ' . $m->vrsta . ($m->opis ? ': ' . $m->opis : '') . ($m->iznos ? ', ' . self::broj($m->iznos) . ' €' : '') . self::datum($m->datum),
            'GorivoDan'    => 'Gorivo ' . self::broj($m->litara) . ' L' . self::datum($m->datum),
            'Ruta'         => 'Ruta ' . $m->naziv . ($m->km ? ', ' . self::broj($m->km) . ' km' : ''),
            'Skladiste'    => 'Skladište ' . $m->naziv,
            'SkladisteUlaz' => ($m->naziv ?: 'Ulaz') . ' ' . self::broj($m->kolicina) . ' ' . $m->jedinica . self::datum($m->datum),
            'PlaniraniRad' => 'Plan: ' . ($m->vrsta ?: '') . ($m->opis ? ' ' . $m->opis : '') . self::datum($m->datum),
            'Prezentacija' => 'Gospodarstvo ' . $m->naziv,
            'Proizvod'     => 'Proizvod ' . $m->naziv . ($m->cijena ? ', ' . self::broj($m->cijena) . ' €' : ''),
            default        => class_basename($m) . ' #' . $m->getKey(),
        });
    }

    /** Naziv otvorene stranice iz imena rute (inače putanja). */
    public static function nazivStranice(Request $request): array
    {
        $ime = $request->route()?->getName();
        $naziv = self::STRANICE[$ime] ?? ($ime ? Str::headline(str_replace(['.', '-'], ' ', $ime)) : '/' . ltrim($request->path(), '/'));
        $parametar = collect($request->route()?->parameters() ?? [])->map(fn ($v) => is_object($v) ? ($v->naziv ?? $v->name ?? $v->getKey()) : $v)->filter()->implode(', ');

        return [$naziv, $parametar ? $naziv . ': ' . $parametar : $naziv];
    }
}
