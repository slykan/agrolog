<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class NaslovnaSeoTest extends TestCase
{
    use RefreshDatabase;
    public function test_naslovna_seo(): void
    {
        $r = $this->get('/')->assertOk();
        $html = $r->getContent();
        $this->assertStringContainsString('<title>Evidencija prskanja i gnojidbe – besplatna aplikacija | AgroLog</title>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('/<h1[^>]*>Evidencija prskanja i gnojidbe<\/h1>/', $html);
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);
        $j = json_decode($m[1], true);
        $this->assertSame('SoftwareApplication', $j['@graph'][0]['@type']);
        $this->assertStringNotContainsString('FAQPage', $html);
        $this->assertStringContainsString('/vodici/evidencija-gnojidbe-sto-upisati', $html);
    }

    public function test_novosti_po_10_i_cesta_pitanja(): void
    {
        $ukupno = count(\App\Http\Controllers\SadrzajController::novosti());
        $html = $this->get('/novosti')->assertOk()->assertSee('Česta pitanja o evidenciji')->assertSee('Tko mora voditi evidenciju prskanja?')->getContent();
        $this->assertSame(min(10, $ukupno), substr_count($html, '<h2 class="text-xl font-bold'));
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);
        $this->assertSame('FAQPage', json_decode($m[1], true)['@type']);
        if ($ukupno > 10) {
            $this->get('/novosti?page=2')->assertOk()->assertDontSee('Česta pitanja o evidenciji');
        }
        $this->get('/novosti?page=99')->assertNotFound();
    }
}
