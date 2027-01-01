<?php

namespace App\Support;

use App\Models\Gnojidba;
use App\Models\Kultura;
use App\Models\SzbSredstvo;
use Illuminate\Support\Facades\Cache;

/**
 * Uži popis prijedloga za odabranu kulturu, prikazuje se prvi (resources/js/prijedlozi.js, data-prijedlozi-prvo);
 * ispod njega je "Prikaži sve" s cijelim popisom.
 */
class PrijedloziZaKulturu
{
    /**
     * Aktivna sredstva iz registra FIS-a registrirana za kulturu, iz spremljenih detalja (bez poziva FIS-u).
     *
     * @return array<string, string> naziv => opis (karenca, mala namjena)
     */
    public static function szb(?int $kulturaId, int $userId): array
    {
        $k = $kulturaId ? Kultura::where('user_id', $userId)->find($kulturaId, ['id', 'naziv', 'eppo_naziv']) : null;
        if (! $k) {
            return [];
        }
        $kljuc = 'szb-za-kulturu:' . md5(ProvjeraSzb::kljuc($k->naziv) . '|' . ProvjeraSzb::kljuc($k->eppo_naziv)) . ':' . SzbSredstvo::max('detalji_at');

        return Cache::remember($kljuc, now()->addHours(12), function () use ($k) {
            $out = [];
            SzbSredstvo::where('aktivno', true)->whereNotNull('detalji')->orderBy('naziv')->select(['id', 'naziv', 'detalji'])
                ->chunkById(200, function ($sredstva) use ($k, &$out) {
                    foreach ($sredstva as $s) {
                        if (is_array($s->detalji) && ($reg = ProvjeraSzb::zaKulturu($s->detalji, $k))) {
                            $out[$s->naziv] = collect([
                                $reg['karenca_dana'] ? 'karenca ' . $reg['karenca_dana'] . ' dana' : (($reg['karenca'] ?? '') !== '' ? 'karenca: ' . $reg['karenca'] : null),
                                ! empty($reg['mala_namjena']) ? 'mala namjena' : null,
                            ])->filter()->implode(' · ');
                        }
                    }
                });
            ksort($out, SORT_NATURAL | SORT_FLAG_CASE);

            return $out;
        });
    }

    /**
     * Gnojiva koja je korisnik već upisao na kulture istog naziva (sve godine), najčešća prva.
     *
     * @return array<string, string> naziv => opis
     */
    public static function gnojiva(?int $kulturaId, int $userId): array
    {
        $k = $kulturaId ? Kultura::where('user_id', $userId)->find($kulturaId, ['id', 'naziv']) : null;
        if (! $k) {
            return [];
        }
        $kulture = Kultura::where('user_id', $userId)->get(['id', 'naziv'])
            ->filter(fn ($x) => ProvjeraSzb::kljuc($x->naziv) === ProvjeraSzb::kljuc($k->naziv))->pluck('id');

        return Gnojidba::where('user_id', $userId)->whereIn('kultura_id', $kulture)->whereNotNull('tip_gnojiva')
            ->selectRaw('tip_gnojiva, count(*) as n')->groupBy('tip_gnojiva')->orderByDesc('n')->get()
            ->mapWithKeys(fn ($g) => [$g->tip_gnojiva => 'već korišteno na ' . $k->naziv . ' (' . $g->n . '×)'])->all();
    }
}
