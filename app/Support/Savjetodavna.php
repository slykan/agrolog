<?php

namespace App\Support;

use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\SavjetodavnaPreporuka;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Preporuke za zaštitu bilja Savjetodavne službe (savjetodavna.mps.hr, javni WordPress API, kategorija 258).
 * Spremaju se naslov, kratki sažetak i poveznica na izvornu objavu; županija iz oznake ili naslova, sektor iz kategorije.
 * Nova preporuka s županijom ide pushem korisnicima koji u toj županiji imaju parcelu (i uzgajaju nešto iz tog sektora).
 */
class Savjetodavna
{
    public const API = 'https://savjetodavna.mps.hr/wp-json/wp/v2/';
    public const KATEGORIJA = 258;   // Preporuke za zaštitu bilja

    /** Kategorije WordPressa → sektor. */
    private const SEKTORI = [42 => 'ratarstvo', 260 => 'ratarstvo', 4547 => 'ratarstvo', 46 => 'vocarstvo', 257 => 'vocarstvo', 4551 => 'vocarstvo',
        45 => 'vinogradarstvo', 709 => 'vinogradarstvo', 4549 => 'vinogradarstvo'];

    /** Push samo za svježe objave (starije se samo spreme). */
    private const PUSH_DANA = 3;

    /** Županije parcela koje još nemaju županiju (iz koordinata). */
    public static function popuniZupanije(): int
    {
        $n = 0;
        Parcela::whereNull('zupanija')->whereNotNull('lat')->whereNotNull('lng')->select(['id', 'lat', 'lng'])
            ->chunkById(200, function ($parcele) use (&$n) {
                foreach ($parcele as $p) {
                    Parcela::whereKey($p->id)->update(['zupanija' => Zupanije::zaTocku((float) $p->lat, (float) $p->lng) ?? '']);
                    $n++;
                }
            });

        return $n;
    }

    /** Uvoz novih objava. Prvi put zadnjih 30 dana, i te se ne šalju pushem. @return int broj novih */
    public static function uvezi(): int
    {
        $prviPut = ! SavjetodavnaPreporuka::exists();
        $od = $prviPut ? now()->subDays(30) : SavjetodavnaPreporuka::max('objavljeno_at');
        $novih = 0;
        for ($stranica = 1; $stranica <= 5; $stranica++) {
            $o = Http::timeout(20)->acceptJson()->withUserAgent('AgroLog (agro-log.app)')->get(self::API . 'posts', [
                'categories' => self::KATEGORIJA, 'per_page' => 50, 'page' => $stranica, 'orderby' => 'date', 'order' => 'desc',
                'after' => Carbon::parse($od)->subDay()->format('Y-m-d\TH:i:s'),
                '_fields' => 'id,date,link,title,excerpt,tags,categories',
            ]);
            if (! $o->successful() || ! is_array($o->json())) {
                break;
            }
            $objave = $o->json();
            $oznake = self::oznake(collect($objave)->pluck('tags')->flatten()->unique()->all());
            foreach ($objave as $p) {
                if (! isset($p['id'], $p['link']) || SavjetodavnaPreporuka::where('wp_id', $p['id'])->exists() || ! str_starts_with($p['link'], 'https://savjetodavna.mps.hr/')) {
                    continue;
                }
                $naslov = self::tekst($p['title']['rendered'] ?? '');
                $zupanije = collect($p['tags'] ?? [])->map(fn ($t) => isset($oznake[$t]) ? Zupanije::izOznake($oznake[$t]) : null)->filter()
                    ->merge(Zupanije::uTekstu($naslov))->unique()->sort()->values()->all();
                SavjetodavnaPreporuka::create([
                    'wp_id' => $p['id'], 'objavljeno_at' => Carbon::parse($p['date'], 'Europe/Zagreb'), 'naslov' => mb_substr($naslov, 0, 300), 'link' => $p['link'],
                    'sazetak' => \Illuminate\Support\Str::limit(self::tekst($p['excerpt']['rendered'] ?? ''), 320),
                    'zupanije' => $zupanije,
                    'sektori' => collect($p['categories'] ?? [])->map(fn ($c) => self::SEKTORI[$c] ?? null)->filter()->unique()->values()->all(),
                    'poslano_at' => $prviPut ? now() : null,
                ]);
                $novih++;
            }
            if (count($objave) < 50) {
                break;
            }
        }

        return $novih;
    }

    /** Push za neposlane svježe preporuke: jedna obavijest po korisniku (i kad ih je više). @return int broj korisnika */
    public static function posalji(): int
    {
        $nove = SavjetodavnaPreporuka::whereNull('poslano_at')->orderBy('objavljeno_at')->get();
        if ($nove->isEmpty()) {
            return 0;
        }
        $zaPush = $nove->filter(fn ($p) => $p->zupanije && $p->objavljeno_at->gte(now()->subDays(self::PUSH_DANA)));
        SavjetodavnaPreporuka::whereIn('id', $nove->pluck('id'))->update(['poslano_at' => now()]);   // i kad push ne uspije: ne ponavlja se
        if ($zaPush->isEmpty()) {
            return 0;
        }

        $zupanije = $zaPush->pluck('zupanije')->flatten()->unique()->all();
        $korisnici = User::where('push_obavijesti', true)
            ->where(fn ($q) => $q->whereHas('pushPretplate')->orWhereHas('mobilePushDevices'))
            ->whereIn('id', Parcela::aktivne()->whereIn('zupanija', $zupanije)->select('user_id'))
            ->get();

        $poslano = 0;
        foreach ($korisnici as $user) {
            $moje = self::zupanijeKorisnika($user);
            $sektori = self::sektoriKorisnika($user);
            $za = $zaPush->filter(fn ($p) => array_intersect($p->zupanije, $moje) && self::zanima($p, $sektori))->values();
            if ($za->isEmpty()) {
                continue;
            }
            $prva = $za->first();
            $poslano += WebPush::korisniku($user,
                $za->count() === 1 ? '🌿 Savjetodavna: ' . implode(', ', array_intersect($prva->zupanije, $moje)) : '🌿 Savjetodavna: ' . $za->count() . ' nove preporuke za vašu županiju',
                $za->count() === 1 ? $prva->naslov : $za->take(3)->pluck('naslov')->implode(' · '),
                route('savjetodavna', $za->count() === 1 ? ['p' => $prva->id] : [])) > 0 ? 1 : 0;
        }

        return $poslano;
    }

    /** @return string[] županije korisnikovih aktivnih parcela */
    public static function zupanijeKorisnika(User $user): array
    {
        return Parcela::where('user_id', $user->id)->aktivne()->whereNotNull('zupanija')->where('zupanija', '!=', '')->distinct()->pluck('zupanija')->all();
    }

    /** @return string[] sektori iz aktivnih kultura; prazno = bez kultura (zanima ga sve) */
    public static function sektoriKorisnika(User $user): array
    {
        return Kultura::where('user_id', $user->id)->aktivne()->get(['naziv', 'trajni'])->map(function ($k) {
            $n = Zupanije::kljuc($k->naziv);
            if (preg_match('/loz|vinog|grozd/u', $n)) {
                return 'vinogradarstvo';
            }

            return $k->trajni ? 'vocarstvo' : 'ratarstvo';
        })->unique()->values()->all();
    }

    public static function zanima(SavjetodavnaPreporuka $p, array $sektori): bool
    {
        return ! $p->sektori || ! $sektori || array_intersect($p->sektori, $sektori);
    }

    /** Nazivi oznaka (id => naziv), pamte se tjedan dana. */
    private static function oznake(array $idovi): array
    {
        $idovi = array_values(array_filter(array_map('intval', $idovi)));
        $poznato = [];
        $fali = [];
        foreach ($idovi as $id) {
            ($n = Cache::get('savjetodavna-oznaka-' . $id)) !== null ? $poznato[$id] = $n : $fali[] = $id;
        }
        foreach (array_chunk($fali, 100) as $dio) {
            $o = Http::timeout(20)->acceptJson()->withUserAgent('AgroLog (agro-log.app)')->get(self::API . 'tags', ['include' => implode(',', $dio), 'per_page' => 100, '_fields' => 'id,name']);
            foreach ($o->successful() && is_array($o->json()) ? $o->json() : [] as $t) {
                $poznato[$t['id']] = self::tekst($t['name']);
                Cache::put('savjetodavna-oznaka-' . $t['id'], $poznato[$t['id']], now()->addWeek());
            }
        }

        return $poznato;
    }

    private static function tekst(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /** Preporuke za prikaz: zadane županije (prazno = sve), najnovije prve. */
    public static function popis(array $zupanije, int $dana = 90): Collection
    {
        return SavjetodavnaPreporuka::where('objavljeno_at', '>=', now()->subDays($dana))
            ->when($zupanije, fn ($q) => $q->where(fn ($w) => collect($zupanije)->each(fn ($z) => $w->orWhereJsonContains('zupanije', $z))))
            ->orderByDesc('objavljeno_at')->limit(200)->get();
    }
}
