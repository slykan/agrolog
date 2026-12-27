<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NovostiIndeksTest extends TestCase
{
    use RefreshDatabase;

    public function test_novost_o_aplikaciji_je_noindex_i_nije_u_sitemapu(): void
    {
        $this->get('/novosti/berba-i-trajni-nasadi')->assertOk()->assertSee('content="noindex, follow"', false);
        $this->get('/sitemap.xml')->assertOk()
            ->assertDontSee('/novosti/berba-i-trajni-nasadi')
            ->assertSee('/novosti/secerna-repa-potpora-2026-2027');
    }

    public function test_novost_o_potporama_se_indeksira(): void
    {
        $this->get('/novosti/secerna-repa-potpora-2026-2027')->assertOk()->assertSee('content="index, follow"', false);
    }
}
