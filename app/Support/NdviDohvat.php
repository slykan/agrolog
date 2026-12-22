<?php

namespace App\Support;

use App\Models\NdviMjerenje;
use App\Models\Parcela;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Noćno dohvaćanje NDVI-ja za parcele s oblikom (ARKOD ili ručno ucrtane).
 * Prvi put od 1. siječnja prošle godine (usporedba s prošlom godinom), poslije od zadnjeg dohvata
 * uz 7 dana preklopa (Copernicus zna kasnije dodati snimke).
 * Nagli pad na svježoj snimci → push vlasniku (najviše jednom u 14 dana po parceli).
 */
class NdviDohvat
{
    public const PAD = 0.15;        // pad srednjeg NDVI-ja koji javljamo
    public const PAD_OD = 0.35;     // samo ako je prije bilo stvarne vegetacije
    public const SVJEZE_DANA = 7;   // javljamo samo snimke ne starije od ovoga (ne kod prvog punjenja)

    /**
     * Put spremljene PNG snimke za dan (u storageu); ako je nema, dohvati je s Copernicusa.
     * Ime sadrži sažetak oblika, pa nova granica parcele dobije novu snimku.
     */
    public static function slika(Parcela $p, string $datum): string
    {
        $put = 'ndvi/'.$p->id.'/'.$datum.'-'.substr(md5(json_encode($p->arkod_poligon)), 0, 8).'.png';
        if (! Storage::exists($put)) {
            Storage::put($put, Copernicus::slika($p->arkod_poligon, $datum));
        }

        return $put;
    }

    /** @return int broj novih ili osvježenih mjerenja */
    public static function za(Parcela $p, ?Carbon $danas = null): int
    {
        $danas ??= Carbon::today('Europe/Zagreb');
        if (! $p->arkod_poligon || count($p->arkod_poligon) < 3) {
            return 0;
        }
        $prviPut = ! $p->ndvi_dohvaceno_do;
        $od = $prviPut
            ? Carbon::create($danas->year - 1, 1, 1)
            : $p->ndvi_dohvaceno_do->copy()->subDays(7);

        $dani = Copernicus::statistika($p->arkod_poligon, $od->toDateString(), $danas->toDateString());
        $prijeZadnji = $p->ndvi_datum?->toDateString();

        foreach ($dani as $d) {
            NdviMjerenje::updateOrCreate(
                ['parcela_id' => $p->id, 'datum' => $d['datum']],
                ['srednji' => $d['srednji'], 'min' => $d['min'], 'max' => $d['max'], 'cisto' => $d['cisto']],
            );
        }

        $zadnje = NdviMjerenje::where('parcela_id', $p->id)->orderByDesc('datum')->first();
        $p->forceFill([
            'ndvi_dohvaceno_do' => $danas->toDateString(),
            'ndvi_zadnji' => $zadnje?->srednji,
            'ndvi_datum' => $zadnje?->datum,
        ])->save();

        if (! $prviPut && $zadnje && $zadnje->datum->toDateString() !== $prijeZadnji) {
            self::mozdaUpozori($p, $zadnje, $danas);
        }

        return count($dani);
    }

    private static function mozdaUpozori(Parcela $p, NdviMjerenje $novo, Carbon $danas): void
    {
        if ($novo->datum->lt($danas->copy()->subDays(self::SVJEZE_DANA)) || ($novo->cisto ?? 0) < 0.8) {
            return;
        }
        if ($p->ndvi_upozoren_at && $p->ndvi_upozoren_at->gt(now()->subDays(14))) {
            return;
        }
        $prije = NdviMjerenje::where('parcela_id', $p->id)->where('datum', '<', $novo->datum)
            ->where('datum', '>=', $novo->datum->copy()->subDays(35))->orderByDesc('datum')->first();
        if (! $prije || $prije->srednji < self::PAD_OD || $prije->srednji - $novo->srednji < self::PAD) {
            return;
        }

        $p->forceFill(['ndvi_upozoren_at' => now()])->save();
        $user = $p->user;
        if (! $user || ! $user->push_obavijesti) {
            return;
        }
        $oznaka = Parcela::kratko($p->arkod_broj, $p->naziv);
        $naslov = '🛰 Pad vegetacije: '.$oznaka;
        $tekst = 'NDVI je pao s '.self::broj($prije->srednji).' na '.self::broj($novo->srednji)
            .' (snimka '.$novo->datum->format('d.m.Y.').'). Ako niste kosili ili brali, pogledajte usjev: suša, bolest ili šteta.';
        $link = route('parcela.ndvi', $p);
        WebPush::korisniku($user, $naslov, $tekst, $link);
        MobilePush::korisniku($user, $naslov, $tekst, $link);
    }

    public static function broj(?float $v): string
    {
        return $v === null ? '–' : number_format($v, 2, ',', '.');
    }
}
