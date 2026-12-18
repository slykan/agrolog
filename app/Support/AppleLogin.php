<?php

namespace App\Support;

use App\Mail\DobrodoslicaMail;
use App\Mail\NoviKorisnikMail;
use App\Models\User;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Sign in with Apple bez dodatnih paketa (firebase/php-jwt dolazi sa Socialiteom).
 * Web: Services ID (services.apple.client_id), iOS aplikacija: bundle ID (services.apple.bundle_id).
 * Privatni ključ .p8 leži izvan gita (services.apple.key_path).
 */
class AppleLogin
{
    private const ISS = 'https://appleid.apple.com';

    public static function enabled(): bool
    {
        $c = config('services.apple');

        return ! empty($c['client_id']) && ! empty($c['team_id']) && ! empty($c['key_id'])
            && ! empty($c['key_path']) && is_readable($c['key_path']);
    }

    public static function authorizeUrl(string $state, string $nonce): string
    {
        return self::ISS.'/auth/authorize?'.http_build_query([
            'client_id' => config('services.apple.client_id'),
            'redirect_uri' => route('auth.apple.callback'),
            'response_type' => 'code id_token',
            'response_mode' => 'form_post',
            'scope' => 'name email',
            'state' => $state,
            'nonce' => hash('sha256', $nonce),
        ]);
    }

    /** Provjerava potpis, izdavatelja, primatelja i (ako je zadan) nonce Appleovog id_tokena. */
    public static function verifyIdToken(string $token, string $audience, ?string $nonce = null): array
    {
        $claims = (array) JWT::decode($token, self::keys());
        if (($claims['iss'] ?? null) !== self::ISS) {
            throw new \RuntimeException('Apple token: krivi izdavatelj');
        }
        if (! in_array($audience, (array) ($claims['aud'] ?? []), true)) {
            throw new \RuntimeException('Apple token: krivi primatelj');
        }
        if ($nonce !== null && ! hash_equals(hash('sha256', $nonce), (string) ($claims['nonce'] ?? ''))) {
            throw new \RuntimeException('Apple token: krivi nonce');
        }
        if (empty($claims['sub'])) {
            throw new \RuntimeException('Apple token: nema korisnika');
        }

        return $claims;
    }

    private static function keys(bool $osvjezi = false): array
    {
        if ($osvjezi) {
            Cache::forget('apple_jwks');
        }
        $jwks = Cache::remember('apple_jwks', now()->addHours(12), fn () => Http::timeout(10)->get(self::ISS.'/auth/keys')->throw()->json());

        return JWK::parseKeySet($jwks, 'RS256');
    }

    /** client_secret je kratki JWT potpisan .p8 ključem (ES256). */
    public static function clientSecret(string $clientId): string
    {
        $c = config('services.apple');

        return JWT::encode([
            'iss' => $c['team_id'],
            'iat' => time(),
            'exp' => time() + 300,
            'aud' => self::ISS,
            'sub' => $clientId,
        ], file_get_contents($c['key_path']), 'ES256', $c['key_id']);
    }

    /** Zamjena jednokratnog koda za refresh token (treba samo za kasniji opoziv). */
    public static function refreshToken(string $code, string $clientId, ?string $redirect): ?string
    {
        try {
            $res = Http::asForm()->timeout(15)->post(self::ISS.'/auth/token', array_filter([
                'client_id' => $clientId,
                'client_secret' => self::clientSecret($clientId),
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $redirect,
            ]));

            return $res->successful() ? ($res->json('refresh_token') ?: null) : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Opoziv Apple prijave pri brisanju računa (Appleov zahtjev za aplikacije s brisanjem računa). */
    public static function revoke(User $user): void
    {
        if (! $user->apple_refresh_token || ! self::enabled()) {
            return;
        }
        // token je izdan ili webu (Services ID) ili aplikaciji (bundle ID): probaj oba
        foreach (array_filter([config('services.apple.client_id'), config('services.apple.bundle_id')]) as $clientId) {
            try {
                $res = Http::asForm()->timeout(10)->post(self::ISS.'/auth/revoke', [
                    'client_id' => $clientId,
                    'client_secret' => self::clientSecret($clientId),
                    'token' => $user->apple_refresh_token,
                    'token_type_hint' => 'refresh_token',
                ]);
                if ($res->successful()) {
                    return;
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** Pronađi ili otvori račun. Ime Apple šalje samo pri prvoj prijavi. */
    public static function user(array $claims, ?string $ime, ?string $refresh, bool $savjetnik = false, bool $prezentacija = false): User
    {
        $sub = (string) $claims['sub'];
        $email = isset($claims['email']) ? mb_strtolower((string) $claims['email']) : null;

        $user = User::where('apple_id', $sub)->first();
        if (! $user && $email) {
            $user = User::where('email', $email)->first();
        }

        if ($user) {
            $user->forceFill(array_filter([
                'apple_id' => $sub,
                'apple_refresh_token' => $refresh,
            ]))->save();

            return $user;
        }

        if (! $email) {
            throw new \RuntimeException('Apple nije poslao e-mail adresu.');
        }

        $user = new User([
            'name' => trim((string) $ime) !== '' ? trim($ime) : Str::before($email, '@'),
            'email' => $email,
            'naziv_gospodarstva' => '',
            'password' => Str::random(40),
            'je_savjetnik' => $savjetnik,
            'zeli_prezentaciju' => ! $savjetnik && $prezentacija,
        ]);
        $user->apple_id = $sub;
        $user->apple_refresh_token = $refresh;
        // Apple je adresu već potvrdio
        $user->email_verified_at = now();
        $user->save();

        try {
            Mail::to('slynetwork@gmail.com')->send(new NoviKorisnikMail($user));
        } catch (\Throwable $e) {
            // ne blokiramo prijavu
        }
        try {
            Mail::to($user->email)->send(new DobrodoslicaMail($user));
        } catch (\Throwable $e) {
            report($e);
        }

        return $user;
    }
}
