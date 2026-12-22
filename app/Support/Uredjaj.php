<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Vrsta uređaja iz User-Agenta: na mobitelu i u Android aplikaciji ispis se zamjenjuje preuzimanjem PDF-a. */
class Uredjaj
{
    public static function jeMobilni(?Request $request = null): bool
    {
        $ua = (string) ($request ?? request())->userAgent();

        return str_contains($ua, 'AgroLogNative/') || (bool) preg_match('/Android|iPhone|iPad|iPod|Mobile/i', $ua);
    }

    /** iPhone aplikacija (UA "AgroLogNative/x iOS"): tamo se ne spominju Android ni Google Play. */
    public static function iosAplikacija(?Request $request = null): bool
    {
        $ua = (string) ($request ?? request())->userAgent();

        return str_contains($ua, 'AgroLogNative/') && str_contains($ua, 'iOS');
    }
}
