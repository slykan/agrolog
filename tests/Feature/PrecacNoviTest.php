<?php

namespace Tests\Feature;

use App\Livewire\GnojidbaTable;
use App\Livewire\PrskanjeTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Prečac aplikacije ?novi=1 otvara obrazac za unos. */
class PrecacNoviTest extends TestCase
{
    use RefreshDatabase;

    public function test_novi_otvara_obrazac(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([PrskanjeTable::class, GnojidbaTable::class] as $komponenta) {
            Livewire::test($komponenta)->assertSet('showForm', false);
        }
        foreach ([PrskanjeTable::class, GnojidbaTable::class] as $komponenta) {
            Livewire::withQueryParams(['novi' => 1])->test($komponenta)->assertSet('showForm', true);
        }
    }
}
