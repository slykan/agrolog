<?php

namespace App\Http\Controllers;

use App\Models\Parcela;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Popis parcela s aktivnim kulturama (ARKOD broj, kultura, površina) za ispis ili PDF; ?kultura= filtrira kao na stranici Parcele & Kulture. */
class ParceleIspisController extends Controller
{
    public function ispis(Request $request): View
    {
        return view('parcele-ispis', $this->podaci($request) + ['pdf' => false]);
    }

    public function pdf(Request $request): Response
    {
        $podaci = $this->podaci($request);
        $html = view('parcele-ispis', $podaci + ['pdf' => true])->render();

        $opcije = new \Dompdf\Options();
        $opcije->set('defaultFont', 'DejaVu Sans');
        $opcije->set('isRemoteEnabled', false);
        $opcije->set('tempDir', storage_path('framework/cache'));
        $opcije->set('fontCache', storage_path('framework/cache'));
        $dompdf = new \Dompdf\Dompdf($opcije);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $ime = 'parcele' . ($podaci['kultura'] !== '' ? '-' . \Illuminate\Support\Str::slug($podaci['kultura']) : '') . '-' . now()->format('Y-m-d') . '.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $ime . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function podaci(Request $request): array
    {
        $kultura = trim((string) $request->query('kultura', ''));

        return [
            'user' => $request->user(),
            'kultura' => $kultura,
            'redovi' => self::redovi(auth()->id(), $kultura),
        ];
    }

    /** Jedan red po aktivnoj kulturi (bez filtra i parcele bez kulture); površina = posađena površina kulture, inače površina parcele. */
    public static function redovi(int $userId, string $kultura = ''): Collection
    {
        $isti = fn ($n) => mb_strtolower(trim((string) $n)) === mb_strtolower($kultura);

        return Parcela::where('user_id', $userId)->aktivne()
            ->with(['kulture' => fn ($q) => $q->whereNull('zavrsena_at')->orderBy('naziv')])
            ->orderBy('arkod_broj')
            ->get()
            ->flatMap(function (Parcela $p) use ($kultura, $isti) {
                $arkod = Parcela::oznaka($p->arkod_broj, $p->rucno_ucrtana, $p->naziv);
                $kulture = $kultura === '' ? $p->kulture : $p->kulture->filter(fn ($k) => $isti($k->naziv));
                if ($kulture->isEmpty()) {
                    return $kultura === '' ? [['arkod' => $arkod, 'kultura' => '', 'ha' => (float) $p->povrsina_ha]] : [];
                }

                return $kulture->map(fn ($k) => [
                    'arkod' => $arkod,
                    'kultura' => trim($k->naziv),
                    'ha' => (float) ($k->posadjena_povrsina_ha ?: $p->povrsina_ha),
                ])->all();
            })
            ->values();
    }
}
