<?php

namespace Tests\Feature;

use App\Models\Kultura;
use App\Models\MobilePushDevice;
use App\Models\Parcela;
use App\Models\SavjetodavnaPreporuka;
use App\Models\User;
use App\Support\Savjetodavna;
use App\Support\Zupanije;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SavjetodavnaTest extends TestCase
{
    use RefreshDatabase;

    public function test_zupanija_iz_koordinata_i_teksta(): void
    {
        $this->assertSame('Osječko-baranjska', Zupanije::zaTocku(45.55, 18.69));   // Osijek
        $this->assertSame('Grad Zagreb', Zupanije::zaTocku(45.81, 15.98));
        $this->assertSame('Zadarska', Zupanije::zaTocku(44.12, 15.23));
        $this->assertNull(Zupanije::zaTocku(48.2, 16.37));                         // Beč
        $this->assertSame(['Grad Zagreb', 'Zagrebačka'], Zupanije::uTekstu('Obavijest proizvođačima ozimih žitarica Grada Zagreba i Zagrebačke županije'));
        $this->assertSame(['Osječko-baranjska'], Zupanije::uTekstu('Preporuka za nasade oraha u Osječko-baranjskoj županiji – zimska zaštita'));
        $this->assertSame('Istarska', Zupanije::izOznake('Istarska županija'));
    }

    public function test_uvoz_i_push_samo_korisnicima_iz_zupanije_i_sektora(): void
    {
        $osijek = User::factory()->create(['push_obavijesti' => true]);
        $zadar = User::factory()->create(['push_obavijesti' => true]);
        $maslinar = User::factory()->create(['push_obavijesti' => true]);
        foreach ([[$osijek, 45.55, 18.69, 'Kukuruz', false], [$zadar, 44.12, 15.23, 'Pšenica', false], [$maslinar, 45.5, 18.6, 'Maslina', true]] as [$u, $lat, $lng, $k, $trajni]) {
            $p = Parcela::create(['user_id' => $u->id, 'arkod_broj' => (string) random_int(100000, 999999), 'povrsina_ha' => 1, 'lat' => $lat, 'lng' => $lng]);
            Kultura::create(['user_id' => $u->id, 'parcela_id' => $p->id, 'naziv' => $k, 'posadjena_povrsina_ha' => 1, 'godina' => date('Y'), 'trajni' => $trajni]);
            MobilePushDevice::forceCreate(['user_id' => $u->id, 'token' => 'tok-' . $u->id, 'token_hash' => hash('sha256', 'tok-' . $u->id), 'session_hash' => hash('sha256', 's-' . $u->id)]);
        }
        $this->assertSame(3, Savjetodavna::popuniZupanije());

        // prvi uvoz: zadnjih 30 dana se spremi bez pusha
        SavjetodavnaPreporuka::create(['wp_id' => 1, 'objavljeno_at' => now()->subDays(10), 'naslov' => 'Stara', 'link' => 'https://savjetodavna.mps.hr/x', 'zupanije' => [], 'sektori' => [], 'poslano_at' => now()]);
        Http::fake([
            'savjetodavna.mps.hr/wp-json/wp/v2/posts*' => Http::response([[
                'id' => 99, 'date' => now()->format('Y-m-d\TH:i:s'), 'link' => 'https://savjetodavna.mps.hr/2027/01/01/obavijest-ratarima/',
                'title' => ['rendered' => 'Obavijest ratarima &#8211; korovi u ozimim žitaricama'], 'excerpt' => ['rendered' => '<p>U ozimim usjevima&hellip;</p>'],
                'tags' => [880], 'categories' => [258, 260],
            ]]),
            'savjetodavna.mps.hr/wp-json/wp/v2/tags*' => Http::response([['id' => 880, 'name' => 'Osječko-baranjska']]),
            '*' => Http::response([], 404),
        ]);
        $this->assertSame(1, Savjetodavna::uvezi());
        $p = SavjetodavnaPreporuka::where('wp_id', 99)->first();
        $this->assertSame(['Osječko-baranjska'], $p->zupanije);
        $this->assertSame(['ratarstvo'], $p->sektori);
        $this->assertSame('Obavijest ratarima – korovi u ozimim žitaricama', $p->naslov);

        // Osijek ratar: da; Zadar: druga županija; maslinar u Osijeku: preporuka je za ratarstvo
        $this->assertSame([$osijek->id], $this->korisniciZaPush($p));
        Savjetodavna::posalji();
        $this->assertNotNull($p->fresh()->poslano_at);
        $this->assertSame(0, Savjetodavna::posalji());   // ne ponavlja se
    }

    /** Kome bi išao push za preporuku (županija + sektor), isto pravilo kao Savjetodavna::posalji. */
    private function korisniciZaPush(SavjetodavnaPreporuka $p): array
    {
        return User::all()->filter(fn ($u) => array_intersect($p->zupanije, Savjetodavna::zupanijeKorisnika($u))
            && Savjetodavna::zanima($p, Savjetodavna::sektoriKorisnika($u)))->pluck('id')->values()->all();
    }

    public function test_stranica_moje_zupanije_i_istaknuta(): void
    {
        $u = User::factory()->create();
        Parcela::create(['user_id' => $u->id, 'arkod_broj' => '123456', 'povrsina_ha' => 1, 'lat' => 44.12, 'lng' => 15.23]);
        Savjetodavna::popuniZupanije();
        $z = SavjetodavnaPreporuka::create(['wp_id' => 5, 'objavljeno_at' => now(), 'naslov' => 'Obavijest maslinarima Zadarske županije', 'link' => 'https://savjetodavna.mps.hr/a', 'zupanije' => ['Zadarska'], 'sektori' => ['vocarstvo']]);
        SavjetodavnaPreporuka::create(['wp_id' => 6, 'objavljeno_at' => now(), 'naslov' => 'Obavijest ratarima Sisačko-moslavačke', 'link' => 'https://savjetodavna.mps.hr/b', 'zupanije' => ['Sisačko-moslavačka'], 'sektori' => []]);

        $this->actingAs($u)->get('/savjetodavna')->assertOk()
            ->assertSee('Obavijest maslinarima Zadarske županije')->assertDontSee('Obavijest ratarima Sisačko-moslavačke')
            ->assertSee('nije državna aplikacija');
        $this->actingAs($u)->get('/savjetodavna?sve=1')->assertSee('Obavijest ratarima Sisačko-moslavačke');
        $this->actingAs($u)->get('/savjetodavna?p=' . $z->id)->assertSee('nova');
    }
}
