<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Veza s Pulsom (puls.on-click.hr):
 * - veza:   p.js na svakom pregledu pozove /s/veza?id=GUID; ako je korisnik prijavljen, GUID se spremi uz njega.
 * - podaci: Puls (s potpisom X-Puls-Potpis = HMAC-SHA256 GUID-a tajnom stranice) pita tko je posjetitelj.
 */
class PulsVezaController extends Controller
{
    private static function jeId(mixed $id): bool
    {
        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{8,64}$/', $id) === 1;
    }

    public function veza(Request $request): Response
    {
        $id = $request->query('id');
        $user = $request->user();
        if ($user && self::jeId($id)) {
            DB::table('puls_veze')->upsert(
                [['puls_id' => $id, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]],
                ['puls_id'],
                ['user_id', 'updated_at'],
            );
        }

        return response()->noContent()->header('Cache-Control', 'no-store');
    }

    public function podaci(Request $request): JsonResponse|Response
    {
        $tajna = (string) config('services.puls.veza_tajna');
        $id = $request->query('id');
        if ($tajna === '' || ! self::jeId($id) || ! hash_equals(hash_hmac('sha256', $id, $tajna), (string) $request->header('X-Puls-Potpis'))) {
            return response()->noContent(403);
        }

        $userId = DB::table('puls_veze')->where('puls_id', $id)->value('user_id');
        $user = $userId ? User::find($userId) : null;
        if (! $user) {
            return response()->noContent(404);
        }

        $posjeta = DB::table('puls_veze')->where('user_id', $user->id)->count();
        $prvi = DB::table('puls_veze')->where('user_id', $user->id)->min('created_at');

        return response()->json(array_filter([
            'Korisnik' => $user->name,
            'E-mail' => $user->email,
            'Gospodarstvo' => $user->naziv_gospodarstva,
            'Savjetnik' => $user->je_savjetnik ? 'da' : null,
            'Registriran' => $user->created_at?->format('d.m.Y.'),
            'Parcela' => (string) $user->parcele()->count(),
            'Posjeta (prijavljen)' => $posjeta > 1 ? $posjeta.' od '.Carbon::parse($prvi)->format('d.m.Y.') : 'prvi put',
        ], fn ($v) => $v !== null && $v !== ''));
    }
}
