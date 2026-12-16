<?php

namespace Tests\Feature;

use App\Livewire\EkoShemePregled;
use App\Models\EkoShema;
use App\Models\Gnojidba;
use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\Rad;
use App\Models\User;
use App\Support\EkoSheme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Eko sheme: odabir po godini, obveze, provjere iz evidencije i dokumenti za Agenciju. */
class EkoShemeTest extends TestCase
{
    use RefreshDatabase;

    private function kultura(User $u, string $naziv, float $ha, string $uporaba = 'Oranica', bool $trajni = false): Kultura
    {
        $p = Parcela::create(['user_id' => $u->id, 'arkod_broj' => (string) random_int(1000000, 9999999), 'povrsina_ha' => $ha, 'arkod_vrsta_uporabe' => $uporaba]);

        return Kultura::create(['user_id' => $u->id, 'parcela_id' => $p->id, 'naziv' => $naziv, 'posadjena_povrsina_ha' => $ha, 'godina' => now()->year, 'trajni' => $trajni]);
    }

    public function test_odabir_sheme_i_dokumenata_po_godini(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('eko-sheme'))->assertOk()->assertSee('Za koje eko sheme ste tražili potporu?');

        $c = Livewire::actingAs($u)->test(EkoShemePregled::class)
            ->assertSee('Označite barem jednu eko shemu')
            ->call('prebaci', '31.04')
            ->assertSee('Analiza stajskog gnoja + račun')
            ->assertSee('Dostaviti Agenciji do 31.12.' . now()->year . '.')
            ->call('dokument', '31.04', 'plan-gnojidbe')
            ->assertSee('Pripremljeno 1 od 7');
        $this->assertSame(['plan-gnojidbe'], EkoShema::sole()->dokumenti);

        $c->set('godina', now()->year + 1)->assertSee('Označite barem jednu eko shemu');   // svaka godina zasebno
        $c->set('godina', now()->year)->call('prebaci', '31.04');
        $this->assertSame(0, EkoShema::count());
    }

    public function test_tudja_ili_nepostojeca_shema_ne_prolazi(): void
    {
        Livewire::actingAs(User::factory()->create())->test(EkoShemePregled::class)
            ->call('prebaci', '99.99')->assertStatus(404);
    }

    public function test_provjere_iz_evidencije(): void
    {
        $u = User::factory()->create();
        $soja = $this->kultura($u, 'Soja', 2);
        $this->kultura($u, 'Kukuruz', 8);
        $loza = $this->kultura($u, 'Vinova loza', 1, 'Vinograd', true);
        $kuk = $this->kultura($u, 'Pšenica', 1);
        $g = now()->year;
        Gnojidba::create(Gnojidba::sHranivima(['user_id' => $u->id, 'kultura_id' => $soja->id, 'datum' => now(), 'tip_gnojiva' => 'KAN 27% N', 'kolicina_kg_ha' => 100]));
        Gnojidba::create(Gnojidba::sHranivima(['user_id' => $u->id, 'kultura_id' => $loza->id, 'datum' => now(), 'tip_gnojiva' => 'NPK 15-15-15', 'kolicina_kg_ha' => 200]));
        foreach ([20000, 20000] as $kg) {
            Gnojidba::create(Gnojidba::sHranivima(['user_id' => $u->id, 'kultura_id' => $kuk->id, 'datum' => now(), 'tip_gnojiva' => 'Goveđi stajski gnoj', 'kolicina_kg_ha' => $kg]));
        }
        Rad::create(['user_id' => $u->id, 'kultura_id' => $kuk->id, 'datum' => now(), 'vrsta' => 'Oranje']);

        $leg = EkoSheme::provjere($u->id, '31.05', $g);
        $this->assertSame('upozorenje', $leg[0][0]);   // 2 od 11 ha = 18,2 %
        $this->assertStringContainsString('18,2 %', $leg[0][1]);
        $this->assertStringContainsString('KAN 27% N', $leg[1][1]);   // mineralno na leguminozi

        $stajski = EkoSheme::provjere($u->id, '31.04', $g);
        $this->assertSame('ok', $stajski[0][0]);
        $this->assertStringContainsString('200 kg N/ha', $stajski[1][1]);   // 2 × 100 kg N/ha zbrojeno > 170

        $this->assertStringContainsString('Oranje', EkoSheme::provjere($u->id, '31.06', $g)[0][1]);
        $eko = EkoSheme::provjere($u->id, '31.08', $g);
        $this->assertStringContainsString('NPK 15-15-15 je sintetsko mineralno gnojivo', $eko[1][1]);
        $this->assertSame([], EkoSheme::provjere($u->id, '31.01', $g));
        $this->assertSame('upozorenje', EkoSheme::provjere(User::factory()->create()->id, '31.04', $g)[0][0]);   // drugi korisnik nema ništa
    }
}
