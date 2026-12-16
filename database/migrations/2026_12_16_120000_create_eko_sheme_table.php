<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Eko sheme za koje je gospodarstvo tražilo potporu (po godini) i dokumenti koje je pripremilo za Agenciju. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eko_sheme', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('godina');
            $t->string('sifra', 8);
            $t->json('dokumenti')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'godina', 'sifra']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eko_sheme');
    }
};
