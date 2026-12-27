<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VodicAgroGtfTest extends TestCase
{
    use RefreshDatabase;

    public function test_vodic_agro_gtf_se_prikazuje_i_u_sitemapu_je(): void
    {
        $this->get('/vodici/agro-gtf-geotagirane-fotografije-parcela')->assertOk()->assertSee('Agro GTF korak po korak');
        $this->get('/sitemap.xml')->assertSee('/vodici/agro-gtf-geotagirane-fotografije-parcela');
    }
}
