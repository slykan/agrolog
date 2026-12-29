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
            ->assertJson(['prijavljen' => true, 'radova' => 3, 'danas' => 2, 'kasni' => 1, 'karenci' => 0]);

        $this->assertSame(['kasni 2 d', 'danas'], array_column(array_slice($r->json('radovi'), 0, 2), 'oznaka'));
        $this->assertSame(['crveno', 'zuto', 'zeleno'], array_column($r->json('radovi'), 'boja'));
        $this->assertStringContainsString('/gnojidba?plan=', $r->json('radovi.0.url'));
        $this->assertStringEndsWith('/kalendar', $r->json('radovi.2.url'));
    }
}
