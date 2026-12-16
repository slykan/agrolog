<?php

namespace App\Jobs;

use App\Support\JzUvoz;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Čita PDF Jedinstvenog zahtjeva u redu čekanja: PHP-FPM na serveru nema proc_open (Hestia), a CLI ga ima,
 * pa pdftotext pokreće worker. Rezultat ide u cache pod ključem koji komponenta JzUvoz provjerava (wire:poll).
 */
class CitajJz implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 1;

    public function __construct(public string $kljuc, public string $putanja) {}

    public static function cacheKljuc(string $kljuc): string
    {
        return 'jz-uvoz:' . $kljuc;
    }

    public function handle(): void
    {
        try {
            $rezultat = ['podaci' => JzUvoz::procitaj(JzUvoz::tekst($this->putanja))];
        } catch (RuntimeException $e) {
            $rezultat = ['greska' => $e->getMessage()];
        } finally {
            @unlink($this->putanja);   // osobni podaci (OIB, IBAN) se ne čuvaju
        }
        Cache::put(self::cacheKljuc($this->kljuc), $rezultat, now()->addMinutes(30));
    }

    public function failed(?\Throwable $e): void
    {
        @unlink($this->putanja);
        Cache::put(self::cacheKljuc($this->kljuc), ['greska' => 'PDF se ne može pročitati.'], now()->addMinutes(30));
    }
}
