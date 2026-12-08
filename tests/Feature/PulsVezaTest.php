<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PulsVezaTest extends TestCase
{
    use RefreshDatabase;

    private const ID = '3f2a9c1e-7b6d-4c2a-9f00-123456789abc';

    public function test_prijavljeni_korisnik_se_veze_uz_id_a_gost_ne(): void
    {
        $this->get('/s/veza?id='.self::ID)->assertNoContent();
        $this->assertSame(0, DB::table('puls_veze')->count());

        $u = User::factory()->create();
        $this->actingAs($u)->get('/s/veza?id='.self::ID)->assertNoContent();
        $this->actingAs($u)->get('/s/veza?id=krivo<>')->assertNoContent();
        $this->assertSame($u->id, DB::table('puls_veze')->where('puls_id', self::ID)->value('user_id'));
        $this->assertSame(1, DB::table('puls_veze')->count());
    }

    public function test_puls_dobije_podatke_samo_s_ispravnim_potpisom(): void
    {
        config(['services.puls.veza_tajna' => 'tajna123']);
        $u = User::factory()->create(['name' => 'Ana', 'email' => 'ana@primjer.hr']);
        $this->actingAs($u)->get('/s/veza?id='.self::ID);
        auth()->logout();

        $this->get('/s/podaci?id='.self::ID)->assertForbidden();
        $this->withHeader('X-Puls-Potpis', 'krivo')->get('/s/podaci?id='.self::ID)->assertForbidden();

        $potpis = hash_hmac('sha256', self::ID, 'tajna123');
        $this->withHeader('X-Puls-Potpis', $potpis)->get('/s/podaci?id='.self::ID)
            ->assertOk()->assertJson(['Korisnik' => 'Ana', 'E-mail' => 'ana@primjer.hr', 'Posjeta (prijavljen)' => 'prvi put']);

        $nepoznat = 'abcdefgh12345678';
        $this->withHeader('X-Puls-Potpis', hash_hmac('sha256', $nepoznat, 'tajna123'))->get('/s/podaci?id='.$nepoznat)->assertNotFound();
    }
}
