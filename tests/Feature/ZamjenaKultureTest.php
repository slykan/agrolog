<?php

namespace Tests\Feature;

use App\Livewire\ParcelaManager;
use App\Livewire\PrskanjeTable;
use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\Prskanje;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ZamjenaKultureTest extends TestCase
{
    use RefreshDatabase;

    private function setup_(): array
    {
        $u = User::factory()->create();
        $p = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '1708275', 'povrsina_ha' => 2]);
        $jecam = Kultura::create(['user_id' => $u->id, 'parcela_id' => $p->id, 'naziv' => 'Ječam', 'posadjena_povrsina_ha' => 2, 'godina' => 2026]);
        Prskanje::create(['user_id' => $u->id, 'kultura_id' => $jecam->id, 'datum_tretiranja' => '2026-04-10', 'trgovacki_naziv_sredstva' => 'X', 'kolicina_sredstva_l_ha' => 1]);

        return [$u, $p, $jecam];
    }

    public function test_zamjena_cuva_staru_kulturu_i_zapise(): void
    {
        [$u, $p, $jecam] = $this->setup_();

        Livewire::actingAs($u)->test(ParcelaManager::class)
            ->call('zamijeniKulturu', $jecam->id)
            ->set('kulturaForm.naziv', 'Kukuruz')
            ->set('zavrsenaDatum', '2026-07-05')
            ->call('saveKultura')
            ->assertHasNoErrors();

        $jecam->refresh();
        $this->assertSame('Ječam', $jecam->naziv);
        $this->assertSame('2026-07-05', $jecam->zavrsena_at->toDateString());
        $this->assertSame($jecam->id, Prskanje::first()->kultura_id);
        $this->assertDatabaseHas('kulture', ['parcela_id' => $p->id, 'naziv' => 'Kukuruz', 'zavrsena_at' => null]);
    }

    public function test_naziv_kulture_sa_zapisima_se_ne_mijenja(): void
    {
        [$u, , $jecam] = $this->setup_();

        Livewire::actingAs($u)->test(ParcelaManager::class)
            ->call('editKultura', $jecam->id)
            ->set('kulturaForm.naziv', 'Kukuruz')
            ->call('saveKultura')
            ->assertHasErrors('kulturaForm.naziv');

        $this->assertSame('Ječam', $jecam->fresh()->naziv);
    }

    public function test_kultura_sa_zapisima_se_ne_brise(): void
    {
        [$u, $p, $jecam] = $this->setup_();

        Livewire::actingAs($u)->test(ParcelaManager::class)
            ->call('deleteKultura', $jecam->id)
            ->call('deleteParcela', $p->id);

        $this->assertNotNull($jecam->fresh());
        $this->assertNotNull($p->fresh());
        $this->assertSame(1, Prskanje::count());
    }

    public function test_parcela_sa_zapisima_se_arhivira_a_evidencija_ostaje(): void
    {
        [$u, $p, $jecam] = $this->setup_();

        $c = Livewire::actingAs($u)->test(ParcelaManager::class)->call('deleteParcela', $p->id);

        $this->assertNotNull($p->fresh()->arhivirana_at);
        $this->assertNotNull($jecam->fresh()->zavrsena_at);          // kultura završena kao kod zamjene
        $this->assertSame(1, Prskanje::count());                     // zapis ostaje
        $this->assertNotContains($p->id, $c->instance()->parcele->pluck('id')->all());
        $this->assertContains($p->id, $c->instance()->arhivirane->pluck('id')->all());
        $this->assertNotContains($jecam->id, Livewire::actingAs($u)->test(PrskanjeTable::class)->instance()->filteredKulture->pluck('id')->all());

        // ista ARKOD parcela se ne upisuje ponovno nego vraća iz arhive
        $c->call('novaParcela')->set('parcelaForm.arkod_broj', $p->arkod_broj)->call('saveParcela')->assertHasErrors('parcelaForm.arkod_broj');
        $c->call('vratiParcelu', $p->id);
        $this->assertNull($p->fresh()->arhivirana_at);
        $this->assertSame(1, Prskanje::count());
    }

    public function test_model_ne_da_obrisati_parcelu_ni_kulturu_sa_zapisima(): void
    {
        [, $p, $jecam] = $this->setup_();

        try { $p->delete(); $this->fail('parcela obrisana'); } catch (\LogicException) {}
        try { $jecam->delete(); $this->fail('kultura obrisana'); } catch (\LogicException) {}
        $this->assertSame(1, Prskanje::count());
    }

    public function test_parcela_samo_s_troskovima_se_arhivira(): void
    {
        $u = \App\Models\User::factory()->create();
        $p = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '8888888', 'povrsina_ha' => 2]);
        $k = Kultura::create(['user_id' => $u->id, 'parcela_id' => $p->id, 'naziv' => 'Suncokret', 'posadjena_povrsina_ha' => 2, 'godina' => date('Y')]);
        $k->update(['trosak_sjeme' => 350]);

        Livewire::actingAs($u)->test(ParcelaManager::class)->call('deleteParcela', $p->id)->call('deleteKultura', $k->id);

        $this->assertNotNull($p->fresh()->arhivirana_at);
        $this->assertEquals(350, (float) $k->fresh()->trosak_sjeme);
    }

    public function test_parcela_bez_zapisa_se_brise(): void
    {
        $u = \App\Models\User::factory()->create();
        $p = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '7777777', 'povrsina_ha' => 1]);

        Livewire::actingAs($u)->test(ParcelaManager::class)->call('deleteParcela', $p->id);
        $this->assertNull($p->fresh());
    }

    public function test_zavrsena_kultura_se_ne_nudi_za_nove_zapise(): void
    {
        [$u, , $jecam] = $this->setup_();
        $jecam->update(['zavrsena_at' => '2026-07-05']);

        $ids = Livewire::actingAs($u)->test(PrskanjeTable::class)->instance()->filteredKulture->pluck('id');
        $this->assertNotContains($jecam->id, $ids->all());
    }
}
