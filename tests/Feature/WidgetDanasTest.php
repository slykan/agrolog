<?php

namespace Tests\Feature;

use App\Models\PlaniraniRad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /widget/danas: podaci za Android widget "AgroLog danas". */
class WidgetDanasTest extends TestCase
{
    use RefreshDatabase;

    public function test_neprijavljen(): void
    {
        $this->getJson('/widget/danas')->assertOk()->assertJson(['prijavljen' => false]);
    }

    public function test_radovi_kasne_danas_i_iduci(): void
    {
        $u = User::factory()->create();
        $drugi = User::factory()->create();
        foreach ([[-2, 'gnojidba'], [0, 'prskanje'], [3, 'ostalo'], [20, 'berba']] as [$d, $vrsta]) {
            PlaniraniRad::create(['user_id' => $u->id, 'datum' => now()->addDays($d)->toDateString(), 'vrsta' => $vrsta, 'opis' => 'Test']);
        }
        PlaniraniRad::create(['user_id' => $u->id, 'datum' => now()->toDateString(), 'vrsta' => 'rad', 'obavljeno_at' => now()]);
        PlaniraniRad::create(['user_id' => $drugi->id, 'datum' => now()->toDateString(), 'vrsta' => 'rad']);

        $r = $this->actingAs($u)->getJson('/widget/danas')->assertOk()
            ->assertJson(['prijavljen' => true, 'radova' => 4, 'danas' => 2, 'kasni' => 1, 'karenci' => 0, 'kalendar' => null]);

        $this->assertSame(['kasni 2 d', 'danas'], array_column(array_slice($r->json('radovi'), 0, 2), 'oznaka'));
        $this->assertSame(['crveno', 'zuto', 'zeleno', 'zeleno'], array_column($r->json('radovi'), 'boja'));
        $this->assertSame(['#008300', '#2a78d6', '#334155', '#b45309'], array_column($r->json('radovi'), 'kategorija'));
        $this->assertStringContainsString('/gnojidba?plan=', $r->json('radovi.0.url'));
        $this->assertStringEndsWith('/kalendar', $r->json('radovi.2.url'));
    }
    public function test_svi_planovi_do_60_dana_i_mjesec_za_kalendar(): void
    {
        $u = User::factory()->create();
        foreach ([3, 21, 29, 90] as $d) {
            PlaniraniRad::create(['user_id' => $u->id, 'datum' => now()->addDays($d)->toDateString(), 'vrsta' => 'ostalo', 'opis' => "Za $d"]);
        }

        $r = $this->actingAs($u)->getJson('/widget/danas')->assertOk()->assertJson(['radova' => 3, 'danas' => 0]);
        $this->assertSame(['Ostalo – Za 3', 'Ostalo – Za 21', 'Ostalo – Za 29'], array_column($r->json('radovi'), 'naslov'));
        $this->assertSame('SzbSredstvo', class_basename(\App\Models\SzbSredstvo::forceCreate(['fis_id' => 5, 'naziv' => 'ADENGO'])));
        $this->assertNotNull(\App\Models\SzbSredstvo::poNazivu("'ADENGO'"));
        $this->assertNotNull(\App\Models\SzbSredstvo::poNazivu('´adengo´ '));

        // kalendar: događaji mjeseca po danima (plan za 21 dan), krivi mjesec = null
        $dan = now()->addDays(21);
        $k = $this->actingAs($u)->getJson('/widget/danas?mjesec=' . $dan->format('Y-m'))->assertOk()->json('kalendar');
        $this->assertSame($dan->format('Y-m'), $k['mjesec']);
        $this->assertSame('Ostalo: Za 21', $k['dani'][$dan->format('Y-m-d')][0]['naslov']);
        $this->assertTrue($k['dani'][$dan->format('Y-m-d')][0]['plan']);
        $this->actingAs($u)->getJson('/widget/danas?mjesec=2027-13')->assertJson(['kalendar' => null]);
    }
}
