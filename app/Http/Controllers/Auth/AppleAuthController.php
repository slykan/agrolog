<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AppleLogin;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class AppleAuthController extends Controller
{
    /** Web: preusmjeri na Apple. Stanje je u cacheu, ne u sesiji: Apple vraća POST s druge domene pa kolačić sesije (SameSite=Lax) ne stiže. */
    public function redirect(Request $request)
    {
        abort_unless(AppleLogin::enabled(), 404);
        $state = bin2hex(random_bytes(24));
        $nonce = bin2hex(random_bytes(24));
        Cache::put('apple_state_'.$state, [
            'nonce' => $nonce,
            'savjetnik' => $request->boolean('savjetnik'),
            'prezentacija' => $request->boolean('prezentacija'),
        ], now()->addMinutes(10));

        return redirect()->away(AppleLogin::authorizeUrl($state, $nonce));
    }

    public function callback(Request $request)
    {
        $pending = $request->filled('state') ? Cache::pull('apple_state_'.$request->input('state')) : null;
        if ($request->has('error') || ! $pending || ! $request->filled('id_token')) {
            return redirect()->route('login')->withErrors(['email' => 'Apple prijava nije dovršena. Pokušajte ponovno.']);
        }

        try {
            $claims = AppleLogin::verifyIdToken($request->input('id_token'), config('services.apple.client_id'), $pending['nonce']);
            $refresh = $request->filled('code')
                ? AppleLogin::refreshToken($request->input('code'), config('services.apple.client_id'), route('auth.apple.callback'))
                : null;
            // ime (samo pri prvoj prijavi) dolazi kao JSON u polju "user"
            $u = json_decode((string) $request->input('user'), true) ?: [];
            $ime = trim(($u['name']['firstName'] ?? '').' '.($u['name']['lastName'] ?? ''));
            $user = AppleLogin::user($claims, $ime, $refresh, $pending['savjetnik'], $pending['prezentacija']);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['email' => 'Apple prijava nije uspjela. Pokušajte ponovno ili se prijavite e-mailom.']);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect($user->pocetnaStranica());
    }

    /**
     * iOS aplikacija: nativni Sign in with Apple šalje identityToken (+ authorizationCode, ime) iz WKWebViewa.
     * Primatelj tokena je bundle ID aplikacije.
     */
    public function native(Request $request)
    {
        abort_unless(AppleLogin::enabled() && config('services.apple.bundle_id'), 404);
        $data = $request->validate([
            'identity_token' => ['required', 'string', 'max:5000'],
            'authorization_code' => ['nullable', 'string', 'max:500'],
            'ime' => ['nullable', 'string', 'max:120'],
            'nonce' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $claims = AppleLogin::verifyIdToken($data['identity_token'], config('services.apple.bundle_id'), $data['nonce'] ?? null);
            $refresh = ! empty($data['authorization_code'])
                ? AppleLogin::refreshToken($data['authorization_code'], config('services.apple.bundle_id'), null)
                : null;
            $user = AppleLogin::user($claims, $data['ime'] ?? null, $refresh);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'poruka' => 'Apple prijava nije uspjela.'], 422);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return response()->json(['ok' => true, 'url' => url($user->pocetnaStranica())]);
    }

    /**
     * Appleove obavijesti server-server (korisnik obrisao Apple račun ili isključio prijavu za AgroLog):
     * Apple prijava se odspaja; AgroLog račun i podaci ostaju (korisnik se i dalje može prijaviti e-mailom i lozinkom).
     */
    public function obavijesti(Request $request)
    {
        try {
            $claims = AppleLogin::verifyIdToken((string) $request->input('payload'), config('services.apple.bundle_id'));
            $event = is_string($claims['events'] ?? null) ? json_decode($claims['events'], true) : (array) ($claims['events'] ?? []);
            $vrsta = $event['type'] ?? null;
            $sub = (string) ($event['sub'] ?? '');
            if ($sub !== '' && in_array($vrsta, ['consent-revoked', 'account-delete'], true)) {
                User::where('apple_id', $sub)->update(['apple_id' => null, 'apple_refresh_token' => null]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->noContent();
    }
}
