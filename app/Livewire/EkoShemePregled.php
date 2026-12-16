<?php

namespace App\Livewire;

use App\Models\EkoShema;
use App\Support\EkoSheme;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Eko sheme: gospodarstvo označi što je tražilo u Jedinstvenom zahtjevu, a dobije obveze, provjere iz evidencije i popis dokumenata za Agenciju. */
class EkoShemePregled extends Component
{
    #[Url(as: 'godina')]
    public int $godina = 0;

    public function mount(): void
    {
        $this->godina = in_array($this->godina, $this->godine(), true) ? $this->godina : (int) now()->year;
    }

    /** @return list<int> */
    private function godine(): array
    {
        return [(int) now()->year - 1, (int) now()->year, (int) now()->year + 1];
    }

    public function prebaci(string $sifra): void
    {
        abort_unless(isset(EkoSheme::SHEME[$sifra]), 404);
        $postoji = EkoShema::where(['user_id' => auth()->id(), 'godina' => $this->godina, 'sifra' => $sifra])->first();
        $postoji ? $postoji->delete() : EkoShema::create(['user_id' => auth()->id(), 'godina' => $this->godina, 'sifra' => $sifra, 'dokumenti' => []]);
    }

    public function dokument(string $sifra, string $kljuc): void
    {
        abort_unless(isset(EkoSheme::SHEME[$sifra]['dokumenti'][$kljuc]), 404);
        $s = EkoShema::where(['user_id' => auth()->id(), 'godina' => $this->godina, 'sifra' => $sifra])->firstOrFail();
        $d = $s->dokumenti ?? [];
        $d = in_array($kljuc, $d, true) ? array_values(array_diff($d, [$kljuc])) : [...$d, $kljuc];
        $s->update(['dokumenti' => $d]);
    }

    public function render()
    {
        $odabrane = EkoShema::where('user_id', auth()->id())->where('godina', $this->godina)->get()->keyBy('sifra');

        return view('livewire.eko-sheme', [
            'sheme' => EkoSheme::SHEME,
            'odabrane' => $odabrane,
            'godine' => $this->godine(),
            'provjere' => $odabrane->keys()->mapWithKeys(fn ($s) => [$s => EkoSheme::provjere((int) auth()->id(), $s, $this->godina)]),
        ]);
    }
}
