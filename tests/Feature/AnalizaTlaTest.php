<?php

namespace Tests\Feature;

use App\Models\AnalizaTla;
use App\Models\Parcela;
use App\Models\User;
use App\Support\Kalendar;
use App\Support\Upozorenja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalizaTlaTest extends TestCase
{
    use RefreshDatabase;

    private function parcela(User $u, string $arkod): Parcela
    {
        return Parcela::create(['user_id' => $u->id, 'arkod_broj' => $arkod, 'povrsina_ha' => 2]);
    }

    /** Upozorenja pamti izračun po zahtjevu; u testu je više zahtjeva u istom procesu. */
    private function ocistiZvono(): void
    {
        (new \ReflectionProperty(Upozorenja::class, 'cache'))->setValue(null, []);
    }

    public function test_upis_za_vise_parcela_status_zvono_i_kalendar(): void
    {
        $u = User::factory()->create();
        $a = $this->parcela($u, '111111');
        $b = $this->parcela($u, '222222');
        $tudja = $this->parcela(User::factory()->create(), '333333');

        $this->actingAs($u)->get('/parcele/' . $a->id . '/analiza-tla')->assertOk()->assertSee('još nije upisana analiza tla');
        $this->actingAs($u)->get('/parcele/' . $tudja->id . '/analiza-tla')->assertNotFound();

        // analiza prije 4 godine i 30 dana manje: ističe za 30 dana
        $datum = now()->subYears(4)->addDays(30)->toDateString();
        $this->actingAs($u)->post('/parcele/' . $a->id . '/analiza-tla', ['datum' => $datum, 'ph_kcl' => '5,1', 'p2o5' => '14.5', 'i_za' => [$b->id, $tudja->id]])
            ->assertSessionHasErrors('i_za.1');
        $this->actingAs($u)->post('/parcele/' . $a->id . '/analiza-tla', ['datum' => $datum, 'ph_kcl' => '5.1', 'p2o5' => '14.5', 'laboratorij' => 'HAPIH', 'i_za' => [$b->id]])
            ->assertRedirect('/parcele/' . $a->id . '/analiza-tla');
        $this->assertSame(2, AnalizaTla::count());
        $z = $a->zadnjaAnalizaTla()->first();
        $this->assertSame('uskoro', $z->status());
        $this->assertSame('kiselo', AnalizaTla::ocjena('ph_kcl', $z->ph_kcl));
        $this->assertSame('slabo opskrbljeno', AnalizaTla::ocjena('p2o5', $z->p2o5));

        $this->actingAs($u)->get('/parcele/' . $a->id . '/analiza-tla')->assertSee('vrijedi do ' . now()->addDays(30)->format('d.m.Y.'))->assertSee('HAPIH');
        $this->actingAs($u)->get('/parcele')->assertOk()->assertSee('Tlo do ' . now()->addDays(30)->format('d.m.Y.'));

        $this->ocistiZvono();
        $zvono = Upozorenja::za($u)->filter(fn ($s) => str_starts_with($s['kljuc'], 'tlo-'));
        $this->assertCount(2, $zvono);
        $this->assertSame('zuto', $zvono->first()['razina']);

        $k = Kalendar::dogadaji($u, now(), now()->addDays(40), null, ['tlo']);
        $this->assertCount(2, $k);
        $this->assertSame(now()->addDays(30)->toDateString(), $k->first()['datum']);

        // nova analiza: vrijedi opet 4 godine, zvono prazno za tu parcelu
        $this->actingAs($u)->post('/parcele/' . $a->id . '/analiza-tla', ['datum' => now()->toDateString()]);
        $this->assertSame('ok', $a->zadnjaAnalizaTla()->first()->status());
        $this->ocistiZvono();
        $this->assertCount(1, Upozorenja::za(User::find($u->id))->filter(fn ($s) => str_starts_with($s['kljuc'], 'tlo-')));

        // brisanje samo svoje
        $this->actingAs(User::factory()->create())->delete('/analiza-tla/' . $z->id)->assertNotFound();
        $this->actingAs($u)->delete('/analiza-tla/' . $z->id)->assertRedirect();
        $this->assertSame(2, AnalizaTla::count());
    }
}
