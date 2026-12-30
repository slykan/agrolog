<?php

namespace Tests\Feature;

use App\Livewire\PotporePregled;
use App\Models\EkoShema;
use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\PotporaProcjena;
use App\Models\User;
use App\Support\Potpore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Procjena potpora po NN 102/26: izravna, eko sheme, vezana, ANC; izračun iz gospodarstva; stranice. */
class PotporeTest extends TestCase
{
    use RefreshDatabase;

    private function red(array $iz, string $kod): ?array
    {
        return collect($iz['redovi'])->firstWhere('kod', $kod);
    }

    public function test_izravna_i_granice(): void
    {
        $iz = Potpore::izracun(['oranice' => 40, 'mladi' => true]);
        $this->assertEquals(40 * 130, $this->red($iz, '21.01')['iznos']);
        $this->assertEquals(round(30 * 110.22, 2), $this->red($iz, '26.01')['iznos']);   // samo prvih 30 ha
        $this->assertEquals(round(40 * 85.42, 2), $this->red($iz, '30.01')['iznos']);
        $this->assertEquals(round(40 * 130 * 0.9 + 30 * 110.22 * 0.9 + 40 * 85.42 * 0.8, 2), $iz['od']);

        $prava = Potpore::izracun(['oranice' => 10, 'prava' => 8]);
        $this->assertEquals(8 * 130, $this->red($prava, '21.01')['iznos']);

        $malo = Potpore::izracun(['oranice' => 0.8, 'vezana' => ['krave_mlijeko' => 3]]);
        $this->assertNull($this->red($malo, '21.01'));
        $this->assertEquals(3 * 247, $malo['ukupno']);
        $this->assertNotEmpty($malo['napomene']);
    }

    public function test_eko_sheme_kombinacije(): void
    {
        $iz = Potpore::izracun(['oranice' => 20, 'trajni' => 5, 'eko' => ['31.01' => 100000, '31.04' => 100000, '31.05' => 10, '31.08' => 100000], 'ranjivo' => true]);
        $this->assertEquals(25 * 62, $this->red($iz, '31.01')['iznos']);
        $this->assertEquals(20 * 169, $this->red($iz, '31.04')['iznos']);   // ranjivo područje
        $this->assertEquals(10 * 117, $this->red($iz, '31.05')['iznos']);   // uz 31.04
        $this->assertEquals(5 * 250, $this->red($iz, '31.08')['iznos']);

        $tvpv = Potpore::izracun(['travnjaci' => 4, 'eko' => ['31.07' => 100000], 'tvpv_zona' => 'mediteranska']);
        $this->assertEquals(4 * 113, $this->red($tvpv, '31.07')['iznos']);
    }

    public function test_vezana_i_anc(): void
    {
        $iz = Potpore::izracun(['oranice' => 60, 'vezana' => ['repa' => 0.5, 'povrce' => 25, 'ovce_koze' => 8, 'junad' => 10], 'anc_zona' => 'zpo', 'anc_ha' => 60]);
        $this->assertEquals(0, $this->red($iz, '32.07')['iznos']);                 // ispod 1 ha
        $this->assertEquals(round(20 * 162.02, 2), $this->red($iz, '32.05')['iznos']);   // prvih 20 ha
        $this->assertEquals(0, $this->red($iz, '32.04')['iznos']);                 // ispod 10 grla
        $this->assertEquals(800, $this->red($iz, '32.02')['iznos']);
        $this->assertEquals(round(20 * 132 + 30 * 66 + 10 * 19.8, 2), $this->red($iz, '71.01.02')['iznos']);
    }

    public function test_skupine_kultura(): void
    {
        $this->assertSame('povrce', Potpore::vezanaSkupina('Rajčica', 'povrce'));
        $this->assertNull(Potpore::vezanaSkupina('Krumpir', 'krumpir'));
        $this->assertSame('voce:jabuka', Potpore::vezanaSkupina('Jabuka', 'vocnjak'));
        $this->assertSame('voce:lijeska', Potpore::vezanaSkupina('Lješnjak', 'orah_lijeska'));
        $this->assertNull(Potpore::vezanaSkupina('Vinova loza', 'vinograd'));
        $this->assertSame('repa', Potpore::vezanaSkupina('Šećerna repa', 'secerna_repa'));
        $this->assertSame('proteinske', Potpore::vezanaSkupina('Lucerna', 'ostalo'));
        $this->assertNull(Potpore::vezanaSkupina('Soja', 'ostalo'));
        $this->assertSame('proteinske', Potpore::vezanaSkupina('Soja', 'ostalo', true));
        $this->assertNull(Potpore::vezanaSkupina('KUKURUZ', 'ostalo'));
    }

    public function test_iz_gospodarstva(): void
    {
        $u = User::factory()->create();
        $g = 2027;
        $mk = function (string $arkod, float $ha, string $kultura, ?string $vrsta = null) use ($u, $g) {
            $p = Parcela::create(['user_id' => $u->id, 'arkod_broj' => $arkod, 'povrsina_ha' => $ha, 'arkod_vrsta_uporabe' => $vrsta]);

            return Kultura::create(['user_id' => $u->id, 'parcela_id' => $p->id, 'naziv' => $kultura, 'posadjena_povrsina_ha' => $ha, 'godina' => $g]);
        };
        $mk('1', 10, 'Pšenica');
        $mk('2', 1.5, 'Jabuka');
        $mk('3', 0.3, 'Paprika');        // ispod 0,5 ha: ne ulazi u 32.05
        $mk('4', 0.6, 'Rajčica');
        $mk('5', 2, 'Livada', 'Livada');
        $grasak = $mk('6', 1, 'Grašak');
        EkoShema::create(['user_id' => $u->id, 'godina' => $g, 'sifra' => '31.01', 'dokumenti' => []]);

        $iz = Potpore::izGospodarstva($u->id, $g);
        $this->assertEqualsWithDelta(11.9, $iz['ulaz']['oranice'], 0.001);
        $this->assertEqualsWithDelta(1.5, $iz['ulaz']['trajni'], 0.001);
        $this->assertEqualsWithDelta(2, $iz['ulaz']['travnjaci'], 0.001);
        $this->assertEqualsWithDelta(0.6, $iz['ulaz']['vezana']['povrce'], 0.001);
        $this->assertEqualsWithDelta(1.5, $iz['ulaz']['vezana']['voce'], 0.001);
        $this->assertEqualsWithDelta(1, $iz['ulaz']['vezana']['proteinske'], 0.001);
        $this->assertEqualsWithDelta(15.4, $iz['ulaz']['eko']['31.01'], 0.001);

        Livewire::actingAs($u)->test(PotporePregled::class, ['godina' => $g])
            ->set('godina', $g)
            ->set('mladi', true)->set('grla.junad', 5)->call('spremi')->assertHasNoErrors()
            ->call('postaviVezanu', $grasak->id, 'povrce')
            ->call('prebaciEko', '31.06');

        $p = PotporaProcjena::where('user_id', $u->id)->where('godina', $g)->first();
        $this->assertTrue($p->postavke['mladi']);
        $this->assertSame(['junad' => 5], $p->postavke['grla']);
        $iz = Potpore::izGospodarstva($u->id, $g);
        $this->assertEqualsWithDelta(1.6, $iz['ulaz']['vezana']['povrce'], 0.001);
        $this->assertArrayHasKey('31.06', $iz['ulaz']['eko']);
        $rez = Potpore::izracun($iz['ulaz']);
        $this->assertNotNull(collect($rez['redovi'])->firstWhere('kod', '30.01'));
    }

    public function test_stranice(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/potpore')->assertOk()->assertSee('Okvirne potpore');
        $this->get('/alati/kalkulator-potpora')->assertOk()->assertSee('Kalkulator potpora 2027')->assertSee('NN 102/26');
        $this->getJson('/alati/kalkulator-potpora/izracun?oranice=10&eko[31.01]=100000&vezana[repa]=2')->assertOk()
            ->assertJsonPath('ukupno', round(10 * 130 + 10 * 110.22 + 10 * 62 + 2 * 536, 2));
        $this->getJson('/alati/kalkulator-potpora/izracun?oranice=-5')->assertStatus(422);
        $this->get('/novosti/procjena-potpora-2027')->assertOk();
    }
}
