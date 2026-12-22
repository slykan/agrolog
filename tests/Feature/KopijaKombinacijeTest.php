<?php

namespace Tests\Feature;

use App\Livewire\PrskanjeTable;
use App\Models\Prskanje;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class KopijaKombinacijeTest extends TestCase
{
    use RefreshDatabase;

    private function kultura(User $u, string $arkod, float $ha, ?string $zavrsena = null): int
    {
        $p = DB::table('parcele')->insertGetId(['user_id' => $u->id, 'arkod_broj' => $arkod, 'povrsina_ha' => $ha, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('kulture')->insertGetId(['user_id' => $u->id, 'parcela_id' => $p, 'naziv' => 'Pšenica', 'posadjena_povrsina_ha' => $ha, 'godina' => 2026, 'zavrsena_at' => $zavrsena, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_kombinacija_se_kopira_na_odabrane_parcele_s_njihovom_povrsinom(): void
    {
        $u = User::factory()->create();
        $izvor = $this->kultura($u, '1000001', 2.0);
        $a = $this->kultura($u, '1000002', 3.5);
        $b = $this->kultura($u, '1000003', 1.25);
        $zavrsena = $this->kultura($u, '1000004', 4.0, '2026-08-01');
        $tudja = $this->kultura(User::factory()->create(), '1000005', 9.0);

        $p1 = Prskanje::create(['user_id' => $u->id, 'kultura_id' => $izvor, 'datum_tretiranja' => '2026-04-10', 'trgovacki_naziv_sredstva' => 'Herbicid A', 'registracijski_broj' => 'R-1', 'kolicina_sredstva_l_ha' => 1.2, 'kolicina_vode_l_ha' => 200, 'tretirana_povrsina_ha' => 2.0]);
        Prskanje::create(['user_id' => $u->id, 'kultura_id' => $izvor, 'datum_tretiranja' => '2026-04-10', 'trgovacki_naziv_sredstva' => 'Fungicid B', 'kolicina_sredstva_l_ha' => 0.5, 'tretirana_povrsina_ha' => 2.0]);
        Prskanje::create(['user_id' => $u->id, 'kultura_id' => $izvor, 'datum_tretiranja' => '2026-05-01', 'trgovacki_naziv_sredstva' => 'Drugi dan', 'kolicina_sredstva_l_ha' => 1]);
        // na parceli A Herbicid A taj dan već postoji: ne duplicira se
        Prskanje::create(['user_id' => $u->id, 'kultura_id' => $a, 'datum_tretiranja' => '2026-04-10', 'trgovacki_naziv_sredstva' => 'Herbicid A', 'kolicina_sredstva_l_ha' => 1.2]);

        Livewire::actingAs($u)->test(PrskanjeTable::class)
            ->call('otvoriKopiju', $p1->id)
            ->assertCount('kopijaSredstva', 2)
            ->assertSet('kopijaDatum', '2026-04-10')
            ->assertDontSee('1000004')
            ->set('kopijaTrazi', '1000')
            ->call('oznaciSveKopija')
            ->assertCount('kopijaKulture', 2)
            ->set('kopijaKulture', [(string) $a, (string) $b, (string) $zavrsena, (string) $tudja])
            ->call('spremiKopiju')
            ->assertHasNoErrors()
            ->assertSet('kopijaKulturaId', null)
            ->assertSee('Kopirano: 3 zapisa na 2 parcele. Preskočeno 1');

        $this->assertSame(2, Prskanje::where('kultura_id', $b)->count());
        $this->assertEquals(1.25, (float) Prskanje::where('kultura_id', $b)->where('trgovacki_naziv_sredstva', 'Herbicid A')->value('tretirana_povrsina_ha'));
        $this->assertSame('R-1', Prskanje::where('kultura_id', $b)->where('trgovacki_naziv_sredstva', 'Herbicid A')->value('registracijski_broj'));
        $this->assertSame(2, Prskanje::where('kultura_id', $a)->count());
        $this->assertSame(0, Prskanje::whereIn('kultura_id', [$zavrsena, $tudja])->count());
    }

    public function test_bez_odabrane_parcele_javlja_gresku(): void
    {
        $u = User::factory()->create();
        $k = $this->kultura($u, '2000001', 1);
        $p = Prskanje::create(['user_id' => $u->id, 'kultura_id' => $k, 'datum_tretiranja' => '2026-04-10', 'trgovacki_naziv_sredstva' => 'X', 'kolicina_sredstva_l_ha' => 1]);

        Livewire::actingAs($u)->test(PrskanjeTable::class)
            ->call('otvoriKopiju', $p->id)
            ->call('spremiKopiju')
            ->assertHasErrors('kopijaKulture');
    }
}
