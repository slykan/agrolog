<?php

namespace App\Livewire;

use App\Models\Parcela;
use App\Support\JzUvoz as Citac;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

/**
 * Uvoz parcela iz PDF-a Jedinstvenog zahtjeva (AGRONET → „Predispis zahtjeva”): pregled s kvačicama,
 * nove se dodaju, postojeće (po ARKOD broju) se preskaču, arhivirane se vraćaju samo ako ih korisnik označi.
 */
class JzUvoz extends Component
{
    use WithFileUploads;

    #[Url(as: 'uvoz', except: false)]
    public bool $otvoren = false;

    public $pdf = null;

    /** @var list<array{arkod: string, naziv: string, uporaba: string, povrsina_ha: float, stanje: string, ha_sada: ?float}> */
    public array $pregled = [];

    /** @var list<string> ARKOD brojevi označeni za uvoz */
    public array $odabrane = [];

    public ?int $godina = null;

    public string $greska = '';

    public function otvori(): void
    {
        $this->otvoren = true;
    }

    public function zatvori(): void
    {
        $this->reset(['otvoren', 'pdf', 'pregled', 'odabrane', 'godina', 'greska']);
    }

    public function updatedPdf(): void
    {
        $this->greska = '';
        $this->pregled = [];
        $this->validate(['pdf' => 'required|file|mimes:pdf|max:12288'], [], ['pdf' => 'PDF zahtjeva']);

        try {
            $podaci = Citac::procitaj(Citac::tekst($this->pdf->getRealPath()));
        } catch (RuntimeException $e) {
            $this->greska = $e->getMessage();

            return;
        } finally {
            $this->pdf->delete();   // osobni podaci (OIB, IBAN) se ne čuvaju
            $this->pdf = null;
        }

        $postojece = $this->postojece();
        $this->godina = $podaci['godina'];
        $this->pregled = array_map(function (array $p) use ($postojece) {
            $s = $postojece->get($p['arkod']);

            return $p + [
                'stanje' => ! $s ? 'nova' : ($s->arhivirana_at ? 'arhiva' : 'postoji'),
                'ha_sada' => $s ? (float) $s->povrsina_ha : null,
            ];
        }, $podaci['parcele']);
        $this->odabrane = array_values(array_map(fn ($p) => $p['arkod'], array_filter($this->pregled, fn ($p) => $p['stanje'] === 'nova')));
    }

    public function uvezi(): void
    {
        $odabrane = array_flip(array_map('strval', $this->odabrane));
        $nove = $vracene = 0;
        DB::transaction(function () use ($odabrane, &$nove, &$vracene) {
            // stanje se provjerava iznova u bazi: pregled je javno svojstvo komponente i preglednik ga može mijenjati
            $postojece = $this->postojece();
            foreach ($this->pregled as $p) {
                $arkod = (string) ($p['arkod'] ?? '');
                $ha = (float) ($p['povrsina_ha'] ?? 0);
                if (! isset($odabrane[$arkod]) || ! preg_match('/^\d{5,8}$/', $arkod) || $ha <= 0 || $ha > 10000) {
                    continue;
                }
                $s = $postojece->get($arkod);
                if ($s && $s->arhivirana_at) {
                    $s->update(['arhivirana_at' => null]);
                    $vracene++;
                }
                if ($s) {
                    continue;
                }
                // oblik i službeni podaci s ARKOD-a dolaze kod prvog prikaza karte (ParcelaArkodController)
                $postojece[$arkod] = Parcela::create([
                    'user_id' => auth()->id(),
                    'arkod_broj' => $arkod,
                    'naziv' => Parcela::nazivIzArkoda((string) ($p['naziv'] ?? '')),
                    'povrsina_ha' => round($ha, 4),
                    'rucno_ucrtana' => false,
                ]);
                $nove++;
            }
        });

        // karta na stranici je izvan Livewirea, pa se stranica učita iznova
        session()->flash('jz-uvoz', 'Uvezeno parcela: ' . $nove . ($vracene ? ', vraćeno iz arhive: ' . $vracene : '') . '. Dodajte im kulture gumbom „+ Kultura”.');
        $this->redirectRoute('parcele');
    }

    /** Korisnikove parcele (i arhivirane) po ARKOD broju bez razmaka i crtica. */
    private function postojece(): Collection
    {
        return Parcela::where('user_id', auth()->id())->get()
            ->keyBy(fn (Parcela $p) => preg_replace('/\D/', '', (string) $p->arkod_broj));
    }

    public function render()
    {
        return view('livewire.jz-uvoz');
    }
}
