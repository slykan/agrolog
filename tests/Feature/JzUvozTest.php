<?php

namespace Tests\Feature;

use App\Jobs\CitajJz;
use App\Livewire\JzUvoz;
use App\Models\Parcela;
use App\Models\User;
use App\Support\JzUvoz as Citac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/** Uvoz parcela iz PDF-a Jedinstvenog zahtjeva (AGRONET predispis). Fixture je izmišljen, bez stvarnih podataka. */
class JzUvozTest extends TestCase
{
    use RefreshDatabase;

    private function tekst(): string
    {
        return file_get_contents(base_path('tests/fixtures/jz-predispis.txt'));
    }

    public function test_cita_parcele_iz_lista_b_i_b1_bez_duplikata(): void
    {
        $r = Citac::procitaj($this->tekst());

        $this->assertSame(2026, $r['godina']);
        $this->assertSame('123456', $r['mibpg']);
        $this->assertSame(['1513440', '1838616', '1612597', '1700001', '1871953'], array_column($r['parcele'], 'arkod'));   // List A i C se ne čitaju
        $this->assertSame(['arkod' => '1513440', 'naziv' => 'TABLA', 'uporaba' => 'Oranica', 'povrsina_ha' => 16.19], $r['parcele'][0]);
        $this->assertSame('KOD GROBLJA 1', $r['parcele'][1]['naziv']);
        $this->assertSame('KRČEVINE', $r['parcele'][2]['naziv']);
        $this->assertSame(['', 'Trajni travnjak', 2.4], [$r['parcele'][3]['naziv'], $r['parcele'][3]['uporaba'], $r['parcele'][3]['povrsina_ha']]);
        $this->assertSame('ŠIMUNIĆ KLENJE', $r['parcele'][4]['naziv']);
    }

    public function test_odbija_pdf_koji_nije_zahtjev(): void
    {
        $this->expectException(RuntimeException::class);
        Citac::procitaj("Račun br. 12\n1 Usluga 1234567 Oranica 1,00");
    }

    public function test_uvoz_dodaje_nove_preskace_postojece_i_vraca_arhivirane(): void
    {
        Process::fake(['*' => Process::result($this->tekst())]);
        $u = User::factory()->create();
        $tudja = User::factory()->create();
        Parcela::create(['user_id' => $u->id, 'arkod_broj' => '1513440', 'naziv' => 'Velika', 'povrsina_ha' => 16]);
        Parcela::create(['user_id' => $u->id, 'arkod_broj' => '1612597', 'povrsina_ha' => 5, 'arhivirana_at' => now()]);
        Parcela::create(['user_id' => $tudja->id, 'arkod_broj' => '1838616', 'povrsina_ha' => 1]);   // tuđa parcela ne smeta

        $c = Livewire::actingAs($u)->test(JzUvoz::class)
            ->call('otvori')
            ->set('pdf', UploadedFile::fake()->create('zahtjev.pdf', 50, 'application/pdf'))
            ->assertSet('greska', '')
            ->assertSee('Kod Groblja 1')->assertSee('već imate')->assertSee('u arhivi');

        $this->assertSame(['postoji', 'nova', 'arhiva', 'nova', 'nova'], array_column($c->get('pregled'), 'stanje'));
        $this->assertSame(['1838616', '1700001', '1871953'], $c->get('odabrane'));   // arhivirane samo na zahtjev

        $c->set('odabrane', ['1838616', '1871953', '1612597', '1513440'])   // postojeća se ne duplicira ni kad je označena
            ->call('uvezi')->assertRedirect(route('parcele'));

        $this->assertSame(4, Parcela::where('user_id', $u->id)->count());
        $this->assertNull(Parcela::where('user_id', $u->id)->where('arkod_broj', '1612597')->value('arhivirana_at'));
        $nova = Parcela::where('user_id', $u->id)->where('arkod_broj', '1871953')->first();
        $this->assertSame(['Šimunić Klenje', 0.7, false], [$nova->naziv, (float) $nova->povrsina_ha, (bool) $nova->rucno_ucrtana]);
        $this->assertSame('Velika', Parcela::where('user_id', $u->id)->where('arkod_broj', '1513440')->value('naziv'));
        $this->assertStringContainsString('Uvezeno parcela: 2, vraćeno iz arhive: 1', session('jz-uvoz'));
        Process::assertRan(fn ($p) => $p->command[0] === 'pdftotext');
    }

    public function test_na_serveru_pdf_cita_worker_a_komponenta_ceka_rezultat(): void
    {
        config(['agrolog.jz_u_pozadini' => true]);   // kao na serveru: PHP-FPM bez proc_open
        Process::fake(['*' => Process::result($this->tekst())]);
        Queue::fake();
        $u = User::factory()->create();

        $c = Livewire::actingAs($u)->test(JzUvoz::class)
            ->call('otvori')
            ->set('pdf', UploadedFile::fake()->create('zahtjev.pdf', 50, 'application/pdf'))
            ->assertSee('Čitam zahtjev');
        $this->assertNotNull($c->get('cita'));
        $this->assertSame([], $c->get('pregled'));

        $posao = null;
        Queue::assertPushedOn('jz', CitajJz::class, function (CitajJz $j) use (&$posao, $u) {
            $posao = $j;

            return str_starts_with($j->kljuc, $u->id . ':') && is_file($j->putanja);
        });
        $c->call('provjeri')->assertSet('pregled', []);   // worker još nije gotov

        $posao->handle();
        $this->assertFileDoesNotExist($posao->putanja);   // PDF se briše odmah nakon čitanja

        $c->call('provjeri')->assertSet('cita', null);
        $this->assertCount(5, $c->get('pregled'));
        $this->assertSame(['1513440', '1838616', '1612597', '1700001', '1871953'], $c->get('odabrane'));
    }

    public function test_pogresan_pdf_pokazuje_poruku(): void
    {
        Process::fake(['*' => Process::result('Neki drugi dokument')]);

        Livewire::actingAs(User::factory()->create())->test(JzUvoz::class)
            ->call('otvori')
            ->set('pdf', UploadedFile::fake()->create('racun.pdf', 10, 'application/pdf'))
            ->assertSet('pregled', [])
            ->assertSee('ne izgleda kao Jedinstveni zahtjev');
    }

    public function test_stranica_parcele_i_dashboard_nude_uvoz(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('parcele'))->assertOk()->assertSee('Uvezi parcele iz Jedinstvenog zahtjeva');
        $this->actingAs($u)->get(route('dashboard'))->assertOk()->assertSee('Imate Jedinstveni zahtjev iz AGRONET-a?');
        $this->get(route('docs'))->assertOk()->assertSee('uvoz-jedinstvenog-zahtjeva', false);
        // napomena da je AgroLog pomoć, a ne službeni sustav: aplikacija, javne stranice, radni list JZ
        foreach ([route('dashboard'), url('/'), route('jedinstveni-zahtjev'), route('eko-sheme')] as $url) {
            $this->get($url)->assertOk()->assertSee('AgroLog je pomoć za vođenje evidencije i pripremu, a ne službeni sustav');
        }
        $this->get(route('novost', 'uvoz-parcela-iz-jedinstvenog-zahtjeva'))->assertOk()->assertSee('Preuzmi dokument');
    }
}
