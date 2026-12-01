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
        $this->assertSame('FAQPage', $j['@graph'][1]['@type']);
        $this->assertCount(6, $j['@graph'][1]['mainEntity']);
        $this->assertStringContainsString('/vodici/evidencija-gnojidbe-sto-upisati', $html);
    }
}
