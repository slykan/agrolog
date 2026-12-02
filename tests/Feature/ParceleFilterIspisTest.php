<?php

namespace Tests\Feature;

use App\Livewire\ParcelaManager;
use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Parcele & Kulture: filter po kulturi i ispis / PDF popisa (ARKOD broj, kultura, površina). */
class ParceleFilterIspisTest extends TestCase
{
    use RefreshDatabase;

    private function podaci(): User
    {
        $u = User::factory()->create();
        $p1 = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '1111111', 'povrsina_ha' => 5]);
        $p2 = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '2222222', 'povrsina_ha' => 3]);
        Parcela::create(['user_id' => $u->id, 'arkod_broj' => '3333333', 'povrsina_ha' => 1]);
        Kultura::create(['user_id' => $u->id, 'parcela_id' => $p1->id, 'naziv' => 'Pšenica', 'posadjena_povrsina_ha' => 4.5, 'godina' => date('Y')]);
        Kultura::create(['user_id' => $u->id, 'parcela_id' => $p2->id, 'naziv' => 'Kukuruz', 'posadjena_povrsina_ha' => 3, 'godina' => date('Y')]);
        Kultura::create(['user_id' => $u->id, 'parcela_id' => $p2->id, 'naziv' => 'Pšenica', 'posadjena_povrsina_ha' => 2, 'godina' => date('Y') - 1, 'zavrsena_at' => now()]);

        return $u;
    }

    public function test_filter_po_kulturi(): void
    {
        $u = $this->podaci();
        $this->actingAs($u);

        $c = Livewire::test(ParcelaManager::class);
        $this->assertCount(3, $c->instance()->parcele);
        $this->assertSame(['Kukuruz', 'Pšenica'], $c->instance()->kultureZaFilter->pluck('naziv')->all());

        $c->set('filterKultura', 'Pšenica');
        $this->assertSame(['1111111'], $c->instance()->parcele->pluck('arkod_broj')->all());   // završena pšenica na 2222222 se ne broji
        $c->assertSee('Ispis / PDF: Pšenica');
    }

    public function test_ispis_i_pdf(): void
    {
        $u = $this->podaci();

        $this->actingAs($u)->get('/parcele/ispis?kultura=Pšenica')->assertOk()
            ->assertSee('1111111')->assertSee('4,50')->assertDontSee('2222222')->assertDontSee('Kukuruz');

        $this->actingAs($u)->get('/parcele/ispis')->assertOk()
            ->assertSee('Kukuruz')->assertSee('bez kulture')->assertSee('8,50');   // 4,5 + 3 + 1 (parcela bez kulture)

        $r = $this->actingAs($u)->get('/parcele/pdf?kultura=Pšenica')->assertOk();
        $this->assertSame('application/pdf', $r->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $r->getContent());
    }

    public function test_tudje_parcele_nisu_u_ispisu(): void
    {
        $this->podaci();
        $drugi = User::factory()->create();

        $this->actingAs($drugi)->get('/parcele/ispis')->assertOk()->assertDontSee('1111111')->assertSee('Nema upisanih parcela');
    }
}
