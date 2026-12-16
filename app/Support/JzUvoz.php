<?php

namespace App\Support;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Uvoz parcela iz PDF-a Jedinstvenog zahtjeva (AGRONET: „Predispis zahtjeva” ili ispis podnesenog zahtjeva).
 * Parcele su u Listu B (izravna plaćanja) i B1 (ruralni razvoj): Rb., domaće ime, ARKOD ID,
 * [ID ekološki značajne površine], vrsta uporabe, površina ARKOD parcele (ha).
 * Parcela s više EZP-ova ima više redaka, pa se spajaju po ARKOD ID-u.
 */
class JzUvoz
{
    /** Redak tablice parcela: rb, naziv (može biti prazan), ARKOD ID, opcionalno EZP ID, uporaba, površina. */
    private const REDAK = '/^\s*\d{1,4}\s+(?:(.*?)\s+)?(\d{5,8})\s+(?:\d{3,8}\s+)?(\p{L}[\p{L} \-]*?)\s+(\d{1,4},\d{1,4})(?:\s|$)/u';

    /**
     * Tekst PDF-a (pdftotext -layout).
     *
     * @throws RuntimeException kad PDF nije čitljiv
     */
    public static function tekst(string $pdf): string
    {
        $r = Process::timeout(60)->run(['pdftotext', '-layout', '-enc', 'UTF-8', $pdf, '-']);
        if (! $r->successful()) {
            throw new RuntimeException('PDF se ne može pročitati.');
        }

        return $r->output();
    }

    /**
     * @return array{godina: ?int, mibpg: ?string, parcele: list<array{arkod: string, naziv: string, uporaba: string, povrsina_ha: float}>}
     *
     * @throws RuntimeException kad tekst nije Jedinstveni zahtjev ili nema parcela
     */
    public static function procitaj(string $tekst): array
    {
        if (! preg_match('/LIST\s+B1?\b/u', $tekst) || ! str_contains($tekst, 'MIBPG')) {
            throw new RuntimeException('Ovo ne izgleda kao Jedinstveni zahtjev iz AGRONET-a (nema Lista B s parcelama).');
        }
        preg_match('/za\s+(20\d\d)\.?\s*godinu/u', $tekst, $g);
        preg_match('/MIBPG:?\s*((?:\d[ \t]*){5,8})/u', $tekst, $m);

        $parcele = [];
        $uTablici = false;
        foreach (preg_split('/\R/u', $tekst) as $red) {
            // tablica parcela je samo u Listu B i B1; List A ima šifre intervencija koje ne smiju proći kao parcele
            if (preg_match('/\bLIST\s+(\w+)/u', $red, $l)) {
                $uTablici = in_array($l[1], ['B', 'B1'], true);

                continue;
            }
            if (! $uTablici || ! preg_match(self::REDAK, $red, $x)) {
                continue;
            }
            $arkod = $x[2];
            $parcele[$arkod] ??= [
                'arkod' => $arkod,
                'naziv' => trim(preg_replace('/\s+/u', ' ', (string) $x[1])),
                'uporaba' => trim($x[3]),
                'povrsina_ha' => (float) str_replace(',', '.', $x[4]),
            ];
        }
        if (! $parcele) {
            throw new RuntimeException('U zahtjevu nisu pronađene parcele (List B je prazan).');
        }

        return [
            'godina' => isset($g[1]) ? (int) $g[1] : null,
            'mibpg' => isset($m[1]) ? preg_replace('/\D/', '', $m[1]) : null,
            'parcele' => array_values($parcele),
        ];
    }
}
