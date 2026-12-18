<?php

namespace Tests\Feature;

use App\Livewire\GnojidbaTable;
use App\Livewire\PrskanjeTable;
use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\Prskanje;
use App\Models\User;
use App\Support\NaParceli;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class NaParceliTest extends TestCase
{
    use RefreshDatabase;

    /** Kvadrat ~110 × 80 m kod Osijeka. */
    private const KVADRAT = [[45.5000, 18.7000], [45.5010, 18.7000], [45.5010, 18.7010], [45.5000, 18.7010]];

    private function gospodarstvo(): array
    {
        $u = User::factory()->create();
        $p = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '1515096', 'naziv' => 'Iza kuće', 'povrsina_ha' => 1,
            'arkod_poligon' => self::KVADRAT, 'lat' => 45.5005, 'lng' => 18.7005]);
        $k = Kultura::create(['user_id' => $u->id, 'parcela_id' => $p->id, 'naziv' => 'Pšenica', 'posadjena_povrsina_ha' => 0.9, 'godina' => 2026]);

        return [$u, $p, $k];
    }

    private function laziVrijeme(int $vjetar = 8): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response([
            'current' => ['temperature_2m' => 14.2, 'wind_speed_10m' => $vjetar, 'wind_gusts_10m' => $vjetar + 5, 'weather_code' => 1],
            'hourly' => ['precipitation_probability' => [0, 10, 20, 5, 0, 0]],
        ])]);
    }

    public function test_tocka_unutar_poligona_i_udaljenost_do_ruba(): void
    {
        $this->assertTrue(NaParceli::unutra(45.5005, 18.7005, self::KVADRAT));
        $this->assertFalse(NaParceli::unutra(45.5020, 18.7005, self::KVADRAT));
        // 0,001° sjeverno od gornjeg ruba ≈ 110 m
        $this->assertEqualsWithDelta(110, NaParceli::doRuba(45.5020, 18.7005, self::KVADRAT), 5);
        $this->assertSame(self::KVADRAT, NaParceli::prsten([self::KVADRAT]));
        $this->assertNull(NaParceli::prsten([[1, 2]]));
    }

    public function test_prepozna_parcelu_kad_je_korisnik_na_njoj(): void
    {
        [$u, $p, $k] = $this->gospodarstvo();
        $this->laziVrijeme();

        $this->actingAs($u)->postJson(route('na-parceli'), ['lat' => 45.5005, 'lng' => 18.7005, 'tocnost' => 8])
            ->assertOk()
            ->assertJsonPath('parcele.0.id', $p->id)
            ->assertJsonPath('parcele.0.unutra', true)
            ->assertJsonPath('parcele.0.kulture.0.naziv', 'Pšenica')
            ->assertJsonPath('parcele.0.kulture.0.prskanje', route('prskanje', ['kultura' => $k->id]))
            ->assertJsonPath('parcele.0.kulture.0.ponovi', null)
            ->assertJsonPath('uvjeti.povoljno', true)
            ->assertJsonPath('uvjeti.vjetar', 8);
    }

    public function test_najbliza_parcela_uz_rub_i_vjetar_za_prskanje(): void
    {
        [$u, $p] = $this->gospodarstvo();
        $this->laziVrijeme(22);

        $this->actingAs($u)->postJson(route('na-parceli'), ['lat' => 45.5020, 'lng' => 18.7005])
            ->assertOk()
            ->assertJsonPath('parcele.0.id', $p->id)
            ->assertJsonPath('parcele.0.unutra', false)
            ->assertJsonPath('parcele.0.blizu', true)
            ->assertJsonPath('uvjeti.povoljno', false)
            ->assertJsonPath('uvjeti.razlog', 'vjetar');
    }

    public function test_daleko_od_svih_parcela_i_tude_parcele_se_ne_vide(): void
    {
        [, $p] = $this->gospodarstvo();
        $drugi = User::factory()->create();
        Parcela::create(['user_id' => $drugi->id, 'arkod_broj' => '999', 'povrsina_ha' => 1, 'lat' => 45.0, 'lng' => 18.0]);
        $this->laziVrijeme();

        $this->actingAs($drugi)->postJson(route('na-parceli'), ['lat' => 45.5005, 'lng' => 18.7005])
            ->assertOk()->assertJsonCount(0, 'parcele')->assertJsonPath('bez_karte', false);

        auth()->logout();
        $this->postJson(route('na-parceli'), ['lat' => 45.5005, 'lng' => 18.7005])->assertUnauthorized();
    }

    public function test_link_otvara_obrazac_s_odabranom_kulturom(): void
    {
        [$u, , $k] = $this->gospodarstvo();
        $drugi = User::factory()->create();
        $tudja = Kultura::create(['user_id' => $drugi->id, 'parcela_id' => Parcela::create(['user_id' => $drugi->id, 'arkod_broj' => '1', 'povrsina_ha' => 1])->id,
            'naziv' => 'Kukuruz', 'posadjena_povrsina_ha' => 1, 'godina' => 2026]);
        $this->actingAs($u);

        Livewire::withQueryParams(['kultura' => $k->id])->test(PrskanjeTable::class)
            ->assertSet('showForm', true)->assertSet('form.kultura_id', $k->id)->assertSet('form.tretirana_povrsina_ha', 0.9);
        Livewire::withQueryParams(['kultura' => $k->id])->test(GnojidbaTable::class)
            ->assertSet('showForm', true)->assertSet('form.kultura_id', $k->id);
        Livewire::withQueryParams(['kultura' => $tudja->id])->test(PrskanjeTable::class)
            ->assertSet('showForm', false)->assertSet('form.kultura_id', '');
    }

    public function test_ponovi_zadnje_prskanje(): void
    {
        [$u, $p, $k] = $this->gospodarstvo();
        foreach ([['2026-05-01', 'STARO', 1], ['2026-06-10', 'NOVO SREDSTVO', 2.5]] as [$datum, $sredstvo, $doza]) {
            Prskanje::create(['user_id' => $u->id, 'kultura_id' => $k->id,
                'datum_tretiranja' => $datum, 'tretirana_povrsina_ha' => 0.9, 'trgovacki_naziv_sredstva' => $sredstvo,
                'registracijski_broj' => 'UP/I-320-20/' . $doza, 'kolicina_sredstva_l_ha' => $doza, 'kolicina_vode_l_ha' => 200]);
        }
        $this->actingAs($u);
        $this->laziVrijeme();

        $this->postJson(route('na-parceli'), ['lat' => 45.5005, 'lng' => 18.7005])
            ->assertJsonPath('parcele.0.kulture.0.ponovi', route('prskanje', ['kultura' => $k->id, 'ponovi' => 1]));

        Livewire::withQueryParams(['kultura' => $k->id, 'ponovi' => 1])->test(PrskanjeTable::class)
            ->assertSet('showForm', true)
            ->assertSet('form.trgovacki_naziv_sredstva', 'NOVO SREDSTVO')
            ->assertSet('form.kolicina_vode_l_ha', 200)
            ->assertSet('form.datum_tretiranja', date('Y-m-d'))
            ->assertSee('Ponovi zadnje prskanje (10.06.2026.');
    }
}
