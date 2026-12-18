<?php

namespace App\Http\Middleware;

use App\Support\Dnevnik;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bilježi kad je prijavljeni korisnik zadnji put bio u aplikaciji (users.last_seen_at, najviše jednom u 10 minuta)
 * i otvorene stranice / izvoze u dnevnik aktivnosti (ista stranica istog korisnika najviše jednom u minuti).
 */
class ZabiljeziAktivnost
{
    /** Rute koje nisu "otvorena stranica". */
    private const PRESKOCI = ['og', 'oglas.klik', 'livewire.*', 'push.*', 'admin.*', 'parcela.arkod'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinutes(10)))) {
            $user->forceFill(['last_seen_at' => now()])->saveQuietly();
        }

        $response = $next($request);

        if ($user && $request->isMethod('GET') && $response->getStatusCode() === 200
            && ! $request->ajax() && ! $request->header('X-Livewire') && ! $request->routeIs(...self::PRESKOCI)) {
            $this->stranica($request, $response, $user->id);
        }

        return $response;
    }

    private function stranica(Request $request, Response $response, int $userId): void
    {
        try {
            $tip = (string) $response->headers->get('Content-Type');
            $izvoz = ! str_contains($tip, 'text/html');
            if ($izvoz && ! preg_match('/pdf|csv|spreadsheet|excel|octet-stream/i', $tip)) {
                return;   // slike, JSON i slično
            }
            if (! Cache::add('dnevnik:' . $userId . ':' . md5($request->getRequestUri()), 1, 60)) {
                return;
            }
            [$modul, $opis] = Dnevnik::nazivStranice($request);
            Dnevnik::zabiljezi($izvoz ? 'izvoz' : 'stranica', $modul, $opis);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
