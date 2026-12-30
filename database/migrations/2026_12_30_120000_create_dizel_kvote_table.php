<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Plavi dizel po godini: odobrena količina s kartice, stoka za izračun, ručne kategorije kultura i usklađenje s karticom. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dizel_kvote', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('godina');
            $t->decimal('odobreno_l', 10, 1)->nullable();
            $t->decimal('korekcija_l', 10, 1)->default(0);
            $t->json('stoka')->nullable();
            $t->json('kategorije')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'godina']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dizel_kvote');
    }
};
