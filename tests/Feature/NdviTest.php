<?php

namespace Tests\Feature;

use App\Models\NdviMjerenje;
use App\Models\Parcela;
use App\Models\User;
use App\Support\NdviDohvat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NdviTest extends TestCase
{
    use RefreshDatabase;

    private const POLIGON = [[45.5, 18.6], [45.501, 18.6], [45.501, 18.602], [45.5, 18.602]];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.cdse.client_id' => 'test', 'services.cdse.client_secret' => 'tajna']);
        Storage::fake();
    }

    /** Odgovor Statistical API-ja; dataMask: koliko točaka bez podataka (oblak ili izvan parcele). */
    private function statistika(array $dani): array
    {
        return ['data' => array_map(fn ($d) => [
            'interval' => ['from' => $d[0].'T00:00:00Z', 'to' => $d[0].'T23:59:59Z'],
            'outputs' => ['ndvi' => ['bands' => ['B0' => ['stats' => [
                'min' => $d[1] - 0.1, 'max' => $d[1] + 0.1, 'mean' => $d[1], 'stDev' => 0.05,
                'sampleCount' => 400, 'noDataCount' => $d[2] ?? 100,
            ]]]]],
        ], $dani)];
    }

    private function lazniApi(array $dani): void
    {
        Http::fake([
            'identity.dataspace.copernicus.eu/*' => Http::response(['access_token' => 'tok', 'expires_in' => 1800]),
            'sh.dataspace.copernicus.eu/api/v1/statistics' => Http::response($this->statistika($dani)),
            'sh.dataspace.copernicus.eu/api/v1/process' => Http::response("\x89PNG\r\n\x1a\nlazno", 200, ['Content-Type' => 'image/png']),
        ]);
    }

    private function parcela(?User $u = null): Parcela
    {
        $u ??= User::factory()->create(['push_obavijesti' => true]);

        return Parcela::create(['user_id' => $u->id, 'arkod_broj' => '1708275', 'povrsina_ha' => 2.5, 'arkod_poligon' => self::POLIGON]);
    }

    public function test_prvi_dohvat_sprema_ciste_dane_i_ne_upozorava(): void
    {
        Carbon::setTestNow('2026-06-20 03:15');
        $p = $this->parcela();
        // 300 od 400 točaka na parceli (100 izvan); oblačan dan ima samo 50 valjanih → preskače se
        $this->lazniApi([['2026-06-01', 0.78], ['2026-06-06', 0.5, 350], ['2026-06-16', 0.42]]);

        $this->artisan('ndvi:dohvati')->assertSuccessful();

        $this->assertSame(['2026-06-01', '2026-06-16'], NdviMjerenje::orderBy('datum')->get()->map(fn ($m) => $m->datum->toDateString())->all());
        $p->refresh();
        $this->assertSame(0.42, $p->ndvi_zadnji);
        $this->assertSame('2026-06-20', $p->ndvi_dohvaceno_do->toDateString());
        $this->assertNull($p->ndvi_upozoren_at);   // prvo punjenje ne javlja povijesne padove
        Http::assertSent(fn ($r) => str_contains($r->url(), 'statistics') && $r['aggregation']['timeRange']['from'] === '2025-01-01T00:00:00Z');
        // zadnja snimka je unaprijed spremljena za kartu na nadzornoj ploči
        $this->assertCount(1, Storage::files('ndvi/'.$p->id));
        $this->assertStringStartsWith('ndvi/'.$p->id.'/2026-06-16-', Storage::files('ndvi/'.$p->id)[0]);
    }

    public function test_nadzorna_ploca_ima_ndvi_za_kartu(): void
    {
        $p = $this->parcela();
        $this->actingAs($p->user)->get('/dashboard')->assertOk()->assertSee('\u0022ndvi\u0022:null', false);

        $p->forceFill(['ndvi_datum' => '2026-06-16', 'ndvi_zadnji' => 0.724])->save();
        NdviMjerenje::create(['parcela_id' => $p->id, 'datum' => '2026-06-16', 'srednji' => 0.724, 'cisto' => 1]);
        $this->actingAs($p->user)->get('/dashboard')->assertOk()
            ->assertSee('prikaziNdvi(! ndvi)', false)
            ->assertSee('\u0022v\u0022:0.72', false)
            ->assertSee('16.06.2026.', false)
            ->assertSee('NDVI kroz 2026.', false)
            ->assertSee('<title>16.06.2026.: 0,72</title>', false)
            ->assertSee('/2026-06-16.png', false);
    }

    public function test_nagli_pad_na_svjezoj_snimci_upozori_jednom(): void
    {
        Carbon::setTestNow('2026-06-20 03:15');
        $p = $this->parcela();
        $p->forceFill(['ndvi_dohvaceno_do' => '2026-06-15', 'ndvi_datum' => '2026-06-10', 'ndvi_zadnji' => 0.75])->save();
        NdviMjerenje::create(['parcela_id' => $p->id, 'datum' => '2026-06-10', 'srednji' => 0.75, 'cisto' => 1]);
        $this->lazniApi([['2026-06-18', 0.52]]);

        NdviDohvat::za($p->fresh());

        $this->assertNotNull($p->fresh()->ndvi_upozoren_at);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'statistics') && $r['aggregation']['timeRange']['from'] === '2026-06-08T00:00:00Z');
    }

    public function test_mali_pad_ne_upozorava(): void
    {
        Carbon::setTestNow('2026-06-20 03:15');
        $p = $this->parcela();
        $p->forceFill(['ndvi_dohvaceno_do' => '2026-06-15', 'ndvi_datum' => '2026-06-10'])->save();
        NdviMjerenje::create(['parcela_id' => $p->id, 'datum' => '2026-06-10', 'srednji' => 0.75, 'cisto' => 1]);
        $this->lazniApi([['2026-06-18', 0.68]]);

        NdviDohvat::za($p->fresh());

        $this->assertNull($p->fresh()->ndvi_upozoren_at);
    }

    public function test_stranica_i_slika_samo_vlasniku(): void
    {
        $p = $this->parcela();
        NdviMjerenje::create(['parcela_id' => $p->id, 'datum' => '2026-06-01', 'srednji' => 0.72, 'min' => 0.5, 'max' => 0.85, 'cisto' => 1]);
        NdviMjerenje::create(['parcela_id' => $p->id, 'datum' => '2025-06-03', 'srednji' => 0.6, 'cisto' => 1]);
        $this->lazniApi([]);

        $this->actingAs($p->user)->get(route('parcela.ndvi', $p))->assertOk()
            ->assertSee('0,72')->assertSee('bujna vegetacija')->assertSee('01.06.2026.')->assertSee('03.06.2025.')->assertSee('<circle', false)
            ->assertSee('id="ndviKliznik"', false)->assertSee('</span> / 2 snimki', false)->assertDontSee('rounded-full px-3 py-1 border', false);
        $this->get(route('parcela.ndvi.slika', [$p, '2026-06-01']))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('parcela.ndvi.slika', [$p, '2026-06-01']))->assertOk();
        Http::assertSentCount(2);   // token + jedna slika; druga iz spremljene datoteke
        $this->get(route('parcela.ndvi.slika', [$p, '2026-05-01']))->assertNotFound();   // nema mjerenja za taj dan

        $this->actingAs(User::factory()->create())->get(route('parcela.ndvi', $p))->assertNotFound();
        $this->get(route('parcela.ndvi.slika', [$p, '2026-06-01']))->assertNotFound();
    }

    public function test_popis_parcela_ima_link_na_ndvi(): void
    {
        $p = $this->parcela();
        $p->forceFill(['ndvi_zadnji' => 0.64, 'ndvi_datum' => '2026-06-01'])->save();

        $this->actingAs($p->user)->get(route('parcele'))->assertOk()
            ->assertSee(route('parcela.ndvi', $p))->assertSee('0,64');
    }
}
