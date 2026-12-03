<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Gumb Podijeli i og: oznake na javnim stranicama; slike za dijeljenje vodiča, novosti i alata. */
class PodijeliTest extends TestCase
{
    use RefreshDatabase;

    public function test_vodic_ima_og_sliku_i_gumb(): void
    {
        $slug = 'jedinstveni-zahtjev-2027-rok-i-priprema';
        $this->get('/vodici/' . $slug)->assertOk()
            ->assertSee('<meta property="og:image" content="' . route('og', ['vodic', $slug]) . '">', false)
            ->assertSee('og:image:width', false)
            ->assertSee('summary_large_image', false)
            ->assertSee('data-podijeli-gumb', false)
            ->assertSee('wa.me/?text=', false);
    }

    public function test_og_slika_je_png_1200x630(): void
    {
        $r = $this->get('/og/alat/kalkulator-skropiva.png')->assertOk();
        $this->assertSame('image/png', $r->headers->get('Content-Type'));
        $info = getimagesizefromstring(file_get_contents($r->baseResponse->getFile()->getPathname()));
        $this->assertSame([1200, 630], [$info[0], $info[1]]);

        $this->get('/og/vodic/ne-postoji.png')->assertNotFound();
        $this->get('/og/korisnik/1.png')->assertNotFound();
    }

    public function test_ostale_stranice_imaju_zadanu_sliku_i_gumb(): void
    {
        $this->get('/vodici')->assertOk()->assertSee('images/naslovna/hero-polje.jpg', false)->assertSee('data-podijeli-gumb', false);
        $this->get('/alati/kalkulator-gnojiva')->assertOk()->assertSee('/og/alat/kalkulator-gnojiva.png', false);
        $this->get('/novosti/priprema-za-jedinstveni-zahtjev')->assertOk()->assertSee('/og/novost/priprema-za-jedinstveni-zahtjev.png', false);
    }
}
