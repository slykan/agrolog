<?php

namespace Tests\Feature;

use App\Models\Kultura;
use App\Models\Parcela;
use App\Models\Prskanje;
use App\Models\Recenzija;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecenzijaTest extends TestCase
{
    use RefreshDatabase;

    private function iskusni(): User
    {
        $u = User::factory()->create(['naziv_gospodarstva' => 'OPG Probni', 'created_at' => now()->subDays(30)]);
        $p = Parcela::create(['user_id' => $u->id, 'arkod_broj' => '123456', 'povrsina_ha' => 1]);
        $k = Kultura::create(['user_id' => $u->id, 'parcela_id' => $p->id, 'naziv' => 'Pšenica', 'posadjena_povrsina_ha' => 1, 'godina' => date('Y')]);
        foreach (range(1, 5) as $i) {
            Prskanje::create(['user_id' => $u->id, 'kultura_id' => $k->id, 'datum_tretiranja' => now()->subDays($i)->toDateString(), 'trgovacki_naziv_sredstva' => 'X', 'kolicina_sredstva_l_ha' => 1]);
        }

        return $u;
    }

    public function test_zamolba_tek_iskusnom_korisniku_i_kasnije_je_skriva(): void
    {
        $novi = User::factory()->create();
        $this->actingAs($novi)->get('/dashboard')->assertDontSee('Kako vam se sviđa AgroLog?');

        $u = $this->iskusni();
        $this->actingAs($u)->get('/dashboard')->assertSee('Kako vam se sviđa AgroLog?')->assertSee('objavljujemo na naslovnoj');
        $this->post(route('recenzija.kasnije'))->assertRedirect();
        $this->get('/dashboard')->assertDontSee('Kako vam se sviđa AgroLog?');
    }

    public function test_recenzija_ceka_odobrenje_pa_se_vidi_na_naslovnoj(): void
    {
        Mail::fake();
        config(['app.admin_emails' => ['admin@example.com']]);
        $u = $this->iskusni();

        $this->actingAs($u)->get(route('recenzija'))->assertOk()->assertSee('objavljuje na naslovnoj stranici');
        $this->post(route('recenzija.spremi'), ['ocjena' => 5, 'tekst' => 'Prskanje upisujem na polju, super stvar.', 'potpis' => 'OPG Probni', 'mjesto' => 'Čepin'])
            ->assertSessionHasErrors('pristanak');
        $this->post(route('recenzija.spremi'), ['ocjena' => 5, 'tekst' => 'Prskanje upisujem na polju, super stvar.', 'potpis' => 'OPG Probni', 'mjesto' => 'Čepin', 'pristanak' => 1])
            ->assertRedirect(route('recenzija'));
        Mail::assertQueued(\App\Mail\PreporukaMail::class);

        $r = Recenzija::first();
        $this->assertNull($r->odobreno_at);
        $this->get(route('home'))->assertDontSee('Prskanje upisujem na polju');
        $this->get('/dashboard')->assertDontSee('Kako vam se sviđa AgroLog?');   // već napisao

        $r->update(['odobreno_at' => now()]);
        auth()->logout();
        $this->get(route('home'))->assertSee('Prskanje upisujem na polju')->assertSee('OPG Probni')->assertSee('Ocjena 5 od 5', false);
    }

    public function test_odobrenje_salje_zahvalu(): void
    {
        Mail::fake();
        $admin = User::factory()->create(); config(['app.admin_emails' => [strtolower($admin->email)]]);
        $u = $this->iskusni();
        $r = Recenzija::create(['user_id' => $u->id, 'ocjena' => 5, 'tekst' => 'Odlično, sve na jednom mjestu.', 'potpis' => 'OPG Probni']);
        $this->actingAs($admin)->post(route('admin.recenzije.odobri', $r))->assertRedirect();
        $this->assertNotNull($r->fresh()->odobreno_at);
        Mail::assertQueued(\App\Mail\PreporukaMail::class, fn ($m) => $m->hasTo($u->email) && $m->predmet === 'Vaša recenzija je objavljena na AgroLogu');
    }

    public function test_samo_admin_odobrava(): void
    {
        $u = $this->iskusni();
        $r = Recenzija::create(['user_id' => $u->id, 'ocjena' => 4, 'tekst' => 'Dobro radi, preporučam.', 'potpis' => 'OPG Probni']);
        $this->actingAs($u)->post(route('admin.recenzije.odobri', $r))->assertForbidden();
        $this->get(route('recenzija'))->assertOk();
    }
}
