<?php

namespace Tests\Feature;

use App\Livewire\GnojidbaTable;
use App\Livewire\PrskanjeTable;
use App\Livewire\RadoviTable;
use App\Livewire\SkladisteManager;
use App\Models\Gnojidba;
use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\Prskanje;
use App\Models\Rad;
use App\Models\Skladiste as SkladisteModel;
use App\Models\SkladisteUlaz;
use App\Models\User;
use App\Support\Skladiste;
use App\Support\Troskovi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class SjemeSjetvaTest extends TestCase
{
    use RefreshDatabase;

    private function kultura(User $u, float $ha = 2): Kultura
    {
        $p = Parcela::create(['user_id' => $u->id, 'arkod_broj' => (string) random_int(100000, 999999), 'povrsina_ha' => 3]);

        return Kultura::create(['user_id' => $u->id, 'parcela_id' => $p->id, 'naziv' => 'Pšenica', 'posadjena_povrsina_ha' => $ha, 'godina' => date('Y')]);
    }

    private function godina(): array
    {
        return [Carbon::create((int) date('Y'), 1, 1), Carbon::create((int) date('Y'), 12, 31)];
    }

    public function test_nabava_sjemena_i_sjetva_skida_sa_skladista_i_ulazi_u_trosak(): void
    {
        $u = User::factory()->create();
        $k = $this->kultura($u, 2);
        $this->actingAs($u);
        $s = SkladisteModel::create(['user_id' => $u->id, 'naziv' => 'Glavno', 'zadano' => true]);

        Livewire::test(SkladisteManager::class)->call('novaNabava', 'sjeme')
            ->assertSet('form.jedinica', 'kg')
            ->set('form.naziv', 'Pšenica Kraljica')->set('form.datum', date('Y') . '-01-02')
            ->set('form.kolicina', 1000)->set('form.cijena', 600)
            ->call('spremi')->assertHasNoErrors();
        $this->assertDatabaseHas('skladiste_ulazi', ['vrsta' => 'sjeme', 'naziv' => 'Pšenica Kraljica', 'jedinica' => 'kg']);

        Livewire::test(RadoviTable::class)->call('dodaj')
            ->set('form.kultura_id', $k->id)->set('form.datum', date('Y') . '-01-10')->set('form.vrsta', 'Sjetva')
            ->assertSee('Sjeme (kultura i sorta / hibrid)')
            ->set('form.sjeme_naziv', 'Pšenica Kraljica')->set('form.sjeme_kolicina_ha', 220)
            ->assertSee('ovaj zapis troši 440 kg')
            ->call('spremi')->assertHasNoErrors();

        $a = Skladiste::artikl($u, 'sjeme', 'Pšenica Kraljica');
        $this->assertEquals(560, $a['stanje']);   // 1000 − 220 × 2 ha

        $t = Troskovi::izracun($u, ...$this->godina());
        $this->assertEquals(264.0, $t['redovi']->firstWhere('kultura_id', $k->id)['sjeme']);   // 440 kg × 0,60 €
    }

    public function test_sjeme_se_ne_sprema_uz_rad_koji_nije_sjetva(): void
    {
        $u = User::factory()->create();
        $k = $this->kultura($u);
        $this->actingAs($u);

        Livewire::test(RadoviTable::class)->call('dodaj')
            ->set('form.kultura_id', $k->id)->set('form.vrsta', 'Oranje')
            ->assertDontSee('Sjeme (kultura i sorta / hibrid)')
            ->set('form.sjeme_naziv', 'Nešto')->set('form.sjeme_kolicina_ha', 5)
            ->call('spremi')->assertHasNoErrors();
        $this->assertNull(Rad::first()->sjeme_naziv);
    }

    public function test_izbornik_sjetva_otvara_formu_sa_sjetvom(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('radovi', ['vrsta' => 'sjetva']))->assertOk()->assertSee('Sjeme (kultura i sorta / hibrid)');
        $this->get(route('prskanje'))->assertSee(route('radovi', ['vrsta' => 'sjetva']), false);
    }

    public function test_rad_u_prskanju_i_gnojidbi_ulazi_u_radove_jednom_po_prolazu(): void
    {
        $u = User::factory()->create();
        $k = $this->kultura($u, 2);
        $dan = date('Y') . '-05-01';
        // dva sredstva u istom prolazu, oba s 15 €/ha → broji se jednom: 15 × 2 ha
        Prskanje::create(['user_id' => $u->id, 'kultura_id' => $k->id, 'datum_tretiranja' => $dan, 'trgovacki_naziv_sredstva' => 'A', 'kolicina_sredstva_l_ha' => 1, 'rad_eur_ha' => 15]);
        Prskanje::create(['user_id' => $u->id, 'kultura_id' => $k->id, 'datum_tretiranja' => $dan, 'trgovacki_naziv_sredstva' => 'B', 'kolicina_sredstva_l_ha' => 1, 'rad_eur_ha' => 15]);
        Gnojidba::create(['user_id' => $u->id, 'kultura_id' => $k->id, 'datum' => $dan, 'tip_gnojiva' => 'KAN', 'kolicina_kg_ha' => 200, 'rad_eur_ha' => 10]);

        $t = Troskovi::izracun($u, ...$this->godina());
        $this->assertEquals(50.0, $t['redovi']->firstWhere('kultura_id', $k->id)['radovi']);   // 30 + 20
    }

    public function test_forme_spremaju_rad_i_predlazu_zadnji(): void
    {
        $u = User::factory()->create();
        $k = $this->kultura($u);
        $this->actingAs($u);

        Livewire::test(PrskanjeTable::class)->call('addRow')
            ->set('form.kultura_id', $k->id)->set('form.kolicina_sredstva_l_ha', 1)->set('form.trgovacki_naziv_sredstva', 'X')
            ->set('form.rad_eur_ha', 12.5)->call('saveNew')->assertHasNoErrors();
        $this->assertEquals(12.5, (float) Prskanje::first()->rad_eur_ha);
        Livewire::test(PrskanjeTable::class)->call('addRow')->assertSet('form.rad_eur_ha', '12.50');

        Livewire::test(GnojidbaTable::class)->call('addRow')
            ->set('form.kultura_id', $k->id)->set('form.tip_gnojiva', 'KAN')->set('form.kolicina_kg_ha', 200)
            ->set('form.rad_eur_ha', '')->call('saveNew')->assertHasNoErrors();
        $this->assertNull(Gnojidba::first()->rad_eur_ha);
    }
}
