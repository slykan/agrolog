<?php

namespace App\Livewire;

use App\Models\DizelKvota;
use App\Support\PlaviDizel;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Plavi dizel: okvirna količina iz parcela (kulture iz godine prije) i upisane stoke, odobrena količina s kartice
 * i potrošnja iz evidencije goriva, s usklađenjem prema stanju na kartici.
 */
class PlaviDizelPregled extends Component
{
    #[Url(as: 'godina')]
    public int $godina = 0;

    /** Upis: odobrena količina s kartice ili rješenja. */
    public $odobreno = '';
    /** Upis: broj grla, kljunova ili košnica po vrsti. */
    public array $stoka = [];
    /** Usklađenje: koliko litara je trenutno na kartici. */
    public $naKartici = '';

    public string $poruka = '';
    public int $porukaBroj = 0;

    public function mount(): void
    {
        $this->godina = in_array($this->godina, $this->godine(), true) ? $this->godina : (int) now()->year;
        $this->ucitaj();
    }

    /** @return list<int> */
    private function godine(): array
    {
        return [(int) now()->year - 1, (int) now()->year, (int) now()->year + 1];
    }

    private function kvota(): ?DizelKvota
    {
        return DizelKvota::where('user_id', auth()->id())->where('godina', $this->godina)->first();
    }

    private function kvotaIliNova(): DizelKvota
    {
        return DizelKvota::firstOrNew(['user_id' => auth()->id(), 'godina' => $this->godina]);
    }

    private function ucitaj(): void
    {
        $k = $this->kvota();
        $this->odobreno = $k?->odobreno_l !== null ? (float) $k->odobreno_l : '';
        $this->stoka = collect(PlaviDizel::STOKA)->map(fn ($s, $kljuc) => ($k?->stoka[$kljuc] ?? null) ?: '')->all();
        $this->naKartici = '';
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
        $pravila = ['odobreno' => 'nullable|numeric|min:0|max:1000000'];
        foreach (array_keys(PlaviDizel::STOKA) as $k) {
            $pravila['stoka.' . $k] = 'nullable|integer|min:0|max:10000000';
        }
        $this->validate($pravila, [], ['odobreno' => 'odobrena količina'] + collect(PlaviDizel::STOKA)->mapWithKeys(fn ($s, $k) => ['stoka.' . $k => $s['naziv']])->all());

        $stoka = collect($this->stoka)->only(array_keys(PlaviDizel::STOKA))->map(fn ($v) => (int) $v)->filter()->all();
        $k = $this->kvotaIliNova();
        $k->fill(['odobreno_l' => is_numeric($this->odobreno) ? $this->odobreno : null, 'stoka' => $stoka ?: null])->save();
        $this->javi('Spremljeno.');
    }

    /** Kultura u drugoj kategoriji Priloga 1 nego što je AgroLog prepoznao (npr. povrće umjesto oranice). */
    public function postaviKategoriju(int $kulturaId, string $kategorija): void
    {
        abort_unless(isset(PlaviDizel::POVRSINE[$kategorija]), 422);
        $red = PlaviDizel::redovi((int) auth()->id(), $this->godina)->firstWhere('kultura_id', $kulturaId);
        abort_unless($red, 404);

        $k = $this->kvotaIliNova();
        $kat = $k->kategorije ?? [];
        if ($kategorija === $red['auto']) {
            unset($kat[$kulturaId]);
        } else {
            $kat[$kulturaId] = $kategorija;
        }
        $k->kategorije = $kat ?: null;
        $k->save();
    }

    /** Stanje na kartici: razlika prema evidenciji goriva postaje usklađenje, pa "ostalo" odgovara kartici. */
    public function uskladi(): void
    {
        $this->validate(['naKartici' => 'required|numeric|min:0|max:1000000'], [], ['naKartici' => 'stanje na kartici']);
        $k = $this->kvota();
        if (! $k || $k->odobreno_l === null) {
            $this->addError('naKartici', 'Prvo upišite odobrenu količinu s kartice.');

            return;
        }
        $iz = PlaviDizel::izracun((int) auth()->id(), $this->godina, $k);
        $k->korekcija_l = round((float) $k->odobreno_l - (float) $this->naKartici - $iz['evidencija'], 1);
        $k->save();
        $this->naKartici = '';
        $this->javi('Usklađeno s karticom.');
    }

    public function ponistiUskladjenje(): void
    {
        if ($k = $this->kvota()) {
            $k->update(['korekcija_l' => 0]);
        }
        $this->javi('Usklađenje je poništeno, potrošnja je samo iz evidencije goriva.');
    }

    public function render()
    {
        $k = $this->kvota();

        return view('livewire.plavi-dizel', [
            'iz' => PlaviDizel::izracun((int) auth()->id(), $this->godina, $k),
            'kvota' => $k,
            'godine' => $this->godine(),
            'kategorije' => PlaviDizel::POVRSINE,
            'vrsteStoke' => PlaviDizel::STOKA,
            'pratiGorivo' => (bool) auth()->user()->prati_gorivo,
            'savjetnik' => (bool) request()->attributes->get('savjetnik'),
        ]);
    }
}
