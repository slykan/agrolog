<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IzvoriPodatakaTest extends TestCase
{
    use RefreshDatabase;

    public function test_stranica_izvora_ima_napomenu_i_sluzbene_linkove(): void
    {
        $this->get('/izvori-podataka')
            ->assertOk()
            ->assertSee('AgroLog nije državna aplikacija')
            ->assertSee('https://preglednik.arkod.hr/', false)
            ->assertSee('https://fis.mps.hr/trazilicaszb/', false)
            ->assertSee('https://narodne-novine.nn.hr/', false);
    }

    public function test_link_na_izvore_je_u_footeru_naslovne(): void
    {
        $this->get('/')->assertOk()->assertSee(route('izvori'), false);
    }
}
