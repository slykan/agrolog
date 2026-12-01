<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvidencijaLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_stranice_evidencije(): void
    {
        foreach (['/evidencija-prskanja' => 'Evidencija prskanja', '/evidencija-gnojidbe' => 'Evidencija gnojidbe'] as $url => $naslov) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString("<title>$naslov:", $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);
            $this->assertSame('FAQPage', json_decode($m[1], true)['@graph'][1]['@type']);
            $this->assertStringContainsString('images/evidencija/', $html);
        }
        $this->get('/sitemap.xml')->assertOk()->assertSee('/evidencija-prskanja')->assertSee('/evidencija-gnojidbe');
        $this->get('/')->assertSee(route('evidencija.prskanje'))->assertSee(route('evidencija.gnojidba'));
    }
}
