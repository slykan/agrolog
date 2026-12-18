<?php

namespace App\Http\Controllers;

use App\Models\Aktivnost;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Admin: dnevnik aktivnosti korisnika s filterima; prvo brojke, onda popis po stranicama. */
class AktivnostiController extends Controller
{
    public function index(Request $request)
    {
        $f = [
            'korisnik'   => (int) $request->query('korisnik') ?: null,
            'q'          => trim((string) $request->query('q', '')),
            'vrsta'      => array_key_exists($request->query('vrsta'), Aktivnost::VRSTE) ? $request->query('vrsta') : null,
            'modul'      => trim((string) $request->query('modul', '')),
            'uredaj'     => in_array($request->query('uredaj'), ['app', 'mobitel', 'racunalo'], true) ? $request->query('uredaj') : null,
            'od'         => $this->datum($request->query('od')) ?? now()->subDays(6)->startOfDay(),
            'do'         => $this->datum($request->query('do')) ?? now()->startOfDay(),
            'bez_admina' => $request->has('filtriraj') ? $request->boolean('bez_admina') : true,
            'po'         => in_array((int) $request->query('po'), [25, 50, 100, 200], true) ? (int) $request->query('po') : 50,
        ];

        $adminIds = User::whereIn(\Illuminate\Support\Facades\DB::raw('lower(email)'), config('app.admin_emails'))->pluck('id');

        $upit = fn () => Aktivnost::query()
            ->whereBetween('created_at', [$f['od']->copy()->startOfDay(), $f['do']->copy()->endOfDay()])
            ->when($f['korisnik'], fn ($q) => $q->where(fn ($w) => $w->where('user_id', $f['korisnik'])->orWhere('gospodarstvo_id', $f['korisnik'])))
            ->when($f['vrsta'], fn ($q) => $q->where('vrsta', $f['vrsta']))
            ->when($f['modul'] !== '', fn ($q) => $q->where('modul', $f['modul']))
            ->when($f['uredaj'], fn ($q) => $q->where('uredaj', $f['uredaj']))
            ->when($f['bez_admina'] && $adminIds->isNotEmpty(), fn ($q) => $q->whereNotIn('user_id', $adminIds))
            ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('opis', 'like', "%{$f['q']}%")
                ->orWhereIn('user_id', User::where('name', 'like', "%{$f['q']}%")->orWhere('email', 'like', "%{$f['q']}%")
                    ->orWhere('naziv_gospodarstva', 'like', "%{$f['q']}%")->select('id'))));

        $ukupno = $upit()->count();
        $poVrsti = $upit()->selectRaw('vrsta, count(*) as n')->groupBy('vrsta')->pluck('n', 'vrsta');
        $korisnika = $upit()->distinct()->count('user_id');
        $najaktivniji = $upit()->selectRaw("user_id, count(*) as n, sum(case when vrsta in ('unos','izmjena','brisanje') then 1 else 0 end) as unosa, max(created_at) as zadnje")
            ->groupBy('user_id')->orderByDesc('n')->limit(10)->with('user:id,name,email,naziv_gospodarstva')->get();
        $poModulu = $upit()->whereNotNull('modul')->whereIn('vrsta', ['unos', 'izmjena', 'brisanje'])
            ->selectRaw('modul, count(*) as n')->groupBy('modul')->orderByDesc('n')->limit(12)->pluck('n', 'modul');

        $zapisi = $upit()->with(['user:id,name,email,naziv_gospodarstva', 'gospodarstvo:id,name,naziv_gospodarstva'])
            ->latest('created_at')->latest('id')->paginate($f['po'])->withQueryString();

        $moduli = Aktivnost::whereNotNull('modul')->where('created_at', '>=', now()->subDays(90))->distinct()->orderBy('modul')->pluck('modul');
        $odabrani = $f['korisnik'] ? User::find($f['korisnik']) : null;

        return view('admin.aktivnosti', compact('f', 'ukupno', 'poVrsti', 'korisnika', 'najaktivniji', 'poModulu', 'zapisi', 'moduli', 'odabrani'));
    }

    private function datum($v): ?Carbon
    {
        try {
            return $v ? Carbon::createFromFormat('Y-m-d', (string) $v)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
