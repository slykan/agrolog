<?php

namespace Tests\Feature;

use App\Livewire\PlaviDizelPregled;
use App\Models\DizelKvota;
use App\Models\GorivoDan;
use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\User;
use App\Support\PlaviDizel;
use App\Support\Upozorenja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Plavi dizel: norme iz Priloga 1, izračun iz parcela godine prije, potrošnja iz goriva, upozorenja i stranice. */
class PlaviDizelTest extends TestCase
{
    use RefreshDatabase;

    public function test_kategorije_kultura(): void
    {
        $this->assertSame('ostalo', PlaviDizel::kategorija('KUKURUZ'));
        $this->assertSame('ostalo', PlaviDizel::kategorija('Soja'));
        $this->assertSame('ostalo', PlaviDizel::kategorija('Uljana repica'));
        $this->assertSame('ostalo', PlaviDizel::kategorija('Kukuruz šećerac'));
        $this->assertSame('secerna_repa', PlaviDizel::kategorija('Šećerna repa'));
        $this->assertSame('orah_lijeska', PlaviDizel::kategorija('Lješnjak'));
        $this->assertSame('orah_lijeska', PlaviDizel::kategorija('Lijeska'));
        $this->assertSame('vocnjak', PlaviDizel::kategorija('Jabuka'));
        $this->assertSame('vinograd', PlaviDizel::kategorija('Vinova loza'));
        $this->assertSame('povrce', PlaviDizel::kategorija('Rajčica'));
        $this->assertSame('livada', PlaviDizel::kategorija('Livada'));
        $this->assertSame('livada', PlaviDizel::kategorija('Nešto', 'Livada'));
        $this->assertSame('vocnjak', PlaviDizel::kategorija('Nepoznato', 'Voćnjak'));
    }

    public function test_stoka_puna_uvjetna_grla(): void
    {
        // 12 krava × 180 + 286 brojlera = 2 UG × 6 + 59 košnica = 1 SJ × 450
        $this->assertSame(2160.0 + 12 + 450, PlaviDizel::litreStoka(['mlijecne_krave' => 12, 'brojleri' => 286, 'pcele' => 59]));
    }

    public function test_izracun_iz_parcela_prethodne_godine_i_potrosnja(): void
    {
        $u = User::factory()->create();
        $p1 = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '111', 'povrsina_ha' => 30]);
        $p2 = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '222', 'povrsina_ha' => 3]);
        $p3 = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '333', 'povrsina_ha' => 2, 'arkod_vrsta_uporabe' => 'Livada']);
        Kultura::create(['user_id' => $u->id, 'parcela_id' => $p1->id, 'naziv' => 'Pšenica', 'posadjena_povrsina_ha' => 30, 'godina' => 2026]);
        Kultura::create(['user_id' => $u->id, 'parcela_id' => $p1->id, 'naziv' => 'Rajčica', 'posadjena_povrsina_ha' => 30, 'godina' => 2026]);   // postrni: ne broji se dvaput
        Kultura::create(['user_id' => $u->id, 'parcela_id' => $p2->id, 'naziv' => 'Šećerna repa', 'posadjena_povrsina_ha' => 3, 'godina' => 2026]);
        Kultura::create(['user_id' => $u->id, 'parcela_id' => $p3->id, 'naziv' => 'Trava', 'posadjena_povrsina_ha' => 0, 'godina' => 2026]);
        Kultura::create(['user_id' => $u->id, 'parcela_id' => $p2->id, 'naziv' => 'Krumpir', 'posadjena_povrsina_ha' => 3, 'godina' => 2027]);   // druga godina

        GorivoDan::create(['user_id' => $u->id, 'datum' => '2027-03-10', 'litara' => 500, 'iznos' => 500]);
        GorivoDan::create(['user_id' => $u->id, 'datum' => '2026-10-10', 'litara' => 900, 'iznos' => 900]);   // 2026 se ne broji

        $iz = PlaviDizel::izracun($u->id, 2027);
        $this->assertSame(35.0, $iz['ha']);
        $this->assertEquals(6000 + 900 + 100, $iz['procjena']);
        $this->assertEquals(500, $iz['potroseno']);
        $this->assertNull($iz['ostalo']);

        DizelKvota::create(['user_id' => $u->id, 'godina' => 2027, 'odobreno_l' => 7000, 'korekcija_l' => 100]);
        $iz = PlaviDizel::izracun($u->id, 2027);
        $this->assertEquals(600, $iz['potroseno']);
        $this->assertEquals(6400, $iz['ostalo']);
        $this->assertSame(8, $iz['posto']);
    }

    public function test_upozorenja_80_90_i_prekoraceno(): void
    {
        $u = User::factory()->create();
        $g = (int) now()->year;
        DizelKvota::create(['user_id' => $u->id, 'godina' => $g, 'odobreno_l' => 1000]);
        $dan = GorivoDan::create(['user_id' => $u->id, 'datum' => now()->startOfYear()->toDateString(), 'litara' => 850, 'iznos' => 1]);

        $this->assertSame('dizel-80-' . $g, PlaviDizel::upozorenja($u->id)[0]['kljuc']);
        $dan->update(['litara' => 920]);
        $this->assertSame('dizel-90-' . $g, PlaviDizel::upozorenja($u->id)[0]['kljuc']);
        $dan->update(['litara' => 1001]);
        $this->assertSame('dizel-100-' . $g, PlaviDizel::upozorenja($u->id)[0]['kljuc']);
        $this->assertTrue(Upozorenja::za($u->fresh())->contains(fn ($s) => str_starts_with($s['kljuc'], 'dizel-100-')));
    }

    public function test_bez_odobrene_kolicine_nema_upozorenja(): void
    {
        $u = User::factory()->create();
        GorivoDan::create(['user_id' => $u->id, 'datum' => now()->toDateString(), 'litara' => 5000, 'iznos' => 1]);
        $this->assertSame([], PlaviDizel::upozorenja($u->id));
    }

    public function test_stranica_i_livewire(): void
    {
        $u = User::factory()->create();
        $p = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '444', 'povrsina_ha' => 2]);
        $k = Kultura::create(['user_id' => $u->id, 'parcela_id' => $p->id, 'naziv' => 'Mješavina', 'posadjena_povrsina_ha' => 2, 'godina' => (int) now()->year - 1]);

        $this->actingAs($u)->get('/plavi-dizel')->assertOk()->assertSee('Plavi dizel za ' . now()->year . '.');

        Livewire::actingAs($u)->test(PlaviDizelPregled::class)
            ->set('odobreno', 1200)->set('stoka.mlijecne_krave', 2)->call('spremi')->assertHasNoErrors()
            ->call('postaviKategoriju', $k->id, 'povrce')
            ->set('naKartici', 1000)->call('uskladi')->assertHasNoErrors();

        $kv = DizelKvota::where('user_id', $u->id)->first();
        $this->assertEquals(1200, $kv->odobreno_l);
        $this->assertSame(['mlijecne_krave' => 2], $kv->stoka);
        $this->assertSame([(string) $k->id => 'povrce'], array_map('strval', $kv->kategorije));
        $this->assertEquals(200, $kv->korekcija_l);

        $iz = PlaviDizel::izracun($u->id, (int) now()->year);
        $this->assertEquals(2 * 600 + 2 * 180, $iz['procjena']);
        $this->assertEquals(1000, $iz['ostalo']);
    }

    public function test_javni_kalkulator(): void
    {
        $this->get('/alati/kalkulator-plavog-dizela')->assertOk()
            ->assertSee('Kalkulator plavog dizela')->assertSee('Livade i pašnjaci')->assertSee('NN 107/26');
        $this->get('/alati')->assertOk()->assertSee('kalkulator-plavog-dizela');
        $this->get('/novosti/plavi-dizel-kvota-i-potrosnja')->assertOk();
    }
}
