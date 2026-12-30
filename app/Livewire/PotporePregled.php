<?php

namespace App\Livewire;

use App\Models\EkoShema;
use App\Models\Kultura;
use App\Models\PotporaProcjena;
use App\Support\Potpore;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Procjena potpora: površine iz parcela i kultura za godinu, eko sheme sa stranice Eko sheme, a ostalo
 * (mladi poljoprivrednik, prava na plaćanje, grla, ANC) upisuje korisnik. Iznosi iz pravilnika za 2027.
 */
class PotporePregled extends Component
{
    #[Url(as: 'godina')]
    public int $godina = 0;

    public bool $mladi = false;
    public $prava = '';
    public array $grla = [];
    public string $ancZona = '';
    public $ancHa = '';
    public array $ekoHa = [];
    public bool $eca = false;
    public bool $ranjivo = false;
    public string $tvpvZona = 'kontinentalna';
    public bool $sojaZaStoku = false;

    public string $poruka = '';
    public int $porukaBroj = 0;

    private const GRLA = ['krave_mlijeko', 'prvotelke', 'junad', 'dojilje', 'ovce_koze'];

    public function mount(): void
    {
        if (! in_array($this->godina, $this->godine(), true)) {
            $iduca = (int) now()->year + 1;
            $this->godina = Kultura::where('user_id', auth()->id())->where('godina', $iduca)->exists() ? $iduca : (int) now()->year;
        }
        $this->ucitaj();
    }

    /** @return list<int> */
    private function godine(): array
    {
        return [(int) now()->year, (int) now()->year + 1];
    }

    private function procjena(): PotporaProcjena
    {
        return PotporaProcjena::firstOrNew(['user_id' => auth()->id(), 'godina' => $this->godina]);
    }

    private function ucitaj(): void
    {
        $iz = Potpore::izGospodarstva((int) auth()->id(), $this->godina);
        $p = $iz['postavke'];
        $this->mladi = ! empty($p['mladi']);
        $this->prava = $p['prava'] ?? '';
        $this->grla = collect(self::GRLA)->mapWithKeys(fn ($k) => [$k => ($iz['grla'][$k] ?? 0) ?: ''])->all();
        $this->ancZona = $p['anc_zona'] ?? '';
        $this->ancHa = $p['anc_ha'] ?? '';
        $this->ekoHa = collect($p['eko_ha'] ?? [])->map(fn ($v) => $v === null ? '' : $v)->all();
        $this->eca = ! empty($p['eca']);
        $this->ranjivo = ! empty($p['ranjivo']);
        $this->tvpvZona = $p['tvpv_zona'] ?? 'kontinentalna';
        $this->sojaZaStoku = ! empty($p['soja_za_stoku']);
        $this->resetErrorBag();
    }

    public function updatedGodina(): void
    {
        $this->godina = in_array((int) $this->godina, $this->godine(), true) ? (int) $this->godina : (int) now()->year;
        $this->ucitaj();
    }

    private function javi(string $t): void
    {
        $this->poruka = $t;
        $this->porukaBroj++;
    }

    public function spremi(): void
    {
        $pravila = [
            'prava' => 'nullable|numeric|min:0|max:100000',
            'ancZona' => 'nullable|in:gpp,zpo,ppo',
            'ancHa' => 'nullable|numeric|min:0|max:100000',
            'tvpvZona' => 'required|in:kontinentalna,brdsko,mediteranska',
            'ekoHa.*' => 'nullable|numeric|min:0|max:100000',
        ];
        foreach (self::GRLA as $k) {
            $pravila['grla.' . $k] = 'nullable|integer|min:0|max:1000000';
        }
        $this->validate($pravila, [], ['prava' => 'prava na plaćanje', 'ancHa' => 'površina u području s ograničenjima', 'ekoHa.*' => 'površina eko sheme']);

        $p = $this->procjena();
        $post = $p->postavke ?? [];
        $p->postavke = array_merge($post, [
            'mladi' => $this->mladi,
            'prava' => is_numeric($this->prava) ? (float) $this->prava : null,
            'grla' => collect($this->grla)->only(self::GRLA)->map(fn ($v) => (int) $v)->filter()->all(),
            'anc_zona' => $this->ancZona ?: null,
            'anc_ha' => is_numeric($this->ancHa) ? (float) $this->ancHa : null,
            'eko_ha' => collect($this->ekoHa)->filter(fn ($v, $k) => isset(Potpore::EKO[$k]) && is_numeric($v))->map(fn ($v) => (float) $v)->all(),
            'eca' => $this->eca, 'ranjivo' => $this->ranjivo, 'tvpv_zona' => $this->tvpvZona, 'soja_za_stoku' => $this->sojaZaStoku,
        ]);
        $p->save();
        $this->javi('Spremljeno.');
    }

    /** Eko shema uključena ili isključena, isto kao na stranici Eko sheme. */
    public function prebaciEko(string $kod): void
    {
        abort_unless(isset(Potpore::EKO[$kod]), 404);
        $postoji = EkoShema::where(['user_id' => auth()->id(), 'godina' => $this->godina, 'sifra' => $kod])->first();
        $postoji ? $postoji->delete() : EkoShema::create(['user_id' => auth()->id(), 'godina' => $this->godina, 'sifra' => $kod, 'dokumenti' => []]);
    }

    /** Kultura u drugoj skupini vezane potpore (npr. grašak kao povrće) ili bez vezane potpore. */
    public function postaviVezanu(int $kulturaId, string $skupina): void
    {
        abort_unless(in_array($skupina, ['povrce', 'voce', 'repa', 'proteinske', 'ne', 'auto'], true), 422);
        abort_unless(Kultura::where('user_id', auth()->id())->whereKey($kulturaId)->exists(), 404);
        $p = $this->procjena();
        $post = $p->postavke ?? [];
        $rucno = $post['vezana_rucno'] ?? [];
        if ($skupina === 'auto') {
            unset($rucno[(string) $kulturaId]);
        } else {
            $rucno[(string) $kulturaId] = $skupina;
        }
        $post['vezana_rucno'] = $rucno ?: null;
        $p->postavke = $post;
        $p->save();
    }

    public function render()
    {
        $iz = Potpore::izGospodarstva((int) auth()->id(), $this->godina);

        return view('livewire.potpore', [
            'podaci' => $iz,
            'rez' => Potpore::izracun($iz['ulaz']),
            'godine' => $this->godine(),
            'eko' => Potpore::EKO,
            'vezana' => Potpore::VEZANA,
            'anc' => Potpore::ANC,
            'savjetnik' => (bool) request()->attributes->get('savjetnik'),
        ]);
    }
}
