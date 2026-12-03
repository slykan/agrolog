<?php

namespace Tests\Feature;

use App\Http\Controllers\JedinstveniZahtjevController;
use App\Models\Gnojidba;
use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Priprema za Jedinstveni zahtjev: radni list s parcelama, provjere, PDF i javni vodič. */
class JedinstveniZahtjevTest extends TestCase
{
    use RefreshDatabase;

    private function podaci(): User
    {
        $u = User::factory()->create(['naziv_gospodarstva' => 'OPG Test']);
        $p1 = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '1111111', 'povrsina_ha' => 0.6, 'arkod_povrsina_ha' => 0.55,
            'arkod_vrsta_uporabe' => 'Oranica', 'arkod_provjereno_at' => now()]);
        $p2 = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '2222222', 'povrsina_ha' => 0.3, 'arkod_povrsina_ha' => 0.3,
            'arkod_vrsta_uporabe' => 'Voćnjak', 'arkod_provjereno_at' => now()]);
        Parcela::create(['user_id' => $u->id, 'arkod_broj' => 'Iza štale', 'povrsina_ha' => 2, 'rucno_ucrtana' => true]);
        $soja = Kultura::create(['user_id' => $u->id, 'parcela_id' => $p1->id, 'naziv' => 'Soja', 'posadjena_povrsina_ha' => 0.55, 'godina' => date('Y')]);
        Kultura::create(['user_id' => $u->id, 'parcela_id' => $p2->id, 'naziv' => 'Jabuka', 'posadjena_povrsina_ha' => 0.3, 'godina' => date('Y'), 'trajni' => true]);
        Gnojidba::create(['user_id' => $u->id, 'kultura_id' => $soja->id, 'datum' => now()->toDateString(), 'tip_gnojiva' => 'Goveđi stajski gnoj',
            'kolicina_kg_ha' => 20000, 'organsko' => true]);

        return $u;
    }

    public function test_radni_list_i_provjere(): void
    {
        $u = $this->podaci();
        $d = JedinstveniZahtjevController::podaci($u);

        $this->assertSame(0.85, $d['ukupnoHa']);          // ARKOD površine, ručno ucrtana se ne broji
        $this->assertSame(2, $d['brojParcela']);
        $this->assertSame(65, $d['leguminozeUdio']);      // 0,55 / 0,85
        $this->assertFalse($d['provjere'][0]['ok']);      // < 1 ha
        $this->assertTrue($d['provjere'][1]['ok']);       // >= 0,5 ha
        $this->assertFalse($d['provjere'][2]['ok']);      // ručno ucrtana nije u ARKOD-u

        $this->actingAs($u)->get('/jedinstveni-zahtjev')->assertOk()
            ->assertSee('Jedinstveni zahtjev ' . JedinstveniZahtjevController::godina())
            ->assertSee('1111111')->assertSee('Nije u ARKOD-u')
            ->assertSee('32.08')->assertSee('31.04')->assertSee('32.06')
            ->assertSee('Mjerodavan je ARKOD');
    }

    public function test_pdf_i_samo_svoje_parcele(): void
    {
        $u = $this->podaci();
        $drugi = User::factory()->create();
        Parcela::create(['user_id' => $drugi->id, 'arkod_broj' => '9999999', 'povrsina_ha' => 5]);

        $this->actingAs($u)->get('/jedinstveni-zahtjev')->assertDontSee('9999999');
        $r = $this->actingAs($u)->get('/jedinstveni-zahtjev/pdf')->assertOk();
        $this->assertSame('application/pdf', $r->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $r->getContent());

        $this->get('/jedinstveni-zahtjev')->assertOk();   // isti korisnik je još prijavljen
        auth()->logout();
        $this->get('/jedinstveni-zahtjev')->assertRedirect('/login');
    }

    public function test_vodic_i_novost(): void
    {
        $this->get('/vodici/jedinstveni-zahtjev-2027-rok-i-priprema')->assertOk()->assertSee('17.05.2027.');
        $this->get('/novosti/priprema-za-jedinstveni-zahtjev')->assertOk();
    }
}
